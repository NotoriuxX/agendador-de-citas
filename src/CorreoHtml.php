<?php
declare(strict_types=1);

namespace App;

/**
 * Plantilla única de correo para los clientes.
 * Es siempre la misma estructura; lo único que cambia de un profesional a otro es el color de su marca
 * y su nombre. El texto principal va siempre oscuro sobre blanco, y lo que va encima del color de marca
 * (franja, etiqueta, botón) elige blanco o negro según el contraste, para que nunca se pierda la información.
 * Usa tablas y estilos en línea porque es lo único que respetan todos los programas de correo.
 */
final class CorreoHtml
{
    private const TEXTO = '#111827';
    private const SUAVE = '#4b5563';
    private const ETIQUETA = '#6b7280';
    private const BORDE = '#e5e7eb';
    private const CAJA = '#f9fafb';
    private const FONDO = '#f3f4f6';
    private const FUENTE = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";

    /**
     * @param array{negocio:string, color:string} $marca
     * @param array{
     *   asunto:string, estado:string, tono?:string, titulo:string, saludo:string, intro:string,
     *   filas?:list<array{0:string,1:string}>, respuestas?:list<array{0:string,1:string}>,
     *   nota?:string, boton?:?array{0:string,1:string}, pie?:string
     * } $m
     */
    public static function render(array $marca, array $m): string
    {
        $color = Apariencia::colorValido($marca['color'] ?? '') ? strtolower($marca['color']) : '#7a3e65';
        $sobre = Apariencia::textoSobre($color);
        $acentoTexto = Apariencia::legibleSobre($color, '#ffffff');
        $neutro = ($m['tono'] ?? '') === 'neutro';
        $pillFondo = $neutro ? '#f3f4f6' : Apariencia::mezclar($color, '#ffffff', 0.88);
        $pillTexto = $neutro ? '#374151' : Apariencia::legibleSobre($color, $pillFondo);
        $f = self::FUENTE;
        $negocio = e($marca['negocio'] ?: 'Tu reserva');

        $filas = '';
        foreach ($m['filas'] ?? [] as $i => [$etiqueta, $valor]) {
            $borde = $i > 0 ? 'border-top:1px solid ' . self::BORDE . ';' : '';
            $filas .= '<tr><td style="padding:10px 0;' . $borde . 'width:34%;vertical-align:top;font:13px/1.4 ' . $f . ';color:' . self::ETIQUETA . ';">'
                . e($etiqueta) . '</td><td style="padding:10px 0;' . $borde . 'vertical-align:top;font:600 15px/1.4 ' . $f . ';color:' . self::TEXTO . ';">'
                . nl2br(e($valor)) . '</td></tr>';
        }
        $detalle = $filas === '' ? '' :
            '<tr><td style="padding:0 32px 8px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . self::CAJA
            . ';border:1px solid ' . self::BORDE . ';border-radius:10px;"><tr><td style="padding:6px 20px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0">'
            . $filas . '</table></td></tr></table></td></tr>';

        $respuestas = '';
        if (!empty($m['respuestas'])) {
            $items = '';
            foreach ($m['respuestas'] as [$p, $r]) {
                $items .= '<p style="margin:0 0 8px;font:14px/1.5 ' . $f . ';color:' . self::TEXTO . ';"><span style="color:' . self::ETIQUETA . ';">'
                    . e($p) . ':</span> ' . e($r) . '</p>';
            }
            $respuestas = '<tr><td style="padding:16px 32px 0;"><p style="margin:0 0 8px;font:600 12px/1.4 ' . $f . ';letter-spacing:.06em;text-transform:uppercase;color:'
                . self::ETIQUETA . ';">Tus respuestas</p>' . $items . '</td></tr>';
        }

        $nota = trim((string) ($m['nota'] ?? '')) === '' ? '' :
            '<tr><td style="padding:16px 32px 0;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border-left:3px solid '
            . $color . ';padding:4px 0 4px 14px;font:14px/1.55 ' . $f . ';color:' . self::SUAVE . ';">' . nl2br(e($m['nota'])) . '</td></tr></table></td></tr>';

        $boton = '';
        if (!empty($m['boton'])) {
            [$textoBoton, $enlace] = $m['boton'];
            $boton = '<tr><td style="padding:28px 32px 4px;"><table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background:' . $color
                . ';border-radius:8px;"><a href="' . e($enlace) . '" style="display:inline-block;padding:13px 24px;font:600 15px/1 ' . $f . ';color:' . $sobre
                . ';text-decoration:none;border-radius:8px;">' . e($textoBoton) . '</a></td></tr></table>'
                . '<p style="margin:14px 0 0;font:12px/1.5 ' . $f . ';color:' . self::ETIQUETA . ';">Si el botón no funciona, copia este enlace:<br><a href="'
                . e($enlace) . '" style="color:' . $acentoTexto . ';word-break:break-all;">' . e($enlace) . '</a></p></td></tr>';
        }

        $pie = e($m['pie'] ?? ('Recibiste este correo porque reservaste una hora con ' . ($marca['negocio'] ?: 'este negocio') . '.'));

        return '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="color-scheme" content="light"><title>' . e($m['asunto']) . '</title></head>'
            . '<body style="margin:0;padding:0;background:' . self::FONDO . ';">'
            . '<div style="display:none;max-height:0;overflow:hidden;">' . e($m['intro']) . '</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . self::FONDO . ';"><tr><td align="center" style="padding:32px 16px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid ' . self::BORDE . ';border-radius:12px;overflow:hidden;">'
            . '<tr><td style="height:4px;line-height:4px;font-size:0;background:' . $color . ';">&nbsp;</td></tr>'
            . '<tr><td style="padding:24px 32px 0;font:700 16px/1.3 ' . $f . ';color:' . self::TEXTO . ';">' . $negocio . '</td></tr>'
            . '<tr><td style="padding:24px 32px 0;"><span style="display:inline-block;padding:5px 12px;border-radius:999px;background:' . $pillFondo
            . ';font:600 12px/1.2 ' . $f . ';color:' . $pillTexto . ';">' . e($m['estado']) . '</span></td></tr>'
            . '<tr><td style="padding:16px 32px 0;"><h1 style="margin:0;font:700 24px/1.25 ' . $f . ';color:' . self::TEXTO . ';">' . e($m['titulo']) . '</h1>'
            . '<p style="margin:12px 0 20px;font:15px/1.6 ' . $f . ';color:' . self::SUAVE . ';">' . e($m['saludo']) . ' ' . e($m['intro']) . '</p></td></tr>'
            . $detalle . $respuestas . $nota . $boton
            . '<tr><td style="padding:32px 32px 28px;"><p style="margin:0;padding-top:20px;border-top:1px solid ' . self::BORDE . ';font:12px/1.6 ' . $f . ';color:'
            . self::ETIQUETA . ';">' . $pie . '</p></td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    /** Versión en texto del mismo correo, para los programas que no muestran HTML. */
    public static function texto(array $m): string
    {
        $t = $m['saludo'] . ' ' . $m['intro'];
        if (!empty($m['filas'])) {
            $t .= "\n\n" . implode("\n", array_map(fn ($f) => $f[0] . ': ' . str_replace("\n", ', ', $f[1]), $m['filas']));
        }
        if (!empty($m['respuestas'])) {
            $t .= "\n\nTus respuestas:\n" . implode("\n", array_map(fn ($r) => '- ' . $r[0] . ': ' . $r[1], $m['respuestas']));
        }
        if (trim((string) ($m['nota'] ?? '')) !== '') {
            $t .= "\n\n" . $m['nota'];
        }
        if (!empty($m['boton'])) {
            $t .= "\n\n" . $m['boton'][0] . ': ' . $m['boton'][1];
        }
        return $t;
    }
}
