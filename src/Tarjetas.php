<?php
declare(strict_types=1);

namespace App;

/**
 * Tarjeta de cliente: se entrega cuando la persona asiste a su primera cita.
 * Cada visita suma un sello; al llegar a la meta se canjea el premio.
 */
final class Tarjetas
{
    public static function deCliente(int $uid, int $clienteId): ?array
    {
        $st = Database::conexion()->prepare('SELECT * FROM tarjetas WHERE usuario_id = ? AND cliente_id = ?');
        $st->execute([$uid, $clienteId]);
        return $st->fetch() ?: null;
    }

    /** Para la página pública de la tarjeta: solo el nombre de pila de la persona. */
    public static function porCodigo(string $codigo): ?array
    {
        if (!preg_match('/^[a-f0-9]{16}$/', $codigo)) {
            return null;
        }
        $st = Database::conexion()->prepare(
            'SELECT t.*, c.nombre AS cliente_nombre, u.slug AS usuario_slug
             FROM tarjetas t JOIN clientes c ON c.id = t.cliente_id JOIN usuarios u ON u.id = t.usuario_id
             WHERE t.codigo = ?'
        );
        $st->execute([$codigo]);
        return $st->fetch() ?: null;
    }

    /** Suma un sello. Devuelve true si la tarjeta se creó ahora (primera visita). */
    public static function sumarSello(int $uid, int $clienteId): bool
    {
        $pdo = Database::conexion();
        $st = $pdo->prepare('UPDATE tarjetas SET sellos = sellos + 1 WHERE usuario_id = ? AND cliente_id = ?');
        $st->execute([$uid, $clienteId]);
        if ($st->rowCount() === 1) {
            return false;
        }
        $pdo->prepare('INSERT INTO tarjetas (usuario_id, cliente_id, codigo, sellos) VALUES (?, ?, ?, 1)')
            ->execute([$uid, $clienteId, bin2hex(random_bytes(8))]);
        return true;
    }

    public static function quitarSello(int $uid, int $clienteId): void
    {
        Database::conexion()
            ->prepare('UPDATE tarjetas SET sellos = sellos - 1 WHERE usuario_id = ? AND cliente_id = ? AND sellos > 0')
            ->execute([$uid, $clienteId]);
    }

    /** Descuenta los sellos de la meta y cuenta un premio entregado. */
    public static function canjear(int $uid, int $tarjetaId): bool
    {
        $meta = max(1, Ajustes::int($uid, 'sellos_meta'));
        $st = Database::conexion()->prepare(
            'UPDATE tarjetas SET sellos = sellos - ?, canjes = canjes + 1 WHERE id = ? AND usuario_id = ? AND sellos >= ?'
        );
        $st->execute([$meta, $tarjetaId, $uid, $meta]);
        return $st->rowCount() === 1;
    }
}
