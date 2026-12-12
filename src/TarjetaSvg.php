<?php
declare(strict_types=1);

namespace App;

/**
 * Dibuja la tarjeta de cliente como una tarjeta real (proporción de tarjeta de crédito), en SVG.
 * Todo sale de los ajustes de cada profesional: diseño, colores, ícono y forma del sello,
 * premios en el camino, letra, adornos y una foto de fondo (por ejemplo, su tarjeta física).
 * El SVG no usa estilos en línea, así respeta la política de seguridad de la página.
 */
final class TarjetaSvg
{
    public const ANCHO = 1000;
    public const ALTO = 630;

    public const DISENOS = [
        'clasica' => 'Clásica',
        'centrada' => 'Centrada',
        'lateral' => 'Sellos a la derecha',
        'minima' => 'Mínima',
    ];

    public const ICONOS = [
        'estrella' => 'Estrella', 'corazon' => 'Corazón', 'flor' => 'Flor', 'hoja' => 'Hoja',
        'diamante' => 'Diamante', 'corona' => 'Corona', 'una' => 'Uña', 'tijera' => 'Tijera',
        'gota' => 'Gota', 'luna' => 'Luna', 'rayo' => 'Rayo', 'check' => 'Visto',
        'inicial' => 'Mi inicial', 'logo' => 'Mi logo',
    ];

    public const FORMAS = ['circulo' => 'Círculo', 'cuadrado' => 'Cuadrado', 'sin_marco' => 'Sin borde'];

    public const DECORACIONES = ['ninguna' => 'Ninguno', 'manchas' => 'Manchas', 'puntos' => 'Puntos', 'ondas' => 'Ondas'];

    public const FUENTES = [
        'geometrica' => ['Geométrica', "'Century Gothic', 'Montserrat', 'Futura', 'Segoe UI', Arial, sans-serif"],
        'moderna' => ['Moderna', "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"],
        'elegante' => ['Elegante', "'Didot', 'Bodoni MT', 'Playfair Display', Georgia, serif"],
        'clasica' => ['Clásica', "Georgia, 'Times New Roman', serif"],
        'manuscrita' => ['Manuscrita', "'Segoe Script', 'Brush Script MT', 'Snell Roundhand', cursive"],
    ];

    /** Combinaciones listas: fondo, texto, sellos, premios. */
    public const COMBINACIONES = [
        'crema' => ['Crema', '#f4f1ec', '#3f3833', '#8b6f5c', '#c19a4b'],
        'blanca' => ['Blanca', '#ffffff', '#1f1d1b', '#2b2b2b', '#b4475f'],
        'rosa' => ['Rosa', '#f8e9ee', '#4a2a37', '#b4475f', '#c19a4b'],
        'salvia' => ['Salvia', '#eef2ea', '#2c3a2f', '#3f7a4f', '#a07a2c'],
        'noche' => ['Noche', '#1c1b20', '#f1eef2', '#d6b46a', '#e7c77d'],
        'oceano' => ['Océano', '#14334a', '#eef5fa', '#8fd3e8', '#f2c96b'],
    ];

    private static int $contador = 0;

    /** Colores en uso: fondo, texto, sellos y premios. Lo que falte sale de la marca. */
    public static function colores(array $a): array
    {
        $marca = Apariencia::colorValido($a['color_marca'] ?? '') ? strtolower($a['color_marca']) : '#7a3e65';
        $fondo = Apariencia::colorValido($a['tarjeta_fondo'] ?? '') ? strtolower($a['tarjeta_fondo']) : '#f4f1ec';
        $texto = Apariencia::colorValido($a['tarjeta_texto'] ?? '') ? strtolower($a['tarjeta_texto']) : Apariencia::textoSobre($fondo);
        $sello = Apariencia::colorValido($a['tarjeta_color'] ?? '') ? strtolower($a['tarjeta_color']) : $marca;
        $premio = Apariencia::colorValido($a['tarjeta_premio_color'] ?? '') ? strtolower($a['tarjeta_premio_color']) : '#c19a4b';
        return ['fondo' => $fondo, 'texto' => $texto, 'sello' => $sello, 'premio' => $premio];
    }

