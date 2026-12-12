<?php
declare(strict_types=1);

namespace App;

/** Lee un archivo .env simple (CLAVE=valor). Las variables de entorno reales tienen prioridad. */
final class Config
{
    private static array $valores = [];

    public static function cargar(string $archivo): void
    {
        if (!is_file($archivo)) {
            return;
        }
        foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $linea = trim($linea);
            if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = array_map('trim', explode('=', $linea, 2));
            self::$valores[$clave] = trim($valor, "\"'");
        }
    }

    public static function get(string $clave, ?string $porDefecto = null): ?string
    {
        $env = getenv($clave);
        if ($env !== false && $env !== '') {
            return $env;
        }
        return self::$valores[$clave] ?? $porDefecto;
    }

    public static function set(string $clave, string $valor): void
    {
        self::$valores[$clave] = $valor;
    }
}
