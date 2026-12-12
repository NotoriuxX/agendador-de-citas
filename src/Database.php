<?php
declare(strict_types=1);

namespace App;

use PDO;

/** Conexión única con PDO. SQLite para probar en local, MySQL/MariaDB en el hosting. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function conexion(): PDO
    {
        if (self::$pdo === null) {
            $dsn = Config::get('DB_DSN', 'sqlite:' . dirname(__DIR__) . '/storage/agenda.sqlite');
            self::$pdo = self::crear($dsn, Config::get('DB_USER'), Config::get('DB_PASS'));
        }
        return self::$pdo;
    }

    public static function crear(string $dsn, ?string $usuario = null, ?string $clave = null): PDO
    {
        // Una ruta SQLite relativa se toma desde la carpeta del proyecto, no desde donde se ejecuta PHP.
        if (str_starts_with($dsn, 'sqlite:') && !str_starts_with($dsn, 'sqlite::memory:')) {
            $ruta = substr($dsn, 7);
            if ($ruta !== '' && $ruta[0] !== '/' && !preg_match('/^[A-Za-z]:[\\\\\/]/', $ruta)) {
                $dsn = 'sqlite:' . dirname(__DIR__) . '/' . $ruta;
            }
        }
        $pdo = new PDO($dsn, $usuario, $clave, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (self::driver($pdo) === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        } else {
            $pdo->exec("SET NAMES utf8mb4");
        }
        return $pdo;
    }

    /** Para pruebas: usar otra conexión (por ejemplo SQLite en memoria). */
    public static function usar(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function driver(PDO $pdo): string
    {
        return (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    /** Crea las tablas si no existen. */
    public static function instalar(PDO $pdo): void
    {
        $archivo = dirname(__DIR__) . '/database/schema.' . (self::driver($pdo) === 'sqlite' ? 'sqlite' : 'mysql') . '.sql';
        foreach (array_filter(array_map('trim', explode(';', (string) file_get_contents($archivo)))) as $sentencia) {
            $pdo->exec($sentencia);
        }
        // Bases creadas con una versión anterior: agregar las columnas nuevas si faltan.
        $columnas = [
            ['usuarios', 'rol', "VARCHAR(20) NOT NULL DEFAULT 'profesional'"],
            ['clientes', 'datos_extra', 'TEXT NULL'],
            ['reservas', 'respuestas', 'TEXT NULL'],
            ['reservas', 'precio', 'INTEGER NULL'],
            ['reservas', 'descuento', 'TEXT NULL'],
        ];
        foreach ($columnas as [$tabla, $columna, $tipo]) {
            try {
                $pdo->query("SELECT $columna FROM $tabla LIMIT 1");
            } catch (\PDOException) {
                $pdo->exec("ALTER TABLE $tabla ADD COLUMN $columna $tipo");
            }
        }
    }
}
