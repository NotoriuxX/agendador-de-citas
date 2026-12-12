<?php
declare(strict_types=1);

namespace App;

/**
 * Clientes de cada profesional. Se guardan al reservar para que la próxima vez no tengan que escribir todo de nuevo.
 * Un mismo correo es un mismo cliente dentro de la agenda de ese profesional.
 */
final class Clientes
{
    /** Valida los datos del formulario y devuelve [datos, errores]. */
    public static function validar(array $entrada): array
    {
        $datos = [
            'nombre' => trim((string) ($entrada['nombre'] ?? '')),
            'correo' => mb_strtolower(trim((string) ($entrada['correo'] ?? ''))),
            'telefono' => trim(preg_replace('/[^\d+ ]/', '', (string) ($entrada['telefono'] ?? '')) ?? ''),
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

    /**
     * Crea el cliente o reutiliza el que ya tiene ese correo, y devuelve su fila.
     * Los datos guardados solo se actualizan si quien reserva trae el token de ese cliente (mismo dispositivo),
     * para que nadie pueda cambiar el nombre o teléfono de otra persona escribiendo su correo.
     * La fila trae '_propio' = true solo si es un cliente nuevo o vino con su token: únicamente entonces
     * se puede recordar en el dispositivo, para no entregarle a nadie los datos de otra persona.
     */
    public static function guardar(int $uid, array $datos, ?string $tokenDispositivo = null): array
    {
        $pdo = Database::conexion();
        $st = $pdo->prepare('SELECT * FROM clientes WHERE usuario_id = ? AND correo = ?');
        $st->execute([$uid, $datos['correo']]);
        $existente = $st->fetch();
        if ($existente) {
            $existente['_propio'] = $tokenDispositivo !== null && hash_equals((string) $existente['token'], $tokenDispositivo);
            if ($existente['_propio']) {
                $pdo->prepare('UPDATE clientes SET nombre = ?, telefono = ? WHERE id = ?')
                    ->execute([$datos['nombre'], $datos['telefono'], $existente['id']]);
                $existente['nombre'] = $datos['nombre'];
                $existente['telefono'] = $datos['telefono'];
            }
            return $existente;
        }
        $token = bin2hex(random_bytes(16));
        $pdo->prepare('INSERT INTO clientes (usuario_id, nombre, correo, telefono, token) VALUES (?, ?, ?, ?, ?)')
            ->execute([$uid, $datos['nombre'], $datos['correo'], $datos['telefono'], $token]);
        return (self::porId($uid, (int) $pdo->lastInsertId()) ?? []) + ['_propio' => true];
    }

    public static function porId(int $uid, int $id): ?array
    {
        $st = Database::conexion()->prepare('SELECT * FROM clientes WHERE id = ? AND usuario_id = ?');
        $st->execute([$id, $uid]);
        return $st->fetch() ?: null;
    }

    public static function porToken(int $uid, string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $st = Database::conexion()->prepare('SELECT * FROM clientes WHERE usuario_id = ? AND token = ?');
        $st->execute([$uid, $token]);
        $fila = $st->fetch();
        return $fila && hash_equals((string) $fila['token'], $token) ? $fila : null;
    }

    /** Lista para el panel, con cuántas veces vino, su próxima hora y sus sellos. */
    public static function listar(int $uid, string $buscar = ''): array
    {
        $sql = "SELECT c.*,
                    (SELECT COUNT(*) FROM reservas r WHERE r.cliente_id = c.id AND r.asistencia = 'asistio') AS visitas,
                    (SELECT MAX(r.inicio) FROM reservas r WHERE r.cliente_id = c.id AND r.estado = 'confirmada') AS ultima,
                    t.sellos, t.codigo AS tarjeta_codigo
                FROM clientes c LEFT JOIN tarjetas t ON t.cliente_id = c.id
                WHERE c.usuario_id = ?";
        $params = [$uid];
        if ($buscar !== '') {
            $sql .= " AND (c.nombre LIKE ? ESCAPE '!' OR c.correo LIKE ? ESCAPE '!' OR c.telefono LIKE ? ESCAPE '!')";
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%';
            array_push($params, $like, $like, $like);
        }
        $sql .= ' ORDER BY c.nombre LIMIT 500';
        $st = Database::conexion()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function historial(int $uid, int $clienteId): array
    {
        $st = Database::conexion()->prepare(
            'SELECT r.*, s.nombre AS servicio_nombre FROM reservas r JOIN servicios s ON s.id = r.servicio_id
             WHERE r.usuario_id = ? AND r.cliente_id = ? ORDER BY r.inicio DESC LIMIT 200'
        );
        $st->execute([$uid, $clienteId]);
        return $st->fetchAll();
    }

    /** Guarda las respuestas a las preguntas propias para mostrarlas listas la próxima vez (solo si el cliente es "propio"). */
    public static function guardarExtras(int $id, array $valores): void
    {
        Database::conexion()->prepare('UPDATE clientes SET datos_extra = ? WHERE id = ?')
            ->execute([json_encode($valores, JSON_UNESCAPED_UNICODE), $id]);
    }

    public static function extras(?array $cliente): array
    {
        $datos = json_decode((string) ($cliente['datos_extra'] ?? ''), true);
        return is_array($datos) ? $datos : [];
    }
}
