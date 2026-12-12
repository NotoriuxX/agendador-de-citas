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

    private const TIPOS = [
        'confirmacion' => ['Reserva confirmada', 'Tu hora está reservada', 'tu hora quedó reservada. Aquí tienes el detalle.', ''],
        'cambio' => ['Hora cambiada', 'Tu hora cambió', 'tu hora quedó así.', ''],
        'cancelacion' => ['Reserva cancelada', 'Tu hora fue cancelada', 'tu hora quedó cancelada. Si quieres, puedes reservar otra cuando te acomode.', 'neutro'],
        'recordatorio' => ['Recordatorio', 'Te esperamos pronto', 'te recordamos tu próxima hora.', ''],
    ];

    /** Arma el contenido del correo (el mismo para la versión HTML y la de texto). */
    public static function mensaje(array $r, string $tipo): array
    {
        [$estado, $titulo, $intro, $tono] = self::TIPOS[$tipo];
        $uid = (int) $r['usuario_id'];
        $lugar = Ajustes::get($uid, 'direccion') ?: Ajustes::get($uid, 'zona');
        $filas = [
            ['Servicio', (string) $r['servicio_nombre']],
            ['Fecha', ucfirst(fecha_larga($r['inicio']))],
            ['Hora', hora($r['inicio']) . ' a ' . hora($r['fin'])],
        ];
        if ($lugar !== '') {
            $filas[] = ['Lugar', $lugar];
        }
        $precio = (int) ($r['precio_final'] ?? 0);
        if ($precio > 0 && Ajustes::get($uid, 'mostrar_precios') === '1') {
            $filas[] = ['Total', pesos($precio) . (!empty($r['descuento']) ? ' (con descuento ' . $r['descuento'] . ')' : '')];
        }
        $cambios = Ajustes::get($uid, 'permitir_cambios') === '1';
        $boton = match ($tipo) {
            'cancelacion' => null,
            'confirmacion' => [$cambios ? 'Ver, cambiar o cancelar' : 'Ver mi reserva', self::enlace($r)],
            default => [$cambios ? 'Cambiar o cancelar' : 'Ver mi reserva', self::enlace($r)],
        };
        $negocio = Ajustes::get($uid, 'negocio_nombre');
        return [
            'asunto' => $estado . ': ' . $r['servicio_nombre'],
            'estado' => $estado,
            'tono' => $tono,
            'titulo' => $titulo,
            'saludo' => 'Hola ' . self::nombre($r) . ',',
            'intro' => $intro,
            'filas' => $filas,
            'respuestas' => $tipo === 'confirmacion'
                ? array_map(fn ($x) => [$x['etiqueta'], $x['valor']], Campos::leer($r['respuestas'] ?? null)) : [],
            'nota' => $tipo === 'confirmacion' ? Ajustes::get($uid, 'mensaje_confirmacion') : '',
            'boton' => $boton,
            'pie' => 'Recibiste este correo porque reservaste una hora con ' . ($negocio ?: 'este negocio') . '.',
        ];
    }

    /** El correo listo en HTML, con el color de marca del profesional. */
    public static function html(array $r, string $tipo): string
    {
        $uid = (int) $r['usuario_id'];
        return CorreoHtml::render(
            ['negocio' => Ajustes::get($uid, 'negocio_nombre'), 'color' => Ajustes::get($uid, 'color_marca')],
            self::mensaje($r, $tipo)
        );
    }

    private static function mandar(array $r, string $tipo): void
    {
        $m = self::mensaje($r, $tipo);
        Mailer::enviar($r['cliente_correo'], $m['asunto'], CorreoHtml::texto($m), self::html($r, $tipo));
    }

    private static function nombre(array $r): string
    {
        return explode(' ', trim((string) $r['nombre_reserva']))[0] ?: 'Hola';
    }

    public static function confirmacion(array $r): void
    {
        self::mandar($r, 'confirmacion');
    }

    public static function cambio(array $r): void
    {
        self::mandar($r, 'cambio');
    }

    public static function cancelacion(array $r): void
    {
        self::mandar($r, 'cancelacion');
    }

    public static function recordatorio(array $r): void
    {
        self::mandar($r, 'recordatorio');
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
