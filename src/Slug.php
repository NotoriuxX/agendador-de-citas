<?php
declare(strict_types=1);

namespace App;

/**
 * Dirección pública de cada profesional, hecha con su nombre: "Camila Ejemplo" -> /camila-ejemplo.
 * Si el nombre ya está tomado se agrega un número: /camila-ejemplo-2.
 */
final class Slug
{
    /** Rutas de la app que nadie puede usar como dirección. */
    public const RESERVADOS = [
        'login', 'salir', 'panel', 'css', 'js', 'img', 'reserva', 'reservas', 'reservar', 'tarjeta',
        'tarjetas', 'calendario', 'calendario-ics', 'registro', 'admin', 'api', 'olvidar', 'ayuda',
        'precios', 'planes', 'contacto', 'favicon-ico', 'robots-txt', 'index-php',
    ];

    public static function desde(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $texto = strtr($texto, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i', 'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u', 'ñ' => 'n', 'ç' => 'c',
        ]);
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto) ?? '';
        $texto = trim(substr($texto, 0, 60), '-');
        return $texto !== '' ? $texto : 'agenda';
    }

    public static function valido(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
            && strlen($slug) <= 70
            && !in_array($slug, self::RESERVADOS, true);
    }

    /** Devuelve un slug libre a partir del nombre. $excepto: id del usuario que ya lo tiene (al editar). */
    public static function unico(string $nombre, int $excepto = 0): string
    {
        $base = self::desde($nombre);
        $st = Database::conexion()->prepare('SELECT 1 FROM usuarios WHERE slug = ? AND id <> ?');
        for ($n = 1; $n < 1000; $n++) {
            $candidato = $n === 1 ? $base : $base . '-' . $n;
            if (!self::valido($candidato)) {
                continue;
            }
            $st->execute([$candidato, $excepto]);
            if (!$st->fetchColumn()) {
                return $candidato;
            }
        }
        return $base . '-' . bin2hex(random_bytes(3));
    }

    public static function libre(string $slug, int $excepto = 0): bool
    {
        $st = Database::conexion()->prepare('SELECT 1 FROM usuarios WHERE slug = ? AND id <> ?');
        $st->execute([$slug, $excepto]);
        return self::valido($slug) && !$st->fetchColumn();
    }
}