    /**
     * Premios en el camino, escritos uno por línea como "3 = 10% de descuento".
     * El último sello siempre es el premio principal.
     * @return array<int, string> número de sello => texto corto
     */
    public static function premios(string $texto, int $meta): array
    {
        $premios = [];
        foreach (preg_split('/\R/', $texto) ?: [] as $linea) {
            if (preg_match('/^\s*(\d{1,2})\s*[=:\-]\s*(.+?)\s*$/u', $linea, $m)) {
                $n = (int) $m[1];
                if ($n >= 1 && $n < $meta && count($premios) < 6) {
                    $premios[$n] = mb_substr($m[2], 0, 40);
                }
            }
        }
        ksort($premios);
        $premios[$meta] = 'Premio';
        return $premios;
    }

    /** El próximo premio desde la cantidad de sellos que tiene la persona: [número, texto] o null. */
    public static function siguientePremio(array $a, int $sellos): ?array
    {
        $meta = max(1, (int) ($a['sellos_meta'] ?? 10));
        foreach (self::premios((string) ($a['tarjeta_premios'] ?? ''), $meta) as $n => $texto) {
            if ($n > $sellos) {
                return [$n, $n === $meta ? (string) ($a['premio'] ?? '') : $texto];
            }
        }
        return null;
    }

    /** Lee y valida lo que viene del formulario del panel. @return array{0: array<string,string|int>, 1: string[]} */
    public static function desdeFormulario(array $p): array
    {
        $errores = [];
        $meta = (int) ($p['sellos_meta'] ?? 10);
        $texto = fn (string $k, int $max) => mb_substr(trim((string) ($p[$k] ?? '')), 0, $max);
        $color = function (string $k) use ($p): string {
            $c = strtolower((string) ($p[$k] ?? ''));
            return Apariencia::colorValido($c) ? $c : '';
        };
        $de = fn (string $k, array $lista, string $omision) => isset($lista[$p[$k] ?? '']) ? (string) $p[$k] : $omision;
        $premios = [];
        foreach (preg_split('/\R/', (string) ($p['tarjeta_premios'] ?? '')) ?: [] as $linea) {
            if (trim($linea) === '') {
                continue;
            }
            if (!preg_match('/^\s*(\d{1,2})\s*[=:\-]\s*(.+?)\s*$/u', $linea, $m) || (int) $m[1] < 1 || (int) $m[1] >= $meta) {
                $errores[] = 'Escribe cada premio en el camino como "3 = 10% de descuento", con un número menor que el total de sellos.';
                break;
            }
            $premios[] = (int) $m[1] . ' = ' . mb_substr($m[2], 0, 40);
        }
        $valores = [
            'tarjeta_activa' => !empty($p['tarjeta_activa']) ? '1' : '0',
            'tarjeta_titulo' => $texto('tarjeta_titulo', 40) ?: 'Tarjeta de puntos',
            'tarjeta_mensaje' => $texto('tarjeta_mensaje', 140),
            'tarjeta_etiqueta' => $texto('tarjeta_etiqueta', 20) ?: 'Cliente',
            'premio' => $texto('premio', 150),
            'tarjeta_premios' => implode("\n", array_slice($premios, 0, 6)),
            'sellos_meta' => (string) $meta,
            'tarjeta_diseno' => $de('tarjeta_diseno', self::DISENOS, 'clasica'),
            'tarjeta_icono' => $de('tarjeta_icono', self::ICONOS, 'estrella'),
            'tarjeta_forma' => $de('tarjeta_forma', self::FORMAS, 'circulo'),
            'tarjeta_decoracion' => $de('tarjeta_decoracion', self::DECORACIONES, 'ninguna'),
            'tarjeta_fuente' => $de('tarjeta_fuente', self::FUENTES, 'geometrica'),
            'tarjeta_fondo' => $color('tarjeta_fondo'),
            'tarjeta_texto' => $color('tarjeta_texto'),
            'tarjeta_color' => $color('tarjeta_color'),
            'tarjeta_premio_color' => $color('tarjeta_premio_color'),
            'tarjeta_numeros' => !empty($p['tarjeta_numeros']) ? '1' : '0',
            'tarjeta_marco' => !empty($p['tarjeta_marco']) ? '1' : '0',
            'tarjeta_cabecera' => !empty($p['tarjeta_cabecera']) ? '1' : '0',
            'tarjeta_capa' => (string) max(0, min(90, (int) ($p['tarjeta_capa'] ?? 0))),
        ];
        if ($meta < 2 || $meta > 30) {
            $errores[] = 'La tarjeta puede tener de 2 a 30 sellos.';
        }
        if ($valores['premio'] === '') {
            $errores[] = 'Escribe el premio que gana el cliente al completar la tarjeta.';
        }
        return [$valores, array_values(array_unique($errores))];
    }

