<?php
declare(strict_types=1);

namespace App;

/** Catálogo de servicios de cada profesional: nombre, duración y precio. */
final class Servicios
{
    public static function activos(int $uid): array
    {
        $st = Database::conexion()->prepare('SELECT * FROM servicios WHERE usuario_id = ? AND activo = 1 ORDER BY orden, nombre');
        $st->execute([$uid]);
        return $st->fetchAll();
    }

    public static function todos(int $uid): array
    {
        $st = Database::conexion()->prepare('SELECT * FROM servicios WHERE usuario_id = ? ORDER BY orden, nombre');
        $st->execute([$uid]);
        return $st->fetchAll();
    }

    /** Solo devuelve el servicio si es de ese profesional. */
    public static function buscar(int $uid, int $id): ?array
    {
        $st = Database::conexion()->prepare('SELECT * FROM servicios WHERE id = ? AND usuario_id = ?');
        $st->execute([$id, $uid]);
        return $st->fetch() ?: null;
    }

    /** Valida y devuelve [datos, errores]. */
    public static function validar(array $entrada): array
    {
        $datos = [
            'nombre' => trim((string) ($entrada['nombre'] ?? '')),
            'descripcion' => mb_substr(trim((string) ($entrada['descripcion'] ?? '')), 0, 1000),
            'duracion_min' => (int) ($entrada['duracion_min'] ?? 0),
            'precio' => (int) preg_replace('/\D/', '', (string) ($entrada['precio'] ?? '0')),
            'activo' => !empty($entrada['activo']) ? 1 : 0,
            'orden' => (int) ($entrada['orden'] ?? 0),
        ];
        $errores = [];
        if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 150) {
            $errores[] = 'El nombre es obligatorio (máximo 150 caracteres).';
        }
        if ($datos['duracion_min'] < 5 || $datos['duracion_min'] > 600) {
            $errores[] = 'La duración debe estar entre 5 y 600 minutos.';
        }
        return [$datos, $errores];
    }

    public static function crear(int $uid, array $d): int
    {
        $pdo = Database::conexion();
        $pdo->prepare('INSERT INTO servicios (usuario_id, nombre, descripcion, duracion_min, precio, activo, orden) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$uid, $d['nombre'], $d['descripcion'], $d['duracion_min'], $d['precio'], $d['activo'], $d['orden']]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $uid, int $id, array $d): bool
    {
        $st = Database::conexion()->prepare(
            'UPDATE servicios SET nombre = ?, descripcion = ?, duracion_min = ?, precio = ?, activo = ?, orden = ? WHERE id = ? AND usuario_id = ?'
        );
        $st->execute([$d['nombre'], $d['descripcion'], $d['duracion_min'], $d['precio'], $d['activo'], $d['orden'], $id, $uid]);
        return $st->rowCount() === 1 || self::buscar($uid, $id) !== null;
    }
}
