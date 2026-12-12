<?php
declare(strict_types=1);

namespace App;

/** Datos del negocio y reglas de cada profesional, guardados como clave/valor. */
final class Ajustes
{
    public const POR_DEFECTO = [
        'negocio_nombre' => 'Mi agenda',
        'profesional_nombre' => '',
        'profesion' => '',
        'descripcion' => '',
        'zona' => '',
        'telefono' => '',
        'instagram' => '',
        'paso_min' => '30',            // cada cuántos minutos se ofrece una hora
        'aviso_min_horas' => '2',      // no se puede reservar, cancelar ni cambiar con menos anticipación
        'dias_max_adelante' => '30',   // hasta cuántos días hacia adelante se puede reservar
        'recordatorio_horas' => '24',  // cuántas horas antes se manda el recordatorio
        'sellos_meta' => '10',         // visitas para ganar el premio de la tarjeta
        'premio' => 'Un servicio de regalo',
        'token_calendario' => '',      // clave del enlace .ics para suscribirse desde Google Calendar

        // Página pública: imagen y textos
        'bienvenida' => '',            // frase corta bajo el nombre
        'direccion' => '',
        'whatsapp' => '',
        'politicas' => '',             // política de cancelación o atrasos
        'mensaje_confirmacion' => '',  // texto extra que ve el cliente al reservar
        'texto_boton' => 'Reservar',
        'mostrar_precios' => '1',
        'mostrar_duracion' => '1',
        'permitir_cambios' => '1',     // el cliente puede cambiar o cancelar desde su enlace

        // Apariencia
        'color_marca' => '#7a3e65',
        'fondo' => 'claro',            // claro, crema u oscuro
        'fuente' => 'moderna',         // moderna, clasica, redondeada o elegante
        'esquinas' => 'suaves',        // rectas, suaves o redondas
        'foto' => '',                  // nombres de archivo en storage/subidas/{id}/
        'logo' => '',
        'portada' => '',

        // Campos que vienen por defecto en el formulario (nombre y correo siempre van)
        'campo_telefono' => 'opcional',     // obligatorio, opcional u oculto
        'etiqueta_telefono' => 'Teléfono',
        'campo_comentario' => 'opcional',
        'etiqueta_comentario' => 'Comentario para la profesional',

        // Tarjeta de cliente
        'tarjeta_activa' => '1',
        'tarjeta_titulo' => 'Tarjeta de puntos',
        'tarjeta_mensaje' => 'Suma un sello cada vez que vienes a tu hora.',
        'tarjeta_etiqueta' => 'Cliente',     // "Clienta", "Paciente", "Socio"…
        'tarjeta_premios' => '',             // premios en el camino, uno por línea: "3 = 10% de descuento"
        'tarjeta_diseno' => 'clasica',       // clasica, centrada, lateral o minima (ver TarjetaSvg)
        'tarjeta_icono' => 'estrella',
        'tarjeta_forma' => 'circulo',
        'tarjeta_fuente' => 'geometrica',
        'tarjeta_decoracion' => 'ninguna',
        'tarjeta_fondo' => '#f4f1ec',
        'tarjeta_texto' => '#3f3833',
        'tarjeta_color' => '',               // color de los sellos; vacío: el de la marca
        'tarjeta_premio_color' => '#c19a4b',
        'tarjeta_numeros' => '1',
        'tarjeta_marco' => '1',
        'tarjeta_cabecera' => '1',           // nombre del negocio y título; se apaga si la foto de fondo ya los trae
        'tarjeta_imagen' => '',              // foto de fondo, por ejemplo la tarjeta física escaneada
        'tarjeta_capa' => '0',               // velo del color de fondo sobre la foto, 0 a 90 %
    ];

    /** @var array<int, array<string, string>> */
    private static array $cache = [];

    public static function todos(int $uid): array
    {
        if (!isset(self::$cache[$uid])) {
            $st = Database::conexion()->prepare('SELECT clave, valor FROM ajustes WHERE usuario_id = ?');
            $st->execute([$uid]);
            self::$cache[$uid] = array_merge(self::POR_DEFECTO, array_column($st->fetchAll(), 'valor', 'clave'));
        }
        return self::$cache[$uid];
    }

    public static function get(int $uid, string $clave): string
    {
        return (string) (self::todos($uid)[$clave] ?? '');
    }

    public static function int(int $uid, string $clave): int
    {
        return (int) self::get($uid, $clave);
    }

    public static function guardar(int $uid, array $valores): void
    {
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $borrar = $pdo->prepare('DELETE FROM ajustes WHERE usuario_id = ? AND clave = ?');
            $insertar = $pdo->prepare('INSERT INTO ajustes (usuario_id, clave, valor) VALUES (?, ?, ?)');
            foreach ($valores as $clave => $valor) {
                if (!array_key_exists($clave, self::POR_DEFECTO)) {
                    continue;
                }
                $borrar->execute([$uid, $clave]);
                $insertar->execute([$uid, $clave, (string) $valor]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        unset(self::$cache[$uid]);
    }

    public static function limpiarCache(): void
    {
        self::$cache = [];
    }
}