    /**
     * La tarjeta completa.
     * @param array $c nombre, sellos y canjes de la persona
     * @param array $op logo e imagen (URL o data:), animar (bool)
     */
    public static function render(array $a, array $c, array $op = []): string
    {
        $id = 'tc' . (++self::$contador);
        $col = self::colores($a);
        $meta = max(2, min(30, (int) ($a['sellos_meta'] ?? 10)));
        $sellos = max(0, min($meta, (int) ($c['sellos'] ?? 0)));
        $ciclo = (int) ($c['canjes'] ?? 0);
        $premios = self::premios((string) ($a['tarjeta_premios'] ?? ''), $meta);
        $diseno = isset(self::DISENOS[$a['tarjeta_diseno'] ?? '']) ? $a['tarjeta_diseno'] : 'clasica';
        $fuente = e((self::FUENTES[$a['tarjeta_fuente'] ?? ''] ?? self::FUENTES['geometrica'])[1]);
        $cabecera = ($a['tarjeta_cabecera'] ?? '1') !== '0';
        $logo = (string) ($op['logo'] ?? '');
        $imagen = (string) ($op['imagen'] ?? '');
        $animar = !empty($op['animar']);
        $etiquetaColor = Apariencia::contraste($col['sello'], $col['fondo']) >= 3 ? $col['sello'] : $col['texto'];
        $W = self::ANCHO;
        $H = self::ALTO;

        $negocio = trim((string) ($a['negocio_nombre'] ?? ''));
        $subtitulo = trim((string) ($a['profesion'] ?? ''));
        $titulo = trim((string) ($a['tarjeta_titulo'] ?? 'Tarjeta de puntos'));
        $etiqueta = trim((string) ($a['tarjeta_etiqueta'] ?? 'Cliente')) ?: 'Cliente';
        $nombre = trim((string) ($c['nombre'] ?? ''));
        $nombre = mb_strlen($nombre) > 28 ? mb_substr($nombre, 0, 27) . '…' : $nombre;
        $T = fn (float $x, float $y, string $s, float $tam, array $extra = []) => self::texto($x, $y, $s, $tam, $col['texto'], $fuente, $extra);

        $g = '<defs>'
            . '<clipPath id="' . $id . '-borde"><rect width="' . $W . '" height="' . $H . '" rx="34"/></clipPath>'
            . '<linearGradient id="' . $id . '-oro" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" stop-color="' . Apariencia::mezclar($col['premio'], '#ffffff', 0.45) . '"/>'
            . '<stop offset=".5" stop-color="' . $col['premio'] . '"/>'
            . '<stop offset=".65" stop-color="' . Apariencia::mezclar($col['premio'], '#ffffff', 0.3) . '"/>'
            . '<stop offset="1" stop-color="' . Apariencia::mezclar($col['premio'], '#000000', 0.25) . '"/>'
            . ($animar ? '<animateTransform attributeName="gradientTransform" type="translate" values="-1 -1; 1 1" dur="3s" repeatCount="indefinite"/>' : '')
            . '</linearGradient>'
            . '<linearGradient id="' . $id . '-fondo" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $col['fondo'] . '"/>'
            . '<stop offset="1" stop-color="' . Apariencia::mezclar($col['fondo'], $col['sello'], 0.88) . '"/></linearGradient>'
            . '</defs><g clip-path="url(#' . $id . '-borde)">';

        // Fondo: color con un leve degradado, y la foto encima si hay una
        $g .= '<rect width="' . $W . '" height="' . $H . '" fill="url(#' . $id . '-fondo)"/>';
        if ($imagen !== '') {
            $capa = max(0, min(90, (int) ($a['tarjeta_capa'] ?? 0)));
            $g .= '<image href="' . e($imagen) . '" x="0" y="0" width="' . $W . '" height="' . $H . '" preserveAspectRatio="xMidYMid slice"/>';
            if ($capa > 0) {
                $g .= '<rect width="' . $W . '" height="' . $H . '" fill="' . $col['fondo'] . '" opacity="' . ($capa / 100) . '"/>';
            }
        }
        $g .= self::decoracion((string) ($a['tarjeta_decoracion'] ?? 'ninguna'), $col);
        if (($a['tarjeta_marco'] ?? '1') === '1') {
            $g .= '<rect x="26" y="26" width="' . ($W - 52) . '" height="' . ($H - 52) . '" rx="18" fill="none" stroke="' . $col['texto'] . '" stroke-opacity=".55" stroke-width="1.2"/>';
        }

        // Pie: mensaje e Instagram, de abajo hacia arriba
        $pie = self::partir((string) ($a['tarjeta_mensaje'] ?? ''), $diseno === 'lateral' ? 34 : 64, 2);
        $ig = trim((string) ($a['instagram'] ?? ''), " @");
        $lineasPie = $pie;
        if ($ig !== '') {
            $lineasPie[] = '@' . $ig;
        }

        $nombreNegocio = function (float $x, float $y, string $ancla, float $anchoMax, float $tamMax) use ($negocio, $logo, $T): string {
            if ($logo !== '') {
                $alto = min(84, $tamMax * 1.6);
                $ancho = min($anchoMax, 260);
                $xi = $ancla === 'middle' ? $x - $ancho / 2 : $x;
                $par = $ancla === 'middle' ? 'xMidYMax' : 'xMinYMax';
                return '<image href="' . e($logo) . '" x="' . $xi . '" y="' . ($y - $alto + 6) . '" width="' . $ancho . '" height="' . $alto . '" preserveAspectRatio="' . $par . ' meet"/>';
            }
            $s = mb_strtoupper($negocio);
            $tam = self::ajustar($s, $anchoMax, $tamMax, 0.3);
            return $T($x, $y, $s, $tam, ['anchor' => $ancla, 'peso' => 300, 'espacio' => round($tam * 0.3, 1)]);
        };
        $banda = function (float $x, float $y, string $ancla) use ($titulo, $col, $T): string {
            $s = mb_strtoupper($titulo);
            $ancho = max(180, mb_strlen($s) * 13.5 + 46);
            $xr = $ancla === 'middle' ? $x - $ancho / 2 : $x;
            return '<rect x="' . $xr . '" y="' . ($y - 26) . '" width="' . $ancho . '" height="38" fill="' . Apariencia::mezclar($col['sello'], $col['fondo'], 0.84) . '"/>'
                . $T($xr + $ancho / 2, $y, $s, 14, ['anchor' => 'middle', 'peso' => 700, 'espacio' => 4]);
        };
        $lineaCliente = function (float $x, float $y, float $hasta, string $ancla) use ($etiqueta, $nombre, $etiquetaColor, $fuente, $col, $T): string {
            $lab = mb_strtoupper($etiqueta);
            if ($ancla === 'middle') {
                return self::texto($x, $y - 38, $lab, 11, $etiquetaColor, $fuente, ['anchor' => 'middle', 'peso' => 700, 'espacio' => 3])
                    . $T($x, $y, $nombre, self::ajustar($nombre, $hasta, 28, 0.05), ['anchor' => 'middle', 'peso' => 300, 'espacio' => 1])
                    . '<line x1="' . ($x - 160) . '" y1="' . ($y + 12) . '" x2="' . ($x + 160) . '" y2="' . ($y + 12) . '" stroke="' . $etiquetaColor . '" stroke-width=".9"/>';
            }
            $xn = $x + mb_strlen($lab) * 10.5 + 22;
            return self::texto($x, $y - 2, $lab, 11, $etiquetaColor, $fuente, ['peso' => 700, 'espacio' => 3])
                . $T($xn, $y, $nombre, self::ajustar($nombre, $hasta - $xn, 26, 0.05), ['peso' => 300, 'espacio' => 1])
                . '<line x1="' . $xn . '" y1="' . ($y + 11) . '" x2="' . $hasta . '" y2="' . ($y + 11) . '" stroke="' . $etiquetaColor . '" stroke-width=".9"/>';
        };
        $numeroCiclo = fn (float $x, float $y, string $ancla) => $ciclo > 0
            ? self::texto($x, $y, 'N° ' . ($ciclo + 1), 12, $etiquetaColor, $fuente, ['anchor' => $ancla, 'peso' => 700, 'espacio' => 2])
            : '';

        $bajoPie = $H - 46 - max(0, count($lineasPie) - 1) * 24;
        if ($diseno === 'lateral') {
            $y = 70;
            if ($cabecera) {
                $g .= $nombreNegocio(70, 118, 'start', 330, 44);
                if ($subtitulo !== '' && $logo === '') {
                    $g .= $T(72, 150, mb_strtoupper($subtitulo), 12, ['espacio' => 6]);
                }
                $g .= $banda(70, 200, 'start') . $numeroCiclo(70, 240, 'start');
                $y = 250;
            }
            $g .= $lineaCliente(70, $y + 70, 400, 'start');
            foreach ($lineasPie as $i => $l) {
                $g .= $T(70, $H - 70 - (count($lineasPie) - 1 - $i) * 24, $l, 15, ['espacio' => 0.6]);
            }
            $zona = [450, 66, 940, $H - 66];
        } elseif ($diseno === 'centrada') {
            $y = 70;
            if ($cabecera) {
                $g .= $nombreNegocio($W / 2, 112, 'middle', 700, 46);
                $g .= $banda($W / 2, 166, 'middle') . $numeroCiclo($W - 70, 70, 'end');
                $y = 196;
            }
            $g .= $lineaCliente($W / 2, $y + 62, 600, 'middle');
            $zona = [90, $y + 88, 910, $bajoPie - 40];
        } elseif ($diseno === 'minima') {
            $y = 60;
            if ($cabecera) {
                $g .= $nombreNegocio(70, 100, 'start', 520, 30);
                $g .= $T($W - 70, 96, mb_strtoupper($titulo), 13, ['anchor' => 'end', 'peso' => 700, 'espacio' => 3]);
                $g .= $numeroCiclo($W - 70, 120, 'end');
                $y = 110;
            }
            $g .= $lineaCliente(70, $y + 54, 620, 'start');
            $zona = [80, $y + 82, 920, $bajoPie - 36];
        } else {
            $y = 70;
            if ($cabecera) {
                $g .= $nombreNegocio(70, 110, 'start', 620, 52);
                if ($subtitulo !== '' && $logo === '') {
                    $g .= $T(73, 142, mb_strtoupper($subtitulo), 13, ['espacio' => 8]);
                }
                $g .= $banda(70, 190, 'start');
                $y = 200;
            }
            $g .= $numeroCiclo($W - 70, 96, 'end');
            $g .= $lineaCliente(70, $y + 62, 620, 'start');
            $zona = [90, $y + 92, 910, $bajoPie - 36];
        }
        if ($diseno !== 'lateral') {
            foreach ($lineasPie as $i => $l) {
                $g .= $T($W / 2, $bajoPie + $i * 24, $l, 15, ['anchor' => 'middle', 'espacio' => 0.8]);
            }
        }

        $g .= self::grilla($id, $a, $col, $zona, $meta, $sellos, $premios, $animar, $logo, $fuente, $negocio);
        $g .= '</g>';

        $etiquetaAria = 'Tarjeta de ' . $nombre . ': ' . $sellos . ' de ' . $meta . ' sellos';
        return '<svg class="tarjeta-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . e($etiquetaAria) . '">' . $g . '</svg>';
    }

