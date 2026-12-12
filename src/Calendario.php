<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Conexión con Google Calendar sin credenciales:
 * - el cliente recibe un botón "Agregar a Google Calendar";
 * - cada profesional se suscribe en Google Calendar a un enlace .ics privado con todas las reservas.
 */
final class Calendario
{
    private static function utc(string $fechaLocal): string
    {
        return (new DateTimeImmutable($fechaLocal))->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }

    public static function enlaceGoogle(array $reserva): string
    {
        $uid = (int) $reserva['usuario_id'];
        $titulo = $reserva['servicio_nombre'] . ' - ' . Ajustes::get($uid, 'negocio_nombre');
        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $titulo,
            'dates' => self::utc($reserva['inicio']) . '/' . self::utc($reserva['fin']),
            'details' => 'Reserva ' . $reserva['codigo'],
            'location' => Ajustes::get($uid, 'zona'),
        ]);
    }

    private static function texto(string $valor): string
    {
        return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $valor);
    }

    /** Archivo iCalendar con una o varias reservas. */
    public static function ics(array $reservas, string $nombreCalendario): string
    {
        $host = parse_url((string) Config::get('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost';
        $lineas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Agendador de citas//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . self::texto($nombreCalendario),
        ];
        $ahora = gmdate('Ymd\THis\Z');
        foreach ($reservas as $r) {
            $resumen = $r['servicio_nombre'] . (isset($r['cliente_nombre']) ? ' - ' . $r['cliente_nombre'] : '');
            $detalle = trim(implode("\n", array_filter([
                isset($r['cliente_telefono']) && $r['cliente_telefono'] !== '' ? 'Teléfono: ' . $r['cliente_telefono'] : '',
                isset($r['cliente_correo']) ? 'Correo: ' . $r['cliente_correo'] : '',
                $r['comentario'] ?? '',
            ])));
            array_push(
                $lineas,
                'BEGIN:VEVENT',
                'UID:' . $r['codigo'] . '@' . $host,
                'DTSTAMP:' . $ahora,
                'DTSTART:' . self::utc($r['inicio']),
                'DTEND:' . self::utc($r['fin']),
                'SUMMARY:' . self::texto($resumen),
                'DESCRIPTION:' . self::texto($detalle),
                'STATUS:' . (($r['estado'] ?? 'confirmada') === 'cancelada' ? 'CANCELLED' : 'CONFIRMED'),
                'END:VEVENT'
            );
        }
        $lineas[] = 'END:VCALENDAR';
        return implode("\r\n", array_map([self::class, 'plegar'], $lineas)) . "\r\n";
    }

    /** Las líneas de iCalendar no deben pasar de 75 bytes. */
    private static function plegar(string $linea): string
    {
        $salida = '';
        while (strlen($linea) > 75) {
            $corte = 75;
            while ($corte > 0 && (ord($linea[$corte]) & 0xC0) === 0x80) {
                $corte--; // no cortar a mitad de una letra con tilde
            }
            $salida .= substr($linea, 0, $corte) . "\r\n ";
            $linea = substr($linea, $corte);
        }
        return $salida . $linea;
    }
}
