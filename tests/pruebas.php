<?php
declare(strict_types=1);

/**
 * Pruebas sin dependencias, sobre una base SQLite en memoria.
 *   php tests/pruebas.php
 */

use App\Ajustes;
use App\Auth;
use App\Calendario;
use App\Csrf;
use App\Database;
use App\Disponibilidad;
use App\ErrorReserva;
use App\Reservas;
use App\Servicios;

require dirname(__DIR__) . '/src/bootstrap.php';

$fallas = 0;
$total = 0;
function prueba(string $nombre, callable $fn): void
{
    global $fallas, $total;
    $total++;
    try {
        $fn();
        echo "  ok  $nombre\n";
    } catch (Throwable $e) {
        $fallas++;
        echo "FALLA $nombre: " . $e->getMessage() . "\n";
    }
}
function igual(mixed $esperado, mixed $real, string $msg = ''): void
{
    if ($esperado !== $real) {
        throw new RuntimeException(($msg ? "$msg: " : '') . 'esperaba ' . var_export($esperado, true) . ', llegó ' . var_export($real, true));
    }
}

function base_nueva(): void
{
    $pdo = Database::crear('sqlite::memory:');
    Database::usar($pdo);
    Database::instalar($pdo);
    Ajustes::limpiarCache();
    Ajustes::guardar(['negocio_nombre' => 'Prueba', 'paso_min' => '30', 'aviso_min_horas' => '2', 'dias_max_adelante' => '30']);
    // Martes 10:00-12:00 y 15:00-16:00
    Disponibilidad::guardarHorario([[2, '10:00', '12:00'], [2, '15:00', '16:00']]);
}

$cliente = ['nombre' => 'Persona Prueba', 'correo' => 'persona@ejemplo.cl', 'telefono' => '', 'comentario' => ''];
// Lunes 15 de diciembre de 2025, 09:00. El martes siguiente es 2025-12-16.
$lunes = new DateTimeImmutable('2025-12-15 09:00:00');
$martes = '2025-12-16';

echo "Disponibilidad\n";

prueba('ofrece horas dentro del horario según la duración', function () use ($lunes, $martes) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 60, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    igual(['10:00', '10:30', '11:00', '15:00'], Disponibilidad::horasLibres($s, $martes, $lunes));
});

prueba('no ofrece días sin horario', function () use ($lunes) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 30, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    igual([], Disponibilidad::horasLibres($s, '2025-12-17', $lunes));
});

prueba('respeta días bloqueados', function () use ($lunes, $martes) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 30, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    Disponibilidad::bloquear($martes, 'Feriado');
    igual([], Disponibilidad::horasLibres($s, $martes, $lunes));
});

prueba('respeta el aviso mínimo', function () use ($martes) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 30, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    $ahora = new DateTimeImmutable("$martes 08:45:00"); // 2 horas después: 10:45
    igual(['11:00', '11:30', '15:00', '15:30'], Disponibilidad::horasLibres($s, $martes, $ahora));
});

prueba('no ofrece fechas pasadas ni más allá del máximo', function () use ($lunes) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 30, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    igual([], Disponibilidad::horasLibres($s, '2025-12-09', $lunes));
    igual([], Disponibilidad::horasLibres($s, '2026-03-03', $lunes));
    igual([], Disponibilidad::horasLibres($s, '2025-13-40', $lunes));
});

echo "Reservas\n";

prueba('una reserva ocupa su tramo y los que se cruzan', function () use ($lunes, $martes, $cliente) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 60, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    $codigo = Reservas::crear($s, $martes, '10:30', $cliente, $lunes);
    igual(16, strlen($codigo));
    igual(['15:00'], Disponibilidad::horasLibres($s, $martes, $lunes));
});

prueba('no deja reservar dos veces la misma hora', function () use ($lunes, $martes, $cliente) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 60, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    Reservas::crear($s, $martes, '10:00', $cliente, $lunes);
    try {
        Reservas::crear($s, $martes, '10:00', $cliente, $lunes);
        throw new RuntimeException('se aceptó una reserva duplicada');
    } catch (ErrorReserva) {
    }
    try {
        Reservas::crear($s, $martes, '10:30', $cliente, $lunes);
        throw new RuntimeException('se aceptó una reserva que se cruza');
    } catch (ErrorReserva) {
    }
});

prueba('no acepta horas fuera de la grilla', function () use ($lunes, $martes, $cliente) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 30, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    foreach (['10:10', '09:00', '23:59', 'x'] as $h) {
        try {
            Reservas::crear($s, $martes, $h, $cliente, $lunes);
            throw new RuntimeException("se aceptó $h");
        } catch (ErrorReserva) {
        }
    }
});

prueba('no reserva servicios ocultos', function () use ($lunes, $martes, $cliente) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 30, 'precio' => 0, 'activo' => 0, 'orden' => 0]));
    try {
        Reservas::crear($s, $martes, '10:00', $cliente, $lunes);
        throw new RuntimeException('se reservó un servicio oculto');
    } catch (ErrorReserva) {
    }
});

