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