    /** Ícono pequeño para listas y enlaces (usa el color del texto). */
    public static function icono(string $clave, string $clase = 'icono-sello'): string
    {
        if (!isset(self::FIGURAS[$clave])) {
            $clave = 'estrella';
        }
        return '<svg class="' . e($clase) . '" viewBox="0 0 100 100" aria-hidden="true">' . self::figura($clave, 'currentColor', 'none') . '</svg>';
    }

    /** Tres puntos de color para los botones de combinaciones. */
    public static function muestraColores(array $colores): string
    {
        $h = '<svg class="puntos-color" viewBox="0 0 54 18" aria-hidden="true">';
        foreach (array_values($colores) as $i => $c) {
            if (Apariencia::colorValido($c)) {
                $h .= '<circle cx="' . (9 + $i * 18) . '" cy="9" r="8" fill="' . $c . '" stroke="#00000026"/>';
            }
        }
        return $h . '</svg>';
    }

    private const FIGURAS = [
        'estrella' => '', // se calcula
        'corazon' => 'M50 88C22 66 6 50 6 32 6 17 17 8 30 8c9 0 16 5 20 12 4-7 11-12 20-12 13 0 24 9 24 24 0 18-16 34-44 56Z',
        'flor' => '',
        'hoja' => 'M86 12C46 12 14 32 14 64c0 8 2 15 6 22 6-14 18-30 40-42-18 14-28 28-32 46 8 3 15 4 22 4 30 0 46-32 36-82Z',
        'diamante' => 'M27 14h46l21 26-44 50L6 40Z',
        'corona' => 'M10 74 16 28l20 22 14-32 14 32 20-22 6 46Zm2 8h76v8H12Z',
        'una' => 'M30 94V44C30 20 39 8 50 8s20 12 20 36v50Z',
        'tijera' => '',
        'gota' => 'M50 6s34 40 34 60c0 18-15 30-34 30S16 84 16 66C16 46 50 6 50 6Z',
        'luna' => 'M62 8C38 12 22 32 22 54c0 24 20 40 42 40 10 0 18-4 24-10C58 84 42 64 42 44c0-16 8-28 20-36Z',
        'rayo' => 'M58 4 16 56h28l-8 40 48-56H56Z',
        'check' => '',
        'inicial' => '',
        'logo' => '',
    ];