prueba('cancelar libera la hora', function () use ($lunes, $martes, $cliente) {
    base_nueva();
    $s = Servicios::buscar(Servicios::crear(['nombre' => 'A', 'descripcion' => '', 'duracion_min' => 120, 'precio' => 0, 'activo' => 1, 'orden' => 0]));
    $codigo = Reservas::crear($s, $martes, '10:00', $cliente, $lunes);
    igual([], Disponibilidad::horasLibres($s, $martes, $lunes));
    $r = Reservas::porCodigo($codigo);
    igual(true, Reservas::cancelar((int) $r['id']));
    igual(false, Reservas::cancelar((int) $r['id']), 'cancelar dos veces');
    igual(['10:00'], Disponibilidad::horasLibres($s, $martes, $lunes));
});

prueba('valida los datos del cliente', function () {
    [, $errores] = Reservas::validarCliente(['nombre' => '', 'correo' => 'no-es-correo']);
    igual(2, count($errores));
    [$datos, $errores] = Reservas::validarCliente(['nombre' => ' Ana ', 'correo' => 'ana@ejemplo.cl', 'telefono' => '+56 9 1234-5678<b>']);
    igual([], $errores);
    igual('Ana', $datos['nombre']);
    igual('+56 9 12345678', $datos['telefono']);
});

prueba('el código de reserva no se puede adivinar ni inyectar', function () {
    base_nueva();
    igual(null, Reservas::porCodigo("' OR 1=1 --"));
    igual(null, Reservas::porCodigo('0000000000000000'));
});

echo "Acceso\n";

prueba('login correcto e incorrecto', function () {
    base_nueva();
    Auth::crearUsuario('Demo', 'Demo@Ejemplo.cl', 'clave-segura');
    igual(false, Auth::intentar('demo@ejemplo.cl', 'otra', '1.1.1.1'));
    igual(true, Auth::intentar('DEMO@ejemplo.cl', 'clave-segura', '1.1.1.1'));
});

prueba('bloquea después de 5 intentos fallidos', function () {
    base_nueva();
    Auth::crearUsuario('Demo', 'demo@ejemplo.cl', 'clave-segura');
    for ($i = 0; $i < Auth::MAX_INTENTOS; $i++) {
        Auth::intentar('demo@ejemplo.cl', 'mala', '2.2.2.2');
    }
    igual(true, Auth::bloqueado('2.2.2.2'));
    igual(false, Auth::intentar('demo@ejemplo.cl', 'clave-segura', '2.2.2.2'), 'entró estando bloqueado');
    igual(true, Auth::intentar('demo@ejemplo.cl', 'clave-segura', '3.3.3.3'), 'otra IP no queda bloqueada');
});

prueba('no acepta contraseñas cortas', function () {
    base_nueva();
    try {
        Auth::crearUsuario('Demo', 'demo@ejemplo.cl', '1234');
        throw new RuntimeException('aceptó una contraseña corta');
    } catch (InvalidArgumentException) {
    }
});

prueba('token CSRF', function () {
    $_SESSION = [];
    $t = Csrf::token();
    igual(true, Csrf::valido($t));
    igual(false, Csrf::valido('otro'));
    igual(false, Csrf::valido(null));
});

echo "Calendario\n";

prueba('genera .ics válido con hora en UTC', function () {
    $ics = Calendario::ics([[
        'codigo' => 'abcdef0123456789', 'servicio_nombre' => 'Uñas, diseño; especial', 'cliente_nombre' => 'Ana',
        'cliente_correo' => 'ana@ejemplo.cl', 'cliente_telefono' => '', 'comentario' => '',
        'inicio' => '2025-12-16 10:00:00', 'fin' => '2025-12-16 11:00:00', 'estado' => 'confirmada',
    ]], 'Prueba');
    // Santiago en diciembre es UTC-3
    igual(true, str_contains($ics, "DTSTART:20251216T130000Z"));
    igual(true, str_contains($ics, 'SUMMARY:Uñas\\, diseño\\; especial - Ana'));
    igual(true, str_starts_with($ics, "BEGIN:VCALENDAR\r\n"));
    foreach (explode("\r\n", $ics) as $linea) {
        if (strlen($linea) > 75) {
            throw new RuntimeException('línea de más de 75 bytes');
        }
    }
});

prueba('enlace para agregar a Google Calendar', function () {
    base_nueva();
    $url = Calendario::enlaceGoogle(['codigo' => 'abcdef0123456789', 'servicio_nombre' => 'A', 'inicio' => '2025-12-16 10:00:00', 'fin' => '2025-12-16 11:00:00']);
    igual(true, str_starts_with($url, 'https://calendar.google.com/calendar/render?action=TEMPLATE'));
    igual(true, str_contains($url, '20251216T130000Z%2F20251216T140000Z'));
});

echo "\n" . ($total - $fallas) . " de $total pruebas pasaron.\n";
exit($fallas ? 1 : 0);
