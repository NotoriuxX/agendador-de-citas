<?php
declare(strict_types=1);

use App\Ajustes;
use App\Auth;
use App\Database;
use App\Disponibilidad;
use App\Reservas;
use App\Servicios;

/**
 * Datos inventados para probar. Ningún nombre, correo ni teléfono es real.
 * Usuario del panel: demo@ejemplo.cl / demo1234
 */
function cargar_demo(DateTimeImmutable $ahora): void
{
    Auth::crearUsuario('Usuaria Demo', 'demo@ejemplo.cl', 'demo1234');

    Ajustes::guardar([
        'negocio_nombre' => 'Estudio Demo',
        'profesional_nombre' => 'Camila Ejemplo',
        'profesion' => 'Manicurista',
        'descripcion' => "Atención en estudio propio, con hora agendada.\nTrabajos prolijos y materiales de calidad.",
        'zona' => 'Santiago Centro',
        'telefono' => '+56 9 0000 0000',
        'instagram' => 'estudio.demo',
        'paso_min' => '30',
        'aviso_min_horas' => '2',
        'dias_max_adelante' => '30',
        'token_calendario' => bin2hex(random_bytes(20)),
    ]);

    $servicios = [
        ['Manicure tradicional', 'Limado, cutícula y esmalte.', 45, 12000],
        ['Esmaltado permanente', 'Dura hasta tres semanas.', 60, 18000],
        ['Uñas acrílicas', 'Set completo con diseño simple.', 120, 30000],
        ['Diseño con relieve', 'Cromados, ojo de gato o relieve.', 90, 25000],
        ['Retiro de esmaltado', 'Retiro cuidadoso sin dañar la uña.', 30, 6000],
    ];
    foreach ($servicios as $i => [$nombre, $desc, $min, $precio]) {
        Servicios::crear(['nombre' => $nombre, 'descripcion' => $desc, 'duracion_min' => $min, 'precio' => $precio, 'activo' => 1, 'orden' => $i]);
    }

    // Martes a viernes 10-14 y 15-19, sábado 10-15.
    $tramos = [];
    foreach ([2, 3, 4, 5] as $dia) {
        $tramos[] = [$dia, '10:00', '14:00'];
        $tramos[] = [$dia, '15:00', '19:00'];
    }
    $tramos[] = [6, '10:00', '15:00'];
    Disponibilidad::guardarHorario($tramos);

    // Un feriado inventado dentro de las próximas semanas.
    Disponibilidad::bloquear($ahora->modify('+10 days')->format('Y-m-d'), 'Día libre (demo)');

    // Reservas de clientas inventadas en los próximos días.
    $clientes = [
        ['Bruno Prueba', 'bruno@ejemplo.cl'], ['Carla Ejemplo', 'carla@ejemplo.cl'],
        ['Diego Ficticio', 'diego@ejemplo.cl'], ['Elena Muestra', 'elena@ejemplo.cl'],
        ['Fernanda Demo', 'fernanda@ejemplo.cl'], ['Gabriela Test', 'gabriela@ejemplo.cl'],
        ['Hugo Simulado', 'hugo@ejemplo.cl'], ['Irene Inventada', 'irene@ejemplo.cl'],
    ];
    $todos = Servicios::activos();
    $creadas = 0;
    for ($d = 1; $d <= 14 && $creadas < 12; $d++) {
        $fecha = $ahora->modify("+$d days")->format('Y-m-d');
        $servicio = $todos[$d % count($todos)];
        for ($j = 0; $j < 2; $j++) {
            // Se vuelve a calcular después de cada reserva para no cruzar horas.
            $horas = Disponibilidad::horasLibres($servicio, $fecha, $ahora);
            if (!$horas) {
                break;
            }
            $h = $j === 0 ? $horas[min(1, count($horas) - 1)] : $horas[count($horas) - 1];
            [$nombre, $correo] = $clientes[($d + $j) % count($clientes)];
            Reservas::crear($servicio, $fecha, $h, [
                'nombre' => $nombre, 'correo' => $correo, 'telefono' => '+56 9 1111 ' . str_pad((string) ($d * 10 + $j), 4, '0', STR_PAD_LEFT),
                'comentario' => $j === 0 ? '' : 'Reserva de prueba',
            ], $ahora);
            $creadas++;
        }
    }
    // Una cancelada para ver cómo se muestra.
    $ultima = Database::conexion()->query('SELECT MAX(id) FROM reservas')->fetchColumn();
    if ($ultima) {
        Reservas::cancelar((int) $ultima);
    }
}