    /** Figura dentro de una caja de 100 × 100. $hueco es el color para los detalles calados. */
    private static function figura(string $clave, string $relleno, string $hueco): string
    {
        switch ($clave) {
            case 'estrella':
                return '<path d="' . self::estrella(50, 52, 47, 19) . '" fill="' . $relleno . '"/>';
            case 'flor':
                $p = '';
                for ($i = 0; $i < 5; $i++) {
                    $ang = -M_PI / 2 + $i * 2 * M_PI / 5;
                    $p .= '<circle cx="' . round(50 + cos($ang) * 23, 1) . '" cy="' . round(50 + sin($ang) * 23, 1) . '" r="20" fill="' . $relleno . '"/>';
                }
                return $p . ($hueco !== 'none' ? '<circle cx="50" cy="50" r="11" fill="' . $hueco . '"/>' : '');
            case 'tijera':
                return '<g fill="none" stroke="' . $relleno . '" stroke-width="8" stroke-linecap="round">'
                    . '<circle cx="28" cy="76" r="13"/><circle cx="72" cy="76" r="13"/><path d="M37 66 76 8M63 66 24 8"/></g>';
            case 'check':
                return '<path d="M14 52 38 76 88 22" fill="none" stroke="' . $relleno . '" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"/>';
            case 'diamante':
                return '<path d="' . self::FIGURAS['diamante'] . '" fill="' . $relleno . '"/>'
                    . ($hueco !== 'none' ? '<path d="M6 40h88M27 14l12 26 11 50 11-50 12-26" fill="none" stroke="' . $hueco . '" stroke-width="2.5" stroke-linejoin="round"/>' : '');
            case 'una':
                return '<path d="' . self::FIGURAS['una'] . '" fill="' . $relleno . '"/>'
                    . ($hueco !== 'none' ? '<path d="M41 38c0-12 4-18 9-20" fill="none" stroke="' . $hueco . '" stroke-width="5" stroke-linecap="round"/>' : '');
            default:
                return '<path d="' . (self::FIGURAS[$clave] ?? '') . '" fill="' . $relleno . '"/>';
        }
    }

