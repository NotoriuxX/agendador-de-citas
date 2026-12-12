<?php
declare(strict_types=1);

namespace App;

/**
 * Envío de correos en MODO PRUEBA: no se manda nada de verdad.
 *   MAIL_DRIVER=log      guarda cada correo en storage/correos.log (por defecto) y, si trae versión HTML,
 *                        la deja en storage/correos/ para abrirla en el navegador
 *   MAIL_DRIVER=memoria  los deja en Mailer::$enviados (para las pruebas)
 *   MAIL_DRIVER=off      no hace nada
 * El envío real (SMTP o un servicio de correo) queda para después, cuando haya cuenta y claves propias.
 */
final class Mailer
{
    /** @var list<array{para: string, asunto: string, cuerpo: string, html: string}> */
    public static array $enviados = [];

    public static function enviar(string $para, string $asunto, string $cuerpo, string $html = ''): void
    {
        $driver = Config::get('MAIL_DRIVER', 'log');
        if ($driver === 'off') {
            return;
        }
        if ($driver === 'memoria') {
            self::$enviados[] = compact('para', 'asunto', 'cuerpo', 'html');
            return;
        }
        // Cualquier otro valor también queda en el registro: esta versión nunca envía correos reales.
        $carpeta = dirname(__DIR__) . '/storage';
        if (!is_dir($carpeta)) {
            @mkdir($carpeta, 0775, true);
        }
        $archivoHtml = '';
        if ($html !== '') {
            $dir = $carpeta . '/correos';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $archivoHtml = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.html';
            file_put_contents($dir . '/' . $archivoHtml, $html, LOCK_EX);
        }
        $texto = sprintf(
            "=== %s (correo simulado, no enviado)\nPara: %s\nAsunto: %s\n%s\n%s\n\n",
            date('Y-m-d H:i:s'),
            str_replace(["\r", "\n"], '', $para),
            str_replace(["\r", "\n"], ' ', $asunto),
            $archivoHtml !== '' ? 'Versión HTML: storage/correos/' . $archivoHtml . "\n" : '',
            $cuerpo
        );
        file_put_contents($carpeta . '/correos.log', $texto, FILE_APPEND | LOCK_EX);
    }
}
