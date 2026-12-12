<?php
declare(strict_types=1);

namespace App;

/** Sesión del panel: login con contraseña cifrada y límite de intentos. */
final class Auth
{
    public const MAX_INTENTOS = 5;
    public const VENTANA_SEG = 900; // 15 minutos

    public static function iniciarSesion(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || str_starts_with((string) Config::get('APP_URL', ''), 'https://');
        session_name('agenda_sesion');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public static function usuario(): ?array
    {
        $id = $_SESSION['usuario_id'] ?? null;
        if (!$id) {
            return null;
        }
        $st = Database::conexion()->prepare('SELECT id, nombre, correo FROM usuarios WHERE id = ?');
        $st->execute([(int) $id]);
        return $st->fetch() ?: null;
    }

    public static function bloqueado(string $ip): bool
    {
        $st = Database::conexion()->prepare('SELECT COUNT(*) FROM intentos_login WHERE ip = ? AND momento > ?');
        $st->execute([$ip, time() - self::VENTANA_SEG]);
        return (int) $st->fetchColumn() >= self::MAX_INTENTOS;
    }

    /** Devuelve true si entró. */
    public static function intentar(string $correo, string $clave, string $ip): bool
    {
        $pdo = Database::conexion();
        $pdo->prepare('DELETE FROM intentos_login WHERE momento < ?')->execute([time() - self::VENTANA_SEG]);
        if (self::bloqueado($ip)) {
            return false;
        }
        $st = $pdo->prepare('SELECT id, clave_hash FROM usuarios WHERE correo = ?');
        $st->execute([mb_strtolower(trim($correo))]);
        $fila = $st->fetch();
        // Se verifica igual aunque el correo no exista, para no revelar qué correos están registrados.
        $hash = $fila['clave_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!$fila || !password_verify($clave, $hash)) {
            $pdo->prepare('INSERT INTO intentos_login (ip, momento) VALUES (?, ?)')->execute([$ip, time()]);
            return false;
        }
        if (password_needs_rehash($fila['clave_hash'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE usuarios SET clave_hash = ? WHERE id = ?')
                ->execute([password_hash($clave, PASSWORD_DEFAULT), $fila['id']]);
        }
        $pdo->prepare('DELETE FROM intentos_login WHERE ip = ?')->execute([$ip]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['usuario_id'] = (int) $fila['id'];
        return true;
    }

    public static function salir(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function crearUsuario(string $nombre, string $correo, string $clave): int
    {
        if (mb_strlen($clave) < 8) {
            throw new \InvalidArgumentException('La contraseña debe tener al menos 8 caracteres.');
        }
        $pdo = Database::conexion();
        $pdo->prepare('INSERT INTO usuarios (nombre, correo, clave_hash) VALUES (?, ?, ?)')
            ->execute([$nombre, mb_strtolower(trim($correo)), password_hash($clave, PASSWORD_DEFAULT)]);
        return (int) $pdo->lastInsertId();
    }

    public static function cambiarClave(int $id, string $actual, string $nueva): bool
    {
        $st = Database::conexion()->prepare('SELECT clave_hash FROM usuarios WHERE id = ?');
        $st->execute([$id]);
        $hash = $st->fetchColumn();
        if (!$hash || !password_verify($actual, $hash) || mb_strlen($nueva) < 8) {
            return false;
        }
        Database::conexion()->prepare('UPDATE usuarios SET clave_hash = ? WHERE id = ?')
            ->execute([password_hash($nueva, PASSWORD_DEFAULT), $id]);
        return true;
    }
}
