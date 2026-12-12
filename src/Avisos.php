<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;

/** Correos al cliente: confirmación, cambio de hora, cancelación y recordatorio (en modo prueba, ver Mailer). */
final class Avisos
{
    private static function enlace(array $r): string
    {
        return rtrim((string) Config::get('APP_URL', 'http://localhost:8000'), '/') . '/reserva/' . $r['codigo'];
    }

    private static function detalle(array $r): string
    {
        $negocio = Ajustes::get((int) $r['usuario_id'], 'negocio_nombre');
        $uid = (int) $r['usuario_id'];
        $lugar = Ajustes::get($uid, 'direccion') ?: Ajustes::get($uid, 'zona');
        $texto = $r['servicio_nombre'] . ' con ' . $negocio . "\n"
            . ucfirst(fecha_larga($r['inicio'])) . ', de ' . hora($r['inicio']) . ' a ' . hora($r['fin'])
            . ($lugar !== '' ? "\n" . $lugar : '');
        $precio = (int) ($r['precio_final'] ?? 0);
        if ($precio > 0 && Ajustes::get($uid, 'mostrar_precios') === '1') {
            $texto .= "\nTotal: " . pesos($precio) . (!empty($r['descuento']) ? ' (con descuento ' . $r['descuento'] . ')' : '');
        }
        return $texto;
    }

    private static function nombre(array $r): string
    {
        return explode(' ', trim((string) $r['nombre_reserva']))[0] ?: 'Hola';
    }

    public static function confirmacion(array $r): void
    {
        Mailer::enviar($r['cliente_correo'], 'Reserva confirmada: ' . $r['servicio_nombre'],
            'Hola ' . self::nombre($r) . ", tu hora quedó reservada.\n\n" . self::detalle($r)
            . self::respuestas($r)
            . (($m = Ajustes::get((int) $r['usuario_id'], 'mensaje_confirmacion')) !== '' ? "\n\n" . $m : '')
            . "\n\nPara ver tu hora" . (Ajustes::get((int) $r['usuario_id'], 'permitir_cambios') === '1' ? ', cambiarla o cancelarla' : '') . ': ' . self::enlace($r));
    }

    private static function respuestas(array $r): string
    {
        $lista = Campos::leer($r['respuestas'] ?? null);
        if (!$lista) {
            return '';
        }
        return "\n\nTus respuestas:\n" . implode("\n", array_map(fn ($x) => '- ' . $x['etiqueta'] . ': ' . $x['valor'], $lista));
    }

    public static function cambio(array $r): void
    {
        Mailer::enviar($r['cliente_correo'], 'Cambiaste tu hora: ' . $r['servicio_nombre'],
            'Hola ' . self::nombre($r) . ", tu hora quedó así:\n\n" . self::detalle($r)
            . "\n\nPara verla o cancelarla: " . self::enlace($r));
    }

    public static function cancelacion(array $r): void
    {
        Mailer::enviar($r['cliente_correo'], 'Reserva cancelada: ' . $r['servicio_nombre'],
            'Hola ' . self::nombre($r) . ", tu hora quedó cancelada.\n\n" . self::detalle($r));
    }

    public static function recordatorio(array $r): void
    {
        Mailer::enviar($r['cliente_correo'], 'Recordatorio de tu hora: ' . $r['servicio_nombre'],
            'Hola ' . self::nombre($r) . ", te recordamos tu hora.\n\n" . self::detalle($r)
            . "\n\nSi necesitas cambiarla o cancelarla: " . self::enlace($r));
    }

    /**
     * Manda los recordatorios que tocan (según las horas que eligió cada profesional) y los marca como enviados.
     * Pensado para correr cada 15 minutos con cron: php bin/recordatorios.php
     */
    public static function enviarRecordatorios(DateTimeImmutable $ahora): int
    {
        $pdo = Database::conexion();
        $st = $pdo->prepare(
            "SELECT r.id, r.codigo FROM reservas r WHERE r.estado = 'confirmada' AND r.recordatorio_enviado = 0
             AND r.inicio > ? AND r.inicio <= ? ORDER BY r.inicio"
        );
        $st->execute([$ahora->format('Y-m-d H:i:s'), $ahora->modify('+7 days')->format('Y-m-d H:i:s')]);
        $marcar = $pdo->prepare('UPDATE reservas SET recordatorio_enviado = 1 WHERE id = ? AND recordatorio_enviado = 0');
        $enviados = 0;
        foreach ($st->fetchAll() as $fila) {
            $r = Reservas::porCodigo($fila['codigo']);
            if (!$r) {
                continue;
            }
            $horas = max(1, Ajustes::int((int) $r['usuario_id'], 'recordatorio_horas'));
            if ($r['inicio'] > $ahora->modify("+$horas hours")->format('Y-m-d H:i:s')) {
                continue;
            }
            // Primero se marca, para que dos procesos a la vez no manden el mismo recordatorio.
            $marcar->execute([$r['id']]);
            if ($marcar->rowCount() === 1) {
                self::recordatorio($r);
                $enviados++;
            }
        }
        return $enviados;
    }
}
