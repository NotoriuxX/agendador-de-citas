<?php
declare(strict_types=1);

namespace App;

/**
 * Foto, logo y portada de cada profesional.
 * Toda imagen subida se vuelve a dibujar con GD y se guarda como WebP: así se descartan datos ocultos
 * (ubicación GPS de la foto, archivos disfrazados de imagen) y queda en un tamaño liviano.
 */
final class Imagenes
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    /** tipo => [ancho, alto, recortar] */
    public const TIPOS = [
        'foto' => [400, 400, true],
        'logo' => [480, 240, false],
        'portada' => [1600, 520, true],
        'tarjeta' => [1000, 630, true],
    ];

    public static function carpeta(int $uid): string
    {
        $base = (string) Config::get('SUBIDAS_DIR', dirname(__DIR__) . '/storage/subidas');
        return rtrim($base, '/') . '/' . $uid;
    }

    public static function nombreValido(string $tipo, string $archivo): bool
    {
        return isset(self::TIPOS[$tipo]) && (bool) preg_match('/^' . $tipo . '-[a-f0-9]{16}\.webp$/', $archivo);
    }

    public static function url(int $uid, string $archivo): string
    {
        return $archivo === '' ? '' : '/imagen/' . $uid . '/' . $archivo;
    }

    /**
     * Guarda la imagen subida y devuelve el nombre del archivo nuevo.
     * Lanza \InvalidArgumentException con un mensaje para mostrar si algo no está bien.
     */
    public static function subir(int $uid, string $tipo, array $archivo): string
    {
        if (!isset(self::TIPOS[$tipo])) {
            throw new \InvalidArgumentException('Tipo de imagen no válido.');
        }
        $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new \InvalidArgumentException('La imagen pesa más de 2 MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $archivo['tmp_name'])) {
            throw new \InvalidArgumentException('No llegó la imagen. Inténtalo de nuevo.');
        }
        return self::guardarDesde($uid, $tipo, (string) $archivo['tmp_name']);
    }

    /** Igual que subir(), pero desde un archivo local (se usa en la demo y en las pruebas). */
    public static function guardarDesde(int $uid, string $tipo, string $ruta): string
    {
        [$ancho, $alto, $recortar] = self::TIPOS[$tipo];
        if (filesize($ruta) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('La imagen pesa más de 2 MB.');
        }
        $info = @getimagesize($ruta);
        $abrir = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
        if (!$info || !isset($abrir[$info[2]])) {
            throw new \InvalidArgumentException('Sube una imagen JPG, PNG o WebP.');
        }
        if ($info[0] * $info[1] > 40_000_000) {
            throw new \InvalidArgumentException('La imagen es demasiado grande.');
        }
        $origen = @($abrir[$info[2]])($ruta);
        if (!$origen) {
            throw new \InvalidArgumentException('No se pudo leer la imagen.');
        }
        $ow = imagesx($origen);
        $oh = imagesy($origen);
        if ($recortar) {
            // Recorta al centro para llenar el tamaño exacto.
            $escala = max($ancho / $ow, $alto / $oh);
            $sw = (int) round($ancho / $escala);
            $sh = (int) round($alto / $escala);
            $sx = intdiv($ow - $sw, 2);
            $sy = intdiv($oh - $sh, 2);
            $dw = $ancho;
            $dh = $alto;
        } else {
            // Achica sin recortar (logos).
            $escala = min(1, $ancho / $ow, $alto / $oh);
            [$sx, $sy, $sw, $sh] = [0, 0, $ow, $oh];
            $dw = max(1, (int) round($ow * $escala));
            $dh = max(1, (int) round($oh * $escala));
        }
        $destino = imagecreatetruecolor($dw, $dh);
        imagealphablending($destino, false);
        imagesavealpha($destino, true);
        imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 0, 0, 0, 127));
        imagecopyresampled($destino, $origen, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh);

        $carpeta = self::carpeta($uid);
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
            throw new \RuntimeException('No se pudo crear la carpeta de imágenes.');
        }
        $nombre = $tipo . '-' . bin2hex(random_bytes(8)) . '.webp';
        if (!imagewebp($destino, $carpeta . '/' . $nombre, 85)) {
            throw new \RuntimeException('No se pudo guardar la imagen.');
        }
        return $nombre;
    }

    public static function borrar(int $uid, string $tipo, string $archivo): void
    {
        if (self::nombreValido($tipo, $archivo)) {
            @unlink(self::carpeta($uid) . '/' . $archivo);
        }
    }

    /** Entrega la imagen al navegador. Devuelve false si no existe. */
    public static function enviar(int $uid, string $archivo): bool
    {
        if (!preg_match('/^(foto|logo|portada|tarjeta)-[a-f0-9]{16}\.webp$/', $archivo)) {
            return false;
        }
        $ruta = self::carpeta($uid) . '/' . $archivo;
        if (!is_file($ruta)) {
            return false;
        }
        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($ruta));
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile($ruta);
        return true;
    }
}
