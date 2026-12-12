<?php
declare(strict_types=1);

namespace App;

use DateInterval;
use DateTimeImmutable;

/** Crear, cambiar, cancelar y marcar asistencia de reservas, sin que dos personas tomen la misma hora. */
final class Reservas
{
    /** Cuántas veces un cliente puede cambiar la misma reserva desde su enlace. */
    public const MAX_CAMBIOS = 3;

    // nombre_reserva: el nombre que se escribió al reservar (se muestra al cliente en su enlace y en los correos).
    private const CONSULTA = 'SELECT r.*, CASE WHEN r.nombre <> \'\' THEN r.nombre ELSE c.nombre END AS nombre_reserva,
            s.nombre AS servicio_nombre, s.precio AS servicio_precio, COALESCE(r.precio, s.precio) AS precio_final, s.duracion_min,
            c.nombre AS cliente_nombre, c.correo AS cliente_correo, c.telefono AS cliente_telefono, u.slug AS usuario_slug
        FROM reservas r
        JOIN servicios s ON s.id = r.servicio_id
        JOIN clientes c ON c.id = r.cliente_id
        JOIN usuarios u ON u.id = r.usuario_id';

    /**
     * Ejecuta $fn con la agenda de ese profesional bloqueada, para que dos reservas simultáneas no se crucen.
     * SQLite bloquea la base entera; en MySQL se usa un candado con nombre por profesional.
     */
    private static function conBloqueo(int $uid, callable $fn): mixed
    {
        $pdo = Database::conexion();
        $mysql = Database::driver($pdo) !== 'sqlite';
        $candado = 'agenda_reservas_' . $uid;
        if ($mysql) {
            $st = $pdo->prepare('SELECT GET_LOCK(?, 10)');
            $st->execute([$candado]);
            if ((int) $st->fetchColumn() !== 1) {
                throw new ErrorReserva('Hay mucha gente reservando. Intenta de nuevo en unos segundos.');
            }
            $pdo->beginTransaction();
        } else {
            $pdo->exec('BEGIN IMMEDIATE');
        }
        try {
            $resultado = $fn($pdo);
            $pdo->exec('COMMIT');
            return $resultado;
        } catch (\Throwable $e) {
            try {
                $pdo->exec('ROLLBACK');
            } catch (\PDOException) {
            }
            throw $e;
        } finally {
            if ($mysql) {
                $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$candado]);
            }
        }
    }

    /** Crea la reserva y devuelve su código. Lanza ErrorReserva si la hora ya no está libre. */
    /**
     * $extra puede traer: respuestas (preguntas propias del profesional), precio (con descuento) y descuento (su nombre).
     */
    public static function crear(array $servicio, string $fecha, string $hora, int $clienteId, string $comentario, DateTimeImmutable $ahora, string $nombre = '', array $extra = []): string
    {
        if (!$servicio['activo']) {
            throw new ErrorReserva('Ese servicio ya no está disponible.');
        }
        if (!Disponibilidad::fechaValida($fecha) || !Disponibilidad::horaValida($hora)) {
            throw new ErrorReserva('La fecha u hora no es válida.');
        }
        $uid = (int) $servicio['usuario_id'];
        $respuestas = json_encode(array_values($extra['respuestas'] ?? []), JSON_UNESCAPED_UNICODE);
        $precio = isset($extra['precio']) ? (int) $extra['precio'] : (int) $servicio['precio'];
        $descuento = mb_substr((string) ($extra['descuento'] ?? ''), 0, 150);
        return self::conBloqueo($uid, function ($pdo) use ($servicio, $fecha, $hora, $clienteId, $comentario, $ahora, $uid, $nombre, $respuestas, $precio, $descuento) {
            if (!in_array($hora, Disponibilidad::horasLibres($servicio, $fecha, $ahora), true)) {
                throw new ErrorReserva('Esa hora acaba de ser tomada o ya no está disponible. Elige otra.');
            }
            $inicio = new DateTimeImmutable("$fecha $hora:00");
            $fin = $inicio->add(new DateInterval('PT' . (int) $servicio['duracion_min'] . 'M'));
            $codigo = bin2hex(random_bytes(8));
            $pdo->prepare(
                'INSERT INTO reservas (usuario_id, codigo, servicio_id, cliente_id, nombre, comentario, respuestas, precio, descuento, inicio, fin, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $uid, $codigo, (int) $servicio['id'], $clienteId, mb_substr($nombre, 0, 150), $comentario, $respuestas, $precio, $descuento,
                $inicio->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'), 'confirmada',
            ]);
            return $codigo;
        });
    }

    /** ¿El cliente todavía puede cancelar o cambiar la hora desde su enlace? */
    public static function modificable(array $reserva, DateTimeImmutable $ahora): bool
    {
        $limite = $ahora->modify('+' . Ajustes::int((int) $reserva['usuario_id'], 'aviso_min_horas') . ' hours')->format('Y-m-d H:i:s');
        return $reserva['estado'] === 'confirmada' && $reserva['inicio'] > $limite;
    }

    public static function puedeCambiarHora(array $reserva, DateTimeImmutable $ahora): bool
    {
        return self::modificable($reserva, $ahora) && (int) $reserva['reprogramaciones'] < self::MAX_CAMBIOS;
    }

    /** El cliente cambia su reserva a otro día u hora del mismo servicio. */
    public static function reprogramar(array $reserva, string $fecha, string $hora, DateTimeImmutable $ahora): void
    {
        if (!self::puedeCambiarHora($reserva, $ahora)) {
            throw new ErrorReserva('Esta reserva ya no se puede cambiar en línea. Escribe para coordinar.');
        }
        if (!Disponibilidad::fechaValida($fecha) || !Disponibilidad::horaValida($hora)) {
            throw new ErrorReserva('La fecha u hora no es válida.');
        }
        $uid = (int) $reserva['usuario_id'];
        $servicio = Servicios::buscar($uid, (int) $reserva['servicio_id']) ?? throw new ErrorReserva('El servicio ya no existe.');
        self::conBloqueo($uid, function ($pdo) use ($reserva, $servicio, $fecha, $hora, $ahora) {
            if (!in_array($hora, Disponibilidad::horasLibres($servicio, $fecha, $ahora, (int) $reserva['id']), true)) {
                throw new ErrorReserva('Esa hora acaba de ser tomada o ya no está disponible. Elige otra.');
            }
            $inicio = new DateTimeImmutable("$fecha $hora:00");
            $fin = $inicio->add(new DateInterval('PT' . (int) $servicio['duracion_min'] . 'M'));
            $st = $pdo->prepare(
                "UPDATE reservas SET inicio = ?, fin = ?, reprogramaciones = reprogramaciones + 1, recordatorio_enviado = 0
                 WHERE id = ? AND estado = 'confirmada' AND reprogramaciones < ?"
            );
            $st->execute([$inicio->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'), $reserva['id'], self::MAX_CAMBIOS]);
            if ($st->rowCount() !== 1) {
                throw new ErrorReserva('Esta reserva ya no se puede cambiar en línea.');
            }
        });
    }

    public static function porCodigo(string $codigo): ?array
    {
        if (!preg_match('/^[a-f0-9]{16}$/', $codigo)) {
            return null;
        }
        $st = Database::conexion()->prepare(self::CONSULTA . ' WHERE r.codigo = ?');
        $st->execute([$codigo]);
        return $st->fetch() ?: null;
    }

    public static function porId(int $uid, int $id): ?array
    {
        $st = Database::conexion()->prepare(self::CONSULTA . ' WHERE r.id = ? AND r.usuario_id = ?');
        $st->execute([$id, $uid]);
        return $st->fetch() ?: null;
    }

    /** Reservas desde una fecha, para el panel y el calendario. */
    public static function desde(int $uid, string $desde, bool $incluirCanceladas = false, int $limite = 200): array
    {
        $sql = self::CONSULTA . ' WHERE r.usuario_id = ? AND r.inicio >= ?';
        if (!$incluirCanceladas) {
            $sql .= " AND r.estado = 'confirmada'";
        }
        $sql .= ' ORDER BY r.inicio LIMIT ' . max(1, $limite);
        $st = Database::conexion()->prepare($sql);
        $st->execute([$uid, $desde]);
        return $st->fetchAll();
    }

    /** Horas que ya pasaron y a las que falta marcar si la persona vino (últimos 30 días). */
    public static function porMarcar(int $uid, DateTimeImmutable $ahora): array
    {
        $st = Database::conexion()->prepare(
            self::CONSULTA . " WHERE r.usuario_id = ? AND r.estado = 'confirmada' AND r.asistencia = 'pendiente'
              AND r.inicio <= ? AND r.inicio >= ? ORDER BY r.inicio DESC LIMIT 100"
        );
        $st->execute([$uid, $ahora->format('Y-m-d H:i:s'), $ahora->modify('-30 days')->format('Y-m-d 00:00:00')]);
        return $st->fetchAll();
    }

    public static function cancelar(int $uid, int $id): bool
    {
        $st = Database::conexion()->prepare("UPDATE reservas SET estado = 'cancelada' WHERE id = ? AND usuario_id = ? AND estado = 'confirmada'");
        $st->execute([$id, $uid]);
        return $st->rowCount() === 1;
    }

    /**
     * Marca si la persona vino. La primera vez que viene se le entrega la tarjeta de cliente,
     * y cada visita suma un sello. Devuelve 'tarjeta_nueva', 'sello', 'quitado' o 'sin_cambio'.
     */
    public static function marcarAsistencia(int $uid, int $id, string $valor, DateTimeImmutable $ahora): string
    {
        if (!in_array($valor, ['asistio', 'no_asistio', 'pendiente'], true)) {
            throw new ErrorReserva('Opción no válida.');
        }
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT * FROM reservas WHERE id = ? AND usuario_id = ? AND estado = 'confirmada'");
            $st->execute([$id, $uid]);
            $r = $st->fetch();
            if (!$r) {
                throw new ErrorReserva('No se encontró esa reserva.');
            }
            if ($r['inicio'] > $ahora->format('Y-m-d H:i:s')) {
                throw new ErrorReserva('Solo se puede marcar la asistencia cuando ya llegó la hora.');
            }
            $resultado = 'sin_cambio';
            $conTarjeta = Ajustes::get($uid, 'tarjeta_activa') === '1';
            if ($r['asistencia'] !== $valor) {
                $pdo->prepare('UPDATE reservas SET asistencia = ? WHERE id = ?')->execute([$valor, $id]);
                if ($valor === 'asistio') {
                    $resultado = !$conTarjeta ? 'asistio' : (Tarjetas::sumarSello($uid, (int) $r['cliente_id']) ? 'tarjeta_nueva' : 'sello');
                } elseif ($r['asistencia'] === 'asistio' && $conTarjeta) {
                    Tarjetas::quitarSello($uid, (int) $r['cliente_id']);
                    $resultado = 'quitado';
                }
            }
            $pdo->commit();
            return $resultado;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Números para el inicio del panel. */
    public static function resumen(int $uid, DateTimeImmutable $ahora): array
    {
        $pdo = Database::conexion();
        $hoy = $ahora->format('Y-m-d');
        $lunes = $ahora->modify('monday this week')->format('Y-m-d');
        $domingo = $ahora->modify('sunday this week')->format('Y-m-d');
        $contar = function (string $desde, string $hasta) use ($pdo, $uid): array {
            $st = $pdo->prepare(
                "SELECT COUNT(*) AS cantidad, COALESCE(SUM(COALESCE(r.precio, s.precio)), 0) AS monto
                 FROM reservas r JOIN servicios s ON s.id = r.servicio_id
                 WHERE r.usuario_id = ? AND r.estado = 'confirmada' AND r.inicio >= ? AND r.inicio <= ?"
            );
            $st->execute([$uid, $desde . ' 00:00:00', $hasta . ' 23:59:59']);
            return $st->fetch();
        };
        $uno = function (string $sql) use ($pdo, $uid): int {
            $st = $pdo->prepare($sql);
            $st->execute([$uid]);
            return (int) $st->fetchColumn();
        };
        $semana = $contar($lunes, $domingo);
        return [
            'hoy' => (int) $contar($hoy, $hoy)['cantidad'],
            'semana' => (int) $semana['cantidad'],
            'monto_semana' => (int) $semana['monto'],
            'clientes' => $uno('SELECT COUNT(*) FROM clientes WHERE usuario_id = ?'),
            'tarjetas' => $uno('SELECT COUNT(*) FROM tarjetas WHERE usuario_id = ?'),
        ];
    }
}
