<?php
declare(strict_types=1);

namespace App;

/**
 * Pedidos que un profesional le hace al administrador de la plataforma,
 * por ejemplo que le diseñe la tarjeta de cliente o su página.
 * El administrador los ve en su panel y además le llega un aviso por correo (simulado en modo prueba).
 */
final class Solicitudes
{
    public const TIPOS = [
        'tarjeta' => 'Diseño de la tarjeta de cliente',
        'pagina' => 'Diseño de la página de reservas',
        'otro' => 'Otra cosa',
    ];

    public static function crear(int $uid, string $tipo, string $mensaje): int
    {
        if (!isset(self::TIPOS[$tipo])) {
            throw new \InvalidArgumentException('Elige qué quieres que te personalicen.');
        }
        $mensaje = mb_substr(trim($mensaje), 0, 2000);
        if ($mensaje === '') {
            throw new \InvalidArgumentException('Cuéntanos qué te gustaría.');
        }
        $pdo = Database::conexion();
        $pdo->prepare('INSERT INTO solicitudes (usuario_id, tipo, mensaje) VALUES (?, ?, ?)')->execute([$uid, $tipo, $mensaje]);
        $id = (int) $pdo->lastInsertId();

        $admin = (string) Config::get('ADMIN_CORREO', '');
        if ($admin !== '') {
            $pro = Usuarios::porId($uid);
            Mailer::enviar($admin, 'Nueva solicitud: ' . self::TIPOS[$tipo],
                ($pro['nombre'] ?? 'Un profesional') . ' (/' . ($pro['slug'] ?? '') . ") pidió: " . self::TIPOS[$tipo] . "\n\n" . $mensaje
                . "\n\nRevísala en el panel, sección Solicitudes.");
        }
        return $id;
    }

    public static function deUsuario(int $uid): array
    {
        $st = Database::conexion()->prepare('SELECT * FROM solicitudes WHERE usuario_id = ? ORDER BY id DESC');
        $st->execute([$uid]);
        return $st->fetchAll();
    }

    /** Para el administrador: todas, las pendientes primero. */
    public static function todas(): array
    {
        return Database::conexion()->query(
            "SELECT s.*, u.nombre AS usuario_nombre, u.correo AS usuario_correo, u.slug AS usuario_slug
             FROM solicitudes s JOIN usuarios u ON u.id = s.usuario_id
             ORDER BY CASE WHEN s.estado = 'pendiente' THEN 0 ELSE 1 END, s.id DESC"
        )->fetchAll();
    }

    public static function pendientes(): int
    {
        return (int) Database::conexion()->query("SELECT COUNT(*) FROM solicitudes WHERE estado = 'pendiente'")->fetchColumn();
    }

    public static function marcar(int $id, string $estado): void
    {
        if (in_array($estado, ['pendiente', 'atendida'], true)) {
            Database::conexion()->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?')->execute([$estado, $id]);
        }
    }
}
