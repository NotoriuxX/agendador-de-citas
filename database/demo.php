<?php
declare(strict_types=1);

use App\Ajustes;
use App\Campos;
use App\Clientes;
use App\Database;
use App\Descuentos;
use App\Imagenes;
use App\Disponibilidad;
use App\Reservas;
use App\Servicios;
use App\Solicitudes;
use App\Usuarios;

/**
 * Datos inventados para probar. Ningún nombre, correo ni teléfono es real.
 * Profesionales (contraseña demo1234 para los tres):
 *   demo@ejemplo.cl   -> /camila-ejemplo     (manicurista)
 *   otra@ejemplo.cl   -> /camila-ejemplo-2   (mismo nombre, por eso lleva el -2)
 *   pedro@ejemplo.cl  -> /pedro-prueba       (barbero)
 * Administrador de la plataforma (ve las solicitudes de personalización):
 *   admin@ejemplo.cl  (contraseña demo1234)
 */

/** Dibuja una imagen de ejemplo con GD (degradado y una letra), para que la demo no use fotos reales. */
function demo_imagen(int $uid, string $tipo, string $color, string $letra): string
{
    if (!function_exists('imagecreatetruecolor')) {
        return '';
    }
    [$ancho, $alto] = Imagenes::TIPOS[$tipo];
    $img = imagecreatetruecolor($ancho, $alto);
    [$r, $g, $b] = sscanf($color, '#%02x%02x%02x');
    for ($y = 0; $y < $alto; $y++) {
        $t = $y / max(1, $alto - 1);
        $c = imagecolorallocate($img, (int) ($r + (255 - $r) * $t * .35), (int) ($g + (255 - $g) * $t * .35), (int) ($b + (255 - $b) * $t * .35));
        imageline($img, 0, $y, $ancho, $y, $c);
    }
    $blanco = imagecolorallocatealpha($img, 255, 255, 255, 90);
    for ($i = 0; $i < 6; $i++) {
        $d = (int) (min($ancho, $alto) * (0.35 + $i * 0.18));
        imagefilledellipse($img, (int) ($ancho * (0.15 + 0.17 * $i)), (int) ($alto * ($i % 2 ? 0.2 : 0.85)), $d, $d, $blanco);
    }
    if ($tipo !== 'portada' && $tipo !== 'tarjeta') {
        $fuente = 5;
        $txt = imagecolorallocate($img, 255, 255, 255);
        $escala = imagecreatetruecolor(imagefontwidth($fuente), imagefontheight($fuente));
        imagefill($escala, 0, 0, imagecolorallocatealpha($escala, 0, 0, 0, 127));
        imagesavealpha($escala, true);
        imagestring($escala, $fuente, 0, 0, $letra, $txt);
        $tam = (int) ($alto * 0.55);
        imagecopyresized($img, $escala, (int) (($ancho - $tam * 0.6) / 2), (int) (($alto - $tam) / 2), 0, 0, (int) ($tam * 0.6), $tam, imagefontwidth($fuente), imagefontheight($fuente));
    }
    $tmp = tempnam(sys_get_temp_dir(), 'demo');
    imagepng($img, $tmp);
    try {
        return Imagenes::guardarDesde($uid, $tipo, $tmp);
    } finally {
        @unlink($tmp);
    }
}
function cargar_demo(DateTimeImmutable $ahora): void
{
    $profesionales = [
        [
            'Camila Ejemplo', 'demo@ejemplo.cl',
            ['negocio_nombre' => 'Estudio Demo', 'profesion' => 'Manicurista', 'zona' => 'Santiago Centro', 'instagram' => 'estudio.demo',
             'descripcion' => "Atención en estudio propio, con hora agendada.\nTrabajos prolijos y materiales de calidad.",
             'premio' => 'Un esmaltado permanente de regalo', 'sellos_meta' => '8',
             'color_marca' => '#7a3e65', 'fondo' => 'crema', 'fuente' => 'elegante', 'esquinas' => 'redondas',
             'bienvenida' => 'Uñas cuidadas, sin apuro y con hora.', 'texto_boton' => 'Agendar',
             'direccion' => 'Av. Ejemplo 123, depto 45', 'whatsapp' => '+56 9 0000 0000',
             'politicas' => "Puedes cambiar o cancelar hasta 2 horas antes.\nSi llegas más de 15 minutos tarde, puede que no alcancemos a atenderte.",
             'mensaje_confirmacion' => 'Llega 5 minutos antes. Toca el timbre del depto 45.',
             'etiqueta_comentario' => '¿Algo que debamos saber?', 'campo_telefono' => 'obligatorio',
             'tarjeta_titulo' => 'Tarjeta de puntos', 'tarjeta_etiqueta' => 'Clienta', 'tarjeta_icono' => 'estrella',
             'tarjeta_premios' => "1 = 10% dto\n5 = 15% dto", 'tarjeta_decoracion' => 'manchas',
             'tarjeta_fondo' => '#f4f1ec', 'tarjeta_texto' => '#3f3833', 'tarjeta_color' => '#8b6f5c',
             'tarjeta_mensaje' => 'Suma un sello en cada visita. El descuento se aplica al total de tu atención.'],
            [
                ['Manicure tradicional', 'Limado, cutícula y esmalte.', 45, 12000],
                ['Esmaltado permanente', 'Dura hasta tres semanas.', 60, 18000],
                ['Uñas acrílicas', 'Set completo con diseño simple.', 120, 30000],
                ['Diseño con relieve', 'Cromados, ojo de gato o relieve.', 90, 25000],
                ['Retiro de esmaltado', 'Retiro cuidadoso sin dañar la uña.', 30, 6000],
            ],
            [[2, '10:00', '14:00'], [2, '15:00', '19:00'], [3, '10:00', '14:00'], [3, '15:00', '19:00'],
             [4, '10:00', '14:00'], [4, '15:00', '19:00'], [5, '10:00', '14:00'], [5, '15:00', '19:00'], [6, '10:00', '15:00']],
        ],
        [
            'Camila Ejemplo', 'otra@ejemplo.cl',
            ['negocio_nombre' => 'Kine Demo', 'profesion' => 'Kinesióloga', 'zona' => 'Providencia',
             'descripcion' => 'Rehabilitación y kinesiología deportiva. Atención con hora.',
             'premio' => 'Una sesión de masaje de descarga', 'sellos_meta' => '10',
             'color_marca' => '#2f7a7a', 'fondo' => 'claro', 'fuente' => 'moderna', 'esquinas' => 'suaves',
             'bienvenida' => 'Vuelve a moverte sin dolor.', 'mostrar_precios' => '1',
             'etiqueta_comentario' => 'Cuéntanos tu lesión o molestia', 'campo_comentario' => 'obligatorio',
             'tarjeta_activa' => '0'],
            [
                ['Evaluación inicial', 'Primera sesión con evaluación completa.', 60, 25000],
                ['Sesión de kinesiología', 'Tratamiento de 45 minutos.', 45, 20000],
                ['Masaje de descarga', 'Para después del entrenamiento.', 45, 18000],
            ],
            [[1, '09:00', '13:00'], [1, '14:00', '18:00'], [3, '09:00', '13:00'], [5, '14:00', '19:00']],
        ],
        [
            'Pedro Prueba', 'pedro@ejemplo.cl',
            ['negocio_nombre' => 'Barbería Demo', 'profesion' => 'Barbero', 'zona' => 'Ñuñoa', 'instagram' => 'barberia.demo',
             'descripcion' => 'Cortes clásicos y modernos, perfilado de barba.',
             'premio' => 'Un corte gratis', 'sellos_meta' => '6',
             'color_marca' => '#a07a2c', 'fondo' => 'oscuro', 'fuente' => 'clasica', 'esquinas' => 'rectas',
             'bienvenida' => 'Cortes clásicos, buena conversación.', 'texto_boton' => 'Reservar hora',
             'campo_telefono' => 'oculto', 'etiqueta_comentario' => 'Comentario',
             'tarjeta_titulo' => 'Tarjeta de la casa', 'tarjeta_icono' => 'tijera', 'tarjeta_forma' => 'cuadrado',
             'tarjeta_diseno' => 'lateral', 'tarjeta_fuente' => 'clasica', 'tarjeta_premios' => '3 = 20% dto',
             'tarjeta_fondo' => '#1c1b20', 'tarjeta_texto' => '#f1eef2', 'tarjeta_color' => '#d6b46a', 'tarjeta_premio_color' => '#e7c77d',
             'tarjeta_capa' => '55', 'tarjeta_mensaje' => 'Un sello por corte.'],
            [
                ['Corte de pelo', 'Lavado y corte.', 30, 10000],
                ['Corte y barba', 'Corte con perfilado de barba.', 45, 15000],
                ['Perfilado de barba', 'Con toalla caliente.', 20, 7000],
            ],
            [[2, '11:00', '20:00'], [3, '11:00', '20:00'], [4, '11:00', '20:00'], [5, '11:00', '20:00'], [6, '10:00', '16:00']],
        ],
    ];

    $clientasDemo = [
        ['Bruno Prueba', 'bruno@ejemplo.cl'], ['Carla Ejemplo', 'carla@ejemplo.cl'],
        ['Diego Ficticio', 'diego@ejemplo.cl'], ['Elena Muestra', 'elena@ejemplo.cl'],
        ['Fernanda Demo', 'fernanda@ejemplo.cl'], ['Gabriela Test', 'gabriela@ejemplo.cl'],
        ['Hugo Simulado', 'hugo@ejemplo.cl'], ['Irene Inventada', 'irene@ejemplo.cl'],
    ];

    $pdo = Database::conexion();
    foreach ($profesionales as $n => [$nombre, $correo, $ajustes, $servicios, $tramos]) {
        $uid = Usuarios::crear($nombre, $correo, 'demo1234');
        Ajustes::guardar($uid, $ajustes + [
            'profesional_nombre' => $nombre,
            'telefono' => '+56 9 0000 000' . $n,
            'paso_min' => '30', 'aviso_min_horas' => '2', 'dias_max_adelante' => '30', 'recordatorio_horas' => '24',
        ]);
        foreach ($servicios as $i => [$sNombre, $desc, $min, $precio]) {
            Servicios::crear($uid, ['nombre' => $sNombre, 'descripcion' => $desc, 'duracion_min' => $min, 'precio' => $precio, 'activo' => 1, 'orden' => $i]);
        }
        Disponibilidad::guardarHorario($uid, $tramos);
        Disponibilidad::bloquear($uid, $ahora->modify('+10 days')->format('Y-m-d'), 'Día libre (demo)');

        // Imágenes de ejemplo dibujadas (no son fotos reales) y preguntas y descuentos propios.
        $color = $ajustes['color_marca'];
        Ajustes::guardar($uid, [
            'foto' => demo_imagen($uid, 'foto', $color, mb_substr($nombre, 0, 1)),
            'portada' => demo_imagen($uid, 'portada', $color, ''),
            'logo' => $n === 2 ? demo_imagen($uid, 'logo', $color, 'B') : '',
            'tarjeta_imagen' => $n === 2 ? demo_imagen($uid, 'tarjeta', '#3a2f22', '') : '',
        ]);
        if ($n === 0) {
            Campos::crearSugerido($uid, 'primera');
            Campos::crearSugerido($uid, 'conociste');
            Campos::crear($uid, ['etiqueta' => '¿Tienes alguna alergia?', 'tipo' => 'texto', 'opciones' => '', 'ayuda' => 'Por ejemplo, a algún esmalte o al acrílico.', 'obligatorio' => 0, 'activo' => 1]);
            Campos::crear($uid, ['etiqueta' => 'Largo de uñas que buscas', 'tipo' => 'opcion', 'opciones' => "Corto\nMedio\nLargo", 'ayuda' => '', 'obligatorio' => 0, 'activo' => 1]);
            Campos::crearSugerido($uid, 'politica');
            $sid = (int) Servicios::activos($uid)[1]['id'];
            Descuentos::crear($uid, ['nombre' => 'Bienvenida', 'tipo' => 'porcentaje', 'valor' => 10, 'codigo' => '', 'servicio_id' => null, 'solo_primera' => 1, 'desde' => '', 'hasta' => '', 'activo' => 1]);
            Descuentos::crear($uid, ['nombre' => 'Promo del mes', 'tipo' => 'monto', 'valor' => 3000, 'codigo' => '', 'servicio_id' => $sid, 'solo_primera' => 0, 'desde' => '', 'hasta' => $ahora->modify('+30 days')->format('Y-m-d'), 'activo' => 1]);
            Descuentos::crear($uid, ['nombre' => 'Seguidoras de Instagram', 'tipo' => 'porcentaje', 'valor' => 15, 'codigo' => 'AMIGA15', 'servicio_id' => null, 'solo_primera' => 0, 'desde' => '', 'hasta' => '', 'activo' => 1]);
        } elseif ($n === 1) {
            Campos::crear($uid, ['etiqueta' => '¿Tienes orden médica?', 'tipo' => 'opcion', 'opciones' => "Sí\nNo", 'ayuda' => '', 'obligatorio' => 1, 'activo' => 1]);
            Campos::crear($uid, ['etiqueta' => 'Previsión de salud', 'tipo' => 'lista', 'opciones' => "Fonasa\nIsapre\nParticular", 'ayuda' => '', 'obligatorio' => 0, 'activo' => 1]);
        } else {
            Campos::crear($uid, ['etiqueta' => '¿Qué corte quieres?', 'tipo' => 'casillas', 'opciones' => "Degradado\nClásico\nTijera\nSolo barba", 'ayuda' => '', 'obligatorio' => 0, 'activo' => 1]);
            Descuentos::crear($uid, ['nombre' => 'Martes de barba', 'tipo' => 'monto', 'valor' => 2000, 'codigo' => 'MARTES', 'servicio_id' => null, 'solo_primera' => 0, 'desde' => '', 'hasta' => '', 'activo' => 1]);
        }

        $activos = Servicios::activos($uid);
        $clientes = [];
        foreach ($clientasDemo as $k => [$cNombre, $cCorreo]) {
            if (($k + $n) % 3 === 2) {
                continue; // cada profesional tiene un grupo distinto de clientes
            }
            $clientes[] = Clientes::guardar($uid, [
                'nombre' => $cNombre, 'correo' => $cCorreo,
                'telefono' => '+56 9 1111 ' . str_pad((string) ($n * 100 + $k), 4, '0', STR_PAD_LEFT),
            ]);
        }

        // Visitas pasadas: algunas marcadas como asistidas (dan tarjeta y sellos), una sin marcar.
        $pasadas = 0;
        for ($d = 1; $d <= 40 && $pasadas < 9; $d++) {
            $dia = $ahora->modify("-$d days");
            if (!in_array((int) $dia->format('N'), array_unique(array_column($tramos, 0)), true)) {
                continue;
            }
            $servicio = $activos[$d % count($activos)];
            $cliente = $clientes[$pasadas % 3];
            $inicio = new DateTimeImmutable($dia->format('Y-m-d') . ' ' . $tramos[0][1] . ':00');
            $inicio = $inicio->modify('+1 hour');
            $fin = $inicio->modify('+' . $servicio['duracion_min'] . ' minutes');
            $pdo->prepare('INSERT INTO reservas (usuario_id, codigo, servicio_id, cliente_id, comentario, inicio, fin, recordatorio_enviado) VALUES (?, ?, ?, ?, ?, ?, ?, 1)')
                ->execute([$uid, bin2hex(random_bytes(8)), $servicio['id'], $cliente['id'], '', $inicio->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s')]);
            $id = (int) $pdo->lastInsertId();
            if ($pasadas > 0) {
                Reservas::marcarAsistencia($uid, $id, $pasadas === 4 ? 'no_asistio' : 'asistio', $ahora);
            }
            $pasadas++;
        }

        // Reservas próximas.
        $creadas = 0;
        for ($d = 1; $d <= 14 && $creadas < 8; $d++) {
            $fecha = $ahora->modify("+$d days")->format('Y-m-d');
            $servicio = $activos[$d % count($activos)];
            for ($j = 0; $j < 2; $j++) {
                // Se vuelve a calcular después de cada reserva para no cruzar horas.
                $horas = Disponibilidad::horasLibres($servicio, $fecha, $ahora);
                if (!$horas) {
                    break;
                }
                $h = $j === 0 ? $horas[min(1, count($horas) - 1)] : $horas[count($horas) - 1];
                $cliente = $clientes[($d + $j) % count($clientes)];
                Reservas::crear($servicio, $fecha, $h, (int) $cliente['id'], $j === 0 ? '' : 'Reserva de prueba', $ahora);
                $creadas++;
            }
        }
        // Una cancelada para ver cómo se muestra.
        $st = $pdo->prepare("SELECT MAX(id) FROM reservas WHERE usuario_id = ? AND inicio > ?");
        $st->execute([$uid, $ahora->format('Y-m-d H:i:s')]);
        $ultima = $st->fetchColumn();
        if ($ultima) {
            Reservas::cancelar($uid, (int) $ultima);
        }
        if ($n === 0) {
            // Una reserva con respuestas y descuento, para ver cómo se muestran en el panel.
            $st = $pdo->prepare("SELECT MIN(id) FROM reservas WHERE usuario_id = ? AND inicio > ? AND estado = 'confirmada'");
            $st->execute([$uid, $ahora->format('Y-m-d H:i:s')]);
            $primera = (int) $st->fetchColumn();
            $pdo->prepare('UPDATE reservas SET respuestas = ?, precio = ?, descuento = ? WHERE id = ?')->execute([
                json_encode([['etiqueta' => '¿Es tu primera vez con nosotros?', 'valor' => 'No'], ['etiqueta' => 'Largo de uñas que buscas', 'valor' => 'Medio']], JSON_UNESCAPED_UNICODE),
                null, null, $primera,
            ]);
            Solicitudes::crear($uid, 'tarjeta', 'Me gustaría una tarjeta con flores y tonos ciruela, con el logo al centro.');
        }
    }

    // Administrador de la plataforma.
    Usuarios::crear('Administración Demo', 'admin@ejemplo.cl', 'demo1234', 'admin');
}
