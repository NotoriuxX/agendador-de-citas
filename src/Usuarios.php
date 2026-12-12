<?php
declare(strict_types=1);

namespace App;

/** Profesionales con cuenta (los que pagan). Cada uno tiene su página pública por nombre. */
final class Usuarios
{
    public static function crear(string $nombre, string $correo, string $clave, string $rol = 'profesional'): int
    {
        $nombre = trim($nombre);
        $correo = mb_strtolower(trim($correo));
        if ($nombre === '' || mb_strlen($nombre) > 150) {
            throw new \InvalidArgumentException('Escribe el nombre de la persona.');
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('El correo no es válido.');
        }
        if (mb_strlen($clave) < 8) {
            throw new \InvalidArgumentException('La contraseña debe tener al menos 8 caracteres.');
        }
        $pdo = Database::conexion();
        $pdo->prepare('INSERT INTO usuarios (nombre, correo, clave_hash, slug, rol) VALUES (?, ?, ?, ?, ?)')
            ->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT), Slug::unico($nombre), $rol === 'admin' ? 'admin' : 'profesional']);
        $id = (int) $pdo->lastInsertId();
        Ajustes::guardar($id, [
            'negocio_nombre' => $nombre,
            'profesional_nombre' => $nombre,
            'token_calendario' => bin2hex(random_bytes(20)),
        ]);
        return $id;
    }

    public static function porId(int $id): ?array
    {
        $st = Database::conexion()->prepare('SELECT id, nombre, correo, slug, activo, rol FROM usuarios WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function porSlug(string $slug): ?array
    {
        if (!Slug::valido($slug)) {
            return null;
        }
        $st = Database::conexion()->prepare('SELECT id, nombre, correo, slug, activo FROM usuarios WHERE slug = ? AND activo = 1');
        $st->execute([$slug]);
        return $st->fetch() ?: null;
    }

    public static function cambiarSlug(int $id, string $slug): bool
    {
        if (!Slug::libre($slug, $id)) {
            return false;
        }
        Database::conexion()->prepare('UPDATE usuarios SET slug = ? WHERE id = ?')->execute([$slug, $id]);
        return true;
    }

    /** Busca al dueño de un enlace de calendario. */
    public static function porTokenCalendario(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{40}$/', $token)) {
            return null;
        }
        $st = Database::conexion()->prepare("SELECT usuario_id, valor FROM ajustes WHERE clave = 'token_calendario' AND valor = ?");
        $st->execute([$token]);
        $fila = $st->fetch();
        if (!$fila || !hash_equals((string) $fila['valor'], $token)) {
            return null;
        }
        return self::porId((int) $fila['usuario_id']);
    }
}