    private static function grilla(string $id, array $a, array $col, array $zona, int $meta, int $sellos, array $premios, bool $animar, string $logo, string $fuente, string $negocio): string
    {
        [$x0, $y0, $x1, $y1] = $zona;
        $ancho = $x1 - $x0;
        $alto = max(80, $y1 - $y0);
        $conEtiquetas = count($premios) > 0;
        $extra = $conEtiquetas ? 26 : 0;

        // Busca las columnas que dejan los sellos más grandes
        $mejor = [1, 1, 0.0];
        for ($cols = 1; $cols <= min($meta, 10); $cols++) {
            $filas = (int) ceil($meta / $cols);
            $r = min($ancho / $cols * 0.4, ($alto / $filas - $extra) * 0.42, 50);
            if ($r > $mejor[2] + 0.5) {
                $mejor = [$cols, $filas, $r];
            }
        }
        [$cols, $filas, $r] = $mejor;
        $r = max(12, $r);
        $paso = min($ancho / $cols, $r * 2.65);
        $pasoY = min($alto / $filas, $r * 2.2 + $extra + 8);
        $inicioX = $x0 + ($ancho - $paso * ($cols - 1)) / 2;
        $inicioY = $y0 + ($alto - $pasoY * ($filas - 1)) / 2 - $extra / 2;

        $icono = isset(self::ICONOS[$a['tarjeta_icono'] ?? '']) ? $a['tarjeta_icono'] : 'estrella';
        if ($icono === 'logo' && $logo === '') {
            $icono = 'estrella';
        }
        $forma = isset(self::FORMAS[$a['tarjeta_forma'] ?? '']) ? $a['tarjeta_forma'] : 'circulo';
        $numeros = ($a['tarjeta_numeros'] ?? '1') !== '0';
        $grosor = max(1.2, $r / 26);
        $g = '';
        if ($icono === 'logo') {
            $g .= '<clipPath id="' . $id . '-logo"><circle cx="50" cy="50" r="46"/></clipPath>';
        }

        for ($i = 0; $i < $meta; $i++) {
            $n = $i + 1;
            $fila = intdiv($i, $cols);
            $enFila = min($cols, $meta - $fila * $cols);
            $cx = round($inicioX + ($i % $cols) * $paso + ($cols - $enFila) * $paso / 2, 1);
            $cy = round($inicioY + $fila * $pasoY, 1);
            $lleno = $n <= $sellos;
            $esPremio = isset($premios[$n]);
            $tono = $esPremio ? $col['premio'] : $col['sello'];

            // Casilla
            if ($forma !== 'sin_marco' || !$lleno) {
                $relleno = $lleno ? Apariencia::mezclar($tono, $col['fondo'], 0.78) : ($esPremio ? Apariencia::mezclar($tono, $col['fondo'], 0.86) : $col['fondo']);
                $trazo = $forma === 'sin_marco' ? ' stroke-dasharray="3 6" stroke-opacity=".6"' : '';
                $atrib = ' fill="' . $relleno . '"' . ($forma === 'sin_marco' ? ' fill-opacity="0"' : ($lleno ? '' : ' fill-opacity=".72"'))
                    . ' stroke="' . $tono . '" stroke-width="' . round($lleno ? $grosor * 1.3 : $grosor, 2) . '"' . $trazo;
                $g .= $forma === 'cuadrado'
                    ? '<rect x="' . ($cx - $r) . '" y="' . ($cy - $r) . '" width="' . (2 * $r) . '" height="' . (2 * $r) . '" rx="' . round($r * 0.28, 1) . '"' . $atrib . '/>'
                    : '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . round($r, 1) . '"' . $atrib . '/>';
            }

            if ($lleno) {
                $tam = $forma === 'sin_marco' ? $r * 1.7 : $r * 1.12;
                $esc = round($tam / 100, 4);
                $tx = round($cx - 50 * $esc, 1);
                $ty = round($cy - 50 * $esc, 1);
                $relleno = $esPremio ? 'url(#' . $id . '-oro)' : $col['sello'];
                $hueco = Apariencia::mezclar($tono, $col['fondo'], 0.78);
                $clase = $animar ? ' class="sello-anim s' . min($n, 30) . '"' : '';
                if ($icono === 'logo') {
                    $dibujo = '<image href="' . e($logo) . '" x="4" y="4" width="92" height="92" preserveAspectRatio="xMidYMid meet" clip-path="url(#' . $id . '-logo)"/>';
                } elseif ($icono === 'inicial') {
                    $letra = mb_strtoupper(mb_substr($negocio !== '' ? $negocio : 'A', 0, 1));
                    $dibujo = self::texto(50, 70, $letra, 58, $relleno, $fuente, ['anchor' => 'middle', 'peso' => 700]);
                } else {
                    $dibujo = self::figura($icono, $relleno, $hueco);
                }
                $g .= '<g' . $clase . '><g transform="translate(' . $tx . ' ' . $ty . ') scale(' . $esc . ')">' . $dibujo . '</g></g>';
            } elseif ($numeros) {
                $g .= self::texto($cx, $cy + $r * 0.24, (string) $n, round($r * 0.66, 1), $col['texto'], $fuente, ['anchor' => 'middle', 'peso' => 300]);
            }

            if ($esPremio) {
                $txt = mb_strtoupper(self::corto($n === $meta ? 'Premio' : $premios[$n], 14));
                $tamTxt = max(9, min(12, $r * 0.3));
                $w = mb_strlen($txt) * $tamTxt * 0.72 + 18;
                $y = $cy + $r + 8;
                $g .= '<rect x="' . round($cx - $w / 2, 1) . '" y="' . round($y, 1) . '" width="' . round($w, 1) . '" height="' . round($tamTxt + 9, 1) . '" rx="' . round(($tamTxt + 9) / 2, 1) . '" fill="' . Apariencia::mezclar($col['premio'], $col['fondo'], 0.7) . '"/>'
                    . self::texto($cx, $y + $tamTxt + 1.5, $txt, $tamTxt, $col['texto'], $fuente, ['anchor' => 'middle', 'peso' => 700, 'espacio' => 1]);
            }
        }
        return $g;
    }

