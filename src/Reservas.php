<?php
declare(strict_types=1);

namespace App;

use DateInterval;
use DateTimeImmutable;
/** Crear, buscar y cancelar reservas sin que dos personas tomen la misma hora. */
final class Reservas
{
    /** Valida los datos del cliente y devuelve [datos, errores]. */
    public static function validarCliente(array $entrada): array
    {
        $datos = [
            'nombre' => trim((string) ($entrada['nombre'] ?? '')),
            'correo' => trim((string) ($entrada['correo'] ?? '')),
            'telefono' => preg_replace('/[^\d+ ]/', '', (string) ($entrada['telefono'] ?? '')),
            'comentario' => trim((string) ($entrada['comentario'] ?? '')),
        ];
        $errores = [];
        if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 150) {
            $errores[] = 'Escribe tu nombre.';
        }
        if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($datos['correo']) > 190) {
            $errores[] = 'Escribe un correo válido.';
        }
        if (mb_strlen($datos['telefono']) > 30) {
            $errores[] = 'El teléfono es demasiado largo.';
        }
        if (mb_strlen($datos['comentario']) > 500) {
            $errores[] = 'El comentario puede tener hasta 500 caracteres.';
        }
        return [$datos, $errores];
    }

    /** Crea la reserva y devuelve su código. Lanza ErrorReserva si la hora ya no está libre. */
    public static function crear(array $servicio, string $fecha, string $hora, array $cliente, DateTimeImmutable $ahora): string
    {
        if (!$servicio['activo']) {
            throw new ErrorReserva('Ese servicio ya no está disponible.');
        }
        if (!Disponibilidad::fechaValida($fecha) || !Disponibilidad::horaValida($hora)) {
            throw new ErrorReserva('La fecha u hora no es válida.');
        }

        $pdo = Database::conexion();
        $mysql = Database::driver($pdo) !== 'sqlite';

        // Bloqueo para que dos reservas al mismo tiempo no se crucen.
        if ($mysql) {
            $ok = $pdo->query("SELECT GET_LOCK('agenda_reservas', 10)")->fetchColumn();
            if ((int) $ok !== 1) {
                throw new ErrorReserva('Hay mucha gente reservando. Intenta de nuevo en unos segundos.');
            }
            $pdo->beginTransaction();
        } else {
            $pdo->exec('BEGIN IMMEDIATE');
        }

        try {
            if (!in_array($hora, Disponibilidad::horasLibres($servicio, $fecha, $ahora), true)) {
                throw new ErrorReserva('Esa hora acaba de ser tomada o ya no está disponible. Elige otra.');
            }
            $inicio = new DateTimeImmutable("$fecha $hora:00");
            $fin = $inicio->add(new DateInterval('PT' . (int) $servicio['duracion_min'] . 'M'));
            $codigo = bin2hex(random_bytes(8));
            $pdo->prepare(
                'INSERT INTO reservas (codigo, servicio_id, cliente_nombre, cliente_correo, cliente_telefono, comentario, inicio, fin, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $codigo, (int) $servicio['id'], $cliente['nombre'], $cliente['correo'], $cliente['telefono'],
                $cliente['comentario'], $inicio->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'), 'confirmada',
            ]);
            $pdo->exec('COMMIT');
            return $codigo;
        } catch (\Throwable $e) {
            if ($mysql ? $pdo->inTransaction() : true) {
                try {
                    $pdo->exec('ROLLBACK');
                } catch (\PDOException) {
                }
            }
            throw $e;
        } finally {
            if ($mysql) {
                $pdo->query("SELECT RELEASE_LOCK('agenda_reservas')");
            }
        }
    }

    public static function porCodigo(string $codigo): ?array
    {
        if (!preg_match('/^[a-f0-9]{16}$/', $codigo)) {
            return null;
        }
        $st = Database::conexion()->prepare(
            'SELECT r.*, s.nombre AS servicio_nombre, s.precio AS servicio_precio
             FROM reservas r JOIN servicios s ON s.id = r.servicio_id WHERE r.codigo = ?'
        );
        $st->execute([$codigo]);
        return $st->fetch() ?: null;
    }

    public static function porId(int $id): ?array
    {
        $st = Database::conexion()->prepare(
            'SELECT r.*, s.nombre AS servicio_nombre FROM reservas r JOIN servicios s ON s.id = r.servicio_id WHERE r.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Reservas desde una fecha, para el panel. */
    public static function desde(string $desde, bool $incluirCanceladas = false, int $limite = 200): array
    {
        $sql = 'SELECT r.*, s.nombre AS servicio_nombre, s.precio AS servicio_precio
                FROM reservas r JOIN servicios s ON s.id = r.servicio_id WHERE r.inicio >= ?';
        if (!$incluirCanceladas) {
            $sql .= " AND r.estado = 'confirmada'";
        }
        $sql .= ' ORDER BY r.inicio LIMIT ' . max(1, $limite);
        $st = Database::conexion()->prepare($sql);
        $st->execute([$desde]);
        return $st->fetchAll();
    }

    public static function cancelar(int $id): bool
    {
        $st = Database::conexion()->prepare("UPDATE reservas SET estado = 'cancelada' WHERE id = ? AND estado = 'confirmada'");
        $st->execute([$id]);
        return $st->rowCount() === 1;
    }
}
