<?php
declare(strict_types=1);

namespace App;

/** Plantillas PHP simples con escape de HTML. */
final class Vista
{
    public static function mostrar(string $plantilla, array $datos = [], int $estado = 200): void
    {
        http_response_code($estado);
        $contenido = self::render($plantilla, $datos);
        echo self::render('layout', $datos + ['contenido' => $contenido]);
    }

    public static function render(string $plantilla, array $datos = []): string
    {
        $archivo = dirname(__DIR__) . '/views/' . $plantilla . '.php';
        extract($datos, EXTR_SKIP);
        ob_start();
        require $archivo;
        return (string) ob_get_clean();
    }

    public static function redirigir(string $ruta): never
    {
        header('Location: ' . $ruta, true, 303);
        exit;
    }

    public static function aviso(string $texto, string $tipo = 'ok'): void
    {
        $_SESSION['aviso'] = ['texto' => $texto, 'tipo' => $tipo];
    }

    public static function tomarAviso(): ?array
    {
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);
        return $aviso;
    }
}
