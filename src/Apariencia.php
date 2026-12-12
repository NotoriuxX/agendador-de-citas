<?php
declare(strict_types=1);

namespace App;

/**
 * Colores, letra y esquinas de la página de cada profesional.
 * Se entregan como una hoja de estilos propia (/tema/{slug}.css) porque la política de seguridad
 * no permite estilos escritos dentro del HTML.
 */
final class Apariencia
{
    /** Colores sugeridos para elegir con un clic; también se puede poner cualquier otro. */
    public const PALETA = [
        '#7a3e65' => 'Ciruela',
        '#b4475f' => 'Frambuesa',
        '#c26a3d' => 'Terracota',
        '#a07a2c' => 'Dorado',
        '#3f7a4f' => 'Salvia',
        '#2f7a7a' => 'Turquesa',
        '#2f5fa7' => 'Azul',
        '#4b4fb3' => 'Índigo',
        '#6a49a8' => 'Lavanda',
        '#2b2b2b' => 'Carbón',
    ];

    public const FONDOS = ['claro' => 'Claro', 'crema' => 'Crema', 'oscuro' => 'Oscuro'];

    public const FUENTES = [
        'moderna' => ['Moderna', 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
        'clasica' => ['Clásica', 'Georgia, "Times New Roman", serif'],
        'redondeada' => ['Redondeada', 'ui-rounded, "SF Pro Rounded", "Nunito", "Trebuchet MS", sans-serif'],
        'elegante' => ['Elegante', '"Didot", "Bodoni MT", "Playfair Display", Georgia, serif'],
    ];

    public const ESQUINAS = ['rectas' => ['Rectas', 4], 'suaves' => ['Suaves', 12], 'redondas' => ['Redondas', 22]];

    public const ICONOS = ['estrella' => '★', 'corazon' => '♥', 'flor' => '✿', 'tijera' => '✂', 'gota' => '●', 'check' => '✓'];

    public const ESTILOS_TARJETA = ['degradado' => 'Degradado', 'solido' => 'Color sólido', 'claro' => 'Claro con borde'];

    public static function colorValido(string $color): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $color);
    }

    /** @return array{0:int,1:int,2:int} */
    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    private static function hex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', ...array_map(fn ($c) => max(0, min(255, (int) round($c))), $rgb));
    }

    /** Mezcla dos colores: $peso = cuánto del segundo. */
    public static function mezclar(string $a, string $b, float $peso): string
    {
        $x = self::rgb($a);
        $y = self::rgb($b);
        return self::hex([0 => $x[0] + ($y[0] - $x[0]) * $peso, $x[1] + ($y[1] - $x[1]) * $peso, $x[2] + ($y[2] - $x[2]) * $peso]);
    }

    public static function luminancia(string $hex): float
    {
        $c = array_map(function ($v) {
            $v /= 255;
            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /** Contraste WCAG entre dos colores (1 a 21). */
    public static function contraste(string $a, string $b): float
    {
        $la = self::luminancia($a);
        $lb = self::luminancia($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** Texto que se lee bien encima del color (blanco o casi negro). */
    public static function textoSobre(string $color): string
    {
        return self::contraste($color, '#ffffff') >= self::contraste($color, '#1a1a1a') ? '#ffffff' : '#1a1a1a';
    }

    /** Oscurece (o aclara, en fondo oscuro) el color hasta que se lea como texto sobre el fondo. */
    public static function legibleSobre(string $color, string $fondo): string
    {
        $hacia = self::luminancia($fondo) > 0.5 ? '#000000' : '#ffffff';
        for ($i = 0; $i <= 10 && self::contraste($color, $fondo) < 4.5; $i++) {
            $color = self::mezclar($color, $hacia, 0.12);
        }
        return $color;
    }

    /** Advertencia para el panel si el color elegido no se lee bien (como hace Cal.com). */
    public static function aviso(string $color): ?string
    {
        if (!self::colorValido($color)) {
            return null;
        }
        return self::contraste($color, self::textoSobre($color)) < 4.5
            ? 'Ese color tiene poco contraste: los botones se leerán con dificultad. Prueba uno más oscuro o más claro.'
            : null;
    }

    /** Variables de CSS con la marca de un profesional. */
    public static function css(array $a): string
    {
        $color = self::colorValido($a['color_marca'] ?? '') ? strtolower($a['color_marca']) : '#7a3e65';
        $fondos = [
            'claro' => ['#f6f5f3', '#ffffff', '#1f1d1b', '#6b6560', '#e6e1db'],
            'crema' => ['#f5efe6', '#fffdf9', '#2a231c', '#73685c', '#e7ddd0'],
            'oscuro' => ['#141316', '#1e1d21', '#f1eef2', '#a9a3ad', '#34323a'],
        ];
        [$fondo, $tarjeta, $texto, $suave, $borde] = $fondos[$a['fondo'] ?? ''] ?? $fondos['claro'];
        $oscuro = ($a['fondo'] ?? '') === 'oscuro';
        $fuente = (self::FUENTES[$a['fuente'] ?? ''] ?? self::FUENTES['moderna'])[1];
        $radio = (self::ESQUINAS[$a['esquinas'] ?? ''] ?? self::ESQUINAS['suaves'])[1];
        $tarjetaColor = self::colorValido($a['tarjeta_color'] ?? '') ? strtolower($a['tarjeta_color']) : $color;

        $vars = [
            '--fondo' => $fondo,
            '--tarjeta' => $tarjeta,
            '--texto' => $texto,
            '--suave' => $suave,
            '--borde' => $borde,
            '--acento' => $color,
            '--sobre-acento' => self::textoSobre($color),
            '--acento-texto' => self::legibleSobre($color, $tarjeta),
            '--acento-claro' => $oscuro ? self::mezclar($color, $tarjeta, 0.75) : self::mezclar($color, '#ffffff', 0.88),
            '--acento-oscuro' => self::mezclar($color, '#000000', 0.45),
            '--tc-color' => $tarjetaColor,
            '--tc-oscuro' => self::mezclar($tarjetaColor, '#000000', 0.5),
            '--tc-texto' => self::textoSobre($tarjetaColor),
            '--radio' => $radio . 'px',
            '--radio-chico' => max(4, intdiv($radio * 2, 3)) . 'px',
            '--fuente-titulos' => $fuente,
        ];
        $lineas = [];
        foreach ($vars as $k => $v) {
            $lineas[] = '    ' . $k . ': ' . $v . ';';
        }
        return ".tema-pro {\n" . implode("\n", $lineas) . "\n}\n";
    }

    /** Versión para el enlace de la hoja de estilos, así el navegador la vuelve a pedir cuando cambia. */
    public static function version(array $a): string
    {
        $claves = ['color_marca', 'fondo', 'fuente', 'esquinas', 'tarjeta_color'];
        return substr(sha1(implode('|', array_map(fn ($k) => (string) ($a[$k] ?? ''), $claves))), 0, 10);
    }
}
