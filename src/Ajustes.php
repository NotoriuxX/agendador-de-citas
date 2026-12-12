<?php
declare(strict_types=1);

namespace App;

/** Datos del negocio y reglas de reserva, guardados como clave/valor. */
final class Ajustes
{
    public const POR_DEFECTO = [
        'negocio_nombre' => 'Mi agenda',
        'profesional_nombre' => '',
        'profesion' => '',
        'descripcion' => '',
        'zona' => '',
        'telefono' => '',
        'instagram' => '',
        'paso_min' => '30',           // cada cuántos minutos se ofrece una hora
        'aviso_min_horas' => '2',     // no se puede reservar con menos anticipación
        'dias_max_adelante' => '30',  // hasta cuántos días hacia adelante se puede reservar
        'token_calendario' => '',     // clave del enlace .ics para suscribirse desde Google Calendar
    ];

    private static ?array $cache = null;

    public static function todos(): array
    {
        if (self::$cache === null) {
            $filas = Database::conexion()->query('SELECT clave, valor FROM ajustes')->fetchAll();
            self::$cache = array_merge(self::POR_DEFECTO, array_column($filas, 'valor', 'clave'));
        }
        return self::$cache;
    }

    public static function get(string $clave): string
    {
        return (string) (self::todos()[$clave] ?? '');
    }

    public static function int(string $clave): int
    {
        return (int) self::get($clave);
    }

    public static function guardar(array $valores): void
    {
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            foreach ($valores as $clave => $valor) {
                if (!array_key_exists($clave, self::POR_DEFECTO)) {
                    continue;
                }
                $pdo->prepare('DELETE FROM ajustes WHERE clave = ?')->execute([$clave]);
                $pdo->prepare('INSERT INTO ajustes (clave, valor) VALUES (?, ?)')->execute([$clave, (string) $valor]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::$cache = null;
    }

    public static function limpiarCache(): void
    {
        self::$cache = null;
    }
}
