<?php
declare(strict_types=1);

/** Escapa texto para mostrarlo en HTML. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pesos(int $monto): string
{
    return '$' . number_format($monto, 0, ',', '.');
}

function duracion(int $minutos): string
{
    $h = intdiv($minutos, 60);
    $m = $minutos % 60;
    return trim(($h ? $h . ' h ' : '') . ($m ? $m . ' min' : ''));
}

/** "martes 16 de diciembre" */
function fecha_larga(string $fecha): string
{
    static $dias = [1 => 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
    static $meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $d = new DateTimeImmutable(substr($fecha, 0, 10));
    return $dias[(int) $d->format('N')] . ' ' . (int) $d->format('j') . ' de ' . $meses[(int) $d->format('n')];
}

function hora(string $fechaHora): string
{
    return substr($fechaHora, 11, 5);
}

function url(string $ruta = '/', array $query = []): string
{
    return $ruta . ($query ? '?' . http_build_query($query) : '');
}

/** "lun", "mar", ... */
function dia_corto(string $fecha): string
{
    static $dias = [1 => 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom'];
    return $dias[(int) (new DateTimeImmutable(substr($fecha, 0, 10)))->format('N')];
}

/** "ene", "feb", ... */
function mes_corto(string $fecha): string
{
    static $meses = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    return $meses[(int) (new DateTimeImmutable(substr($fecha, 0, 10)))->format('n')];
}

function inicial(string $texto): string
{
    return mb_strtoupper(mb_substr(trim($texto) ?: '?', 0, 1));
}

/** Íconos simples dibujados con líneas (sin archivos ni librerías externas). */
function icono(string $nombre): string
{
    static $trazos = [
        'calendario' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'inicio' => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'personas' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.6c2.6.2 4.6 2 5.4 5.4"/>',
        'servicios' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'reloj' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'formulario' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'descuento' => '<path d="M20 12l-8 8-8-8V4h8z"/><circle cx="8.5" cy="8.5" r="1.5"/>',
        'paleta' => '<path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.6-.8 1.6-1.6 0-1.2-1-1.6-1-2.6 0-1 .8-1.8 1.8-1.8H17a4 4 0 0 0 4-4c0-4.4-4-8-9-8z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10.5" cy="7.5" r="1"/><circle cx="15" cy="7.5" r="1"/>',
        'tarjeta' => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/>',
        'ajustes' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'bandeja' => '<path d="M3 13l3-8h12l3 8v6H3z"/><path d="M3 13h5l1.5 2.5h5L16 13h5"/>',
        'salir' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
        'externo' => '<path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/>',
        'ubicacion' => '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'telefono' => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/>',
        'chat' => '<path d="M4 20l1.5-4A8 8 0 1 1 9 19.3z"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'flecha' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'atras' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'copiar' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
        'regalo' => '<rect x="3" y="9" width="18" height="12" rx="1.5"/><path d="M3 13h18M12 9v12M12 9C9 9 7 4 9.5 4S12 9 12 9zM12 9c3 0 5-5 2.5-5S12 9 12 9z"/>',
        'imagen' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
        'escudo' => '<path d="M12 3l8 3v6c0 4.5-3.3 8-8 9-4.7-1-8-4.5-8-9V6z"/>',
        'dinero' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>',
        'estrella' => '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>',
        'arriba' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'abajo' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'basura' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'mas' => '<path d="M12 5v14M5 12h14"/>',
    ];
    $trazo = $trazos[$nombre] ?? '';
    return '<svg class="ico" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $trazo . '</svg>';
}