    private static function decoracion(string $tipo, array $col): string
    {
        $suave = Apariencia::mezclar($col['sello'], $col['fondo'], 0.86);
        switch ($tipo) {
            case 'manchas':
                return '<g fill="' . $suave . '" opacity=".9">'
                    . '<path d="M860 420c60-30 140 10 130 80s-90 100-150 70-40-120 20-150Z"/>'
                    . '<path d="M590 40c40-20 90 0 86 40s-50 60-90 40-36-60 4-80Z"/>'
                    . '<path d="M120 470c40-14 80 10 74 50s-56 50-86 30-28-66 12-80Z"/></g>';
            case 'puntos':
                $p = '';
                for ($f = 0; $f < 5; $f++) {
                    for ($c = 0; $c < 6; $c++) {
                        $p .= '<circle cx="' . (800 + $c * 26) . '" cy="' . (46 + $f * 26) . '" r="3.5"/>';
                    }
                }
                return '<g fill="' . Apariencia::mezclar($col['sello'], $col['fondo'], 0.7) . '">' . $p . '</g>';
            case 'ondas':
                return '<g fill="none" stroke="' . Apariencia::mezclar($col['sello'], $col['fondo'], 0.75) . '" stroke-width="2">'
                    . '<path d="M0 560c120-40 240 40 360 0s240-40 360 0 200 30 280 0"/>'
                    . '<path d="M0 590c120-40 240 40 360 0s240-40 360 0 200 30 280 0"/>'
                    . '<path d="M0 620c120-40 240 40 360 0s240-40 360 0 200 30 280 0"/></g>';
        }
        return '';
    }

