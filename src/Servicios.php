<?php
declare(strict_types=1);

namespace App;

/** Catálogo de servicios: nombre, duración y precio. */
final class Servicios
{
    public static function activos(): array
    {
        return Database::conexion()
            ->query('SELECT * FROM servicios WHERE activo = 1 ORDER BY orden, nombre')
            ->fetchAll();
    }

    public static function todos(): array
    {
        return Database::conexion()->query('SELECT * FROM servicios ORDER BY orden, nombre')->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        $st = Database::conexion()->prepare('SELECT * FROM servicios WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Valida y devuelve [datos, errores]. */
    public static function validar(array $entrada): array
    {
        $datos = [
            'nombre' => trim((string) ($entrada['nombre'] ?? '')),
            'descripcion' => trim((string) ($entrada['descripcion'] ?? '')),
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

    public static function crear(array $d): int
    {
        $pdo = Database::conexion();
        $pdo->prepare('INSERT INTO servicios (nombre, descripcion, duracion_min, precio, activo, orden) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$d['nombre'], $d['descripcion'], $d['duracion_min'], $d['precio'], $d['activo'], $d['orden']]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $id, array $d): void
    {
        Database::conexion()
            ->prepare('UPDATE servicios SET nombre = ?, descripcion = ?, duracion_min = ?, precio = ?, activo = ?, orden = ? WHERE id = ?')
            ->execute([$d['nombre'], $d['descripcion'], $d['duracion_min'], $d['precio'], $d['activo'], $d['orden'], $id]);
    }
}
