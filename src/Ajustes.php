<?php
declare(strict_types=1);

namespace App;

/** Datos del negocio y reglas de cada profesional, guardados como clave/valor. */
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
        'paso_min' => '30',            // cada cuántos minutos se ofrece una hora
        'aviso_min_horas' => '2',      // no se puede reservar, cancelar ni cambiar con menos anticipación
        'dias_max_adelante' => '30',   // hasta cuántos días hacia adelante se puede reservar
        'recordatorio_horas' => '24',  // cuántas horas antes se manda el recordatorio
        'sellos_meta' => '10',         // visitas para ganar el premio de la tarjeta
        'premio' => 'Un servicio de regalo',
        'token_calendario' => '',      // clave del enlace .ics para suscribirse desde Google Calendar
    ];

    /** @var array<int, array<string, string>> */
    private static array $cache = [];

    public static function todos(int $uid): array
    {
        if (!isset(self::$cache[$uid])) {
            $st = Database::conexion()->prepare('SELECT clave, valor FROM ajustes WHERE usuario_id = ?');
            $st->execute([$uid]);
            self::$cache[$uid] = array_merge(self::POR_DEFECTO, array_column($st->fetchAll(), 'valor', 'clave'));
        }
        return self::$cache[$uid];
    }

    public static function get(int $uid, string $clave): string
    {
        return (string) (self::todos($uid)[$clave] ?? '');
    }

    public static function int(int $uid, string $clave): int
    {
        return (int) self::get($uid, $clave);
    }

    public static function guardar(int $uid, array $valores): void
    {
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $borrar = $pdo->prepare('DELETE FROM ajustes WHERE usuario_id = ? AND clave = ?');
            $insertar = $pdo->prepare('INSERT INTO ajustes (usuario_id, clave, valor) VALUES (?, ?, ?)');
            foreach ($valores as $clave => $valor) {
                if (!array_key_exists($clave, self::POR_DEFECTO)) {
                    continue;
                }
                $borrar->execute([$uid, $clave]);
                $insertar->execute([$uid, $clave, (string) $valor]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        unset(self::$cache[$uid]);
    }

    public static function limpiarCache(): void
    {
        self::$cache = [];
    }
}