    private static function texto(float $x, float $y, string $s, float $tam, string $color, string $fuente, array $o = []): string
    {
        $anc = $o['anchor'] ?? 'start';
        return '<text x="' . round($x, 1) . '" y="' . round($y, 1) . '"' . ($anc !== 'start' ? ' text-anchor="' . $anc . '"' : '')
            . ' font-size="' . round($tam, 1) . '"' . (isset($o['peso']) ? ' font-weight="' . $o['peso'] . '"' : '')
            . (!empty($o['espacio']) ? ' letter-spacing="' . $o['espacio'] . '"' : '')
            . ' fill="' . $color . '" font-family="' . $fuente . '">' . e($s) . '</text>';
    }

    /** Achica la letra para que el texto quepa en el ancho. */
    private static function ajustar(string $s, float $ancho, float $tamMax, float $espacio): float
    {
        $largo = max(1, mb_strlen($s));
        return round(max(14, min($tamMax, $ancho / ($largo * (0.62 + $espacio)))), 1);
    }

    private static function corto(string $s, int $max): string
    {
        return mb_strlen($s) > $max ? rtrim(mb_substr($s, 0, $max - 1)) . '…' : $s;
    }

    /** @return string[] */
    private static function partir(string $s, int $largo, int $maxLineas): array
    {
        $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
        if ($s === '') {
            return [];
        }
        $lineas = [];
        $actual = '';
        foreach (explode(' ', $s) as $palabra) {
            if ($actual !== '' && mb_strlen($actual . ' ' . $palabra) > $largo) {
                $lineas[] = $actual;
                $actual = $palabra;
            } else {
                $actual = $actual === '' ? $palabra : $actual . ' ' . $palabra;
            }
        }
        $lineas[] = $actual;
        if (count($lineas) > $maxLineas) {
            $lineas = array_slice($lineas, 0, $maxLineas);
            $lineas[$maxLineas - 1] = self::corto($lineas[$maxLineas - 1] . '…', $largo);
        }
        return $lineas;
    }

    private static function estrella(float $cx, float $cy, float $R, float $r): string
    {
        $p = [];
        for ($i = 0; $i < 10; $i++) {
            $ang = -M_PI / 2 + $i * M_PI / 5;
            $rad = $i % 2 === 0 ? $R : $r;
            $p[] = round($cx + cos($ang) * $rad, 1) . ',' . round($cy + sin($ang) * $rad, 1);
        }
        return 'M' . implode('L', $p) . 'Z';
    }
}
