<?php
declare(strict_types=1);

/**
 * Pruebas sin dependencias, sobre una base SQLite en memoria.
 *   php tests/pruebas.php
 */

use App\Ajustes;
use App\Apariencia;
use App\Auth;
use App\Avisos;
use App\Calendario;
use App\Campos;
use App\Clientes;
use App\CorreoHtml;
use App\Config;
use App\Csrf;
use App\Database;
use App\Descuentos;
use App\Disponibilidad;
use App\ErrorReserva;
use App\Imagenes;
use App\Mailer;
use App\Reservas;
use App\Servicios;
use App\Slug;
use App\Solicitudes;
use App\TarjetaSvg;
use App\Tarjetas;
use App\Usuarios;

require dirname(__DIR__) . '/src/bootstrap.php';
Config::set('MAIL_DRIVER', 'memoria');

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
        echo "FALLA $nombre: " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
    }
}
function igual(mixed $esperado, mixed $real, string $msg = ''): void
{
    if ($esperado !== $real) {
        throw new RuntimeException(($msg ? "$msg: " : '') . 'esperaba ' . var_export($esperado, true) . ', llegó ' . var_export($real, true));
    }
}
function falla(callable $fn, string $clase, string $msg): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $clase) {
            return;
        }
        throw $e;
    }
    throw new RuntimeException($msg);
}

/** Base nueva con una profesional que atiende los martes 10:00-12:00 y 15:00-16:00. Devuelve su id. */
function base_nueva(): int
{
    $pdo = Database::crear('sqlite::memory:');
    Database::usar($pdo);
    Database::instalar($pdo);
    Ajustes::limpiarCache();
    Mailer::$enviados = [];
    $uid = Usuarios::crear('Profesional Prueba', 'pro@ejemplo.cl', 'clave-segura');
    Ajustes::guardar($uid, ['negocio_nombre' => 'Prueba', 'paso_min' => '30', 'aviso_min_horas' => '2', 'dias_max_adelante' => '30', 'sellos_meta' => '3']);
    Disponibilidad::guardarHorario($uid, [[2, '10:00', '12:00'], [2, '15:00', '16:00']]);
    return $uid;
}
function servicio(int $uid, int $min, int $activo = 1): array
{
    return Servicios::buscar($uid, Servicios::crear($uid, ['nombre' => 'A', 'descripcion' => '', 'duracion_min' => $min, 'precio' => 0, 'activo' => $activo, 'orden' => 0]));
}
function cliente(int $uid, string $correo = 'persona@ejemplo.cl'): int
{
    return (int) Clientes::guardar($uid, ['nombre' => 'Persona Prueba', 'correo' => $correo, 'telefono' => ''])['id'];
}

// Lunes 15 de diciembre de 2025, 09:00. El martes siguiente es 2025-12-16.
$lunes = new DateTimeImmutable('2025-12-15 09:00:00');
$martes = '2025-12-16';

echo "Profesionales y direcciones\n";

prueba('la dirección sale del nombre, sin tildes ni espacios', function () {
    igual('camila-nunez-perez', Slug::desde('  Camila Núñez  Pérez '));
    igual('agenda', Slug::desde('¡¡!!'));
    igual(false, Slug::valido('panel'), 'una ruta de la app no se puede usar');
    igual(false, Slug::valido('Con-Mayus'));
});

prueba('si el nombre se repite se le agrega un número', function () {
    base_nueva();
    $a = Usuarios::crear('Ana Ejemplo', 'a@ejemplo.cl', 'clave-segura');
    $b = Usuarios::crear('Ana Ejemplo', 'b@ejemplo.cl', 'clave-segura');
    $c = Usuarios::crear('Ána ejemplo', 'c@ejemplo.cl', 'clave-segura');
    igual('ana-ejemplo', Usuarios::porId($a)['slug']);
    igual('ana-ejemplo-2', Usuarios::porId($b)['slug']);
    igual('ana-ejemplo-3', Usuarios::porId($c)['slug']);
    igual($b, (int) Usuarios::porSlug('ana-ejemplo-2')['id']);
});

prueba('no se puede tomar la dirección de otro', function () {
    $uid = base_nueva();
    $otro = Usuarios::crear('Otra Persona', 'otra@ejemplo.cl', 'clave-segura');
    igual(false, Usuarios::cambiarSlug($otro, 'profesional-prueba'));
    igual(false, Usuarios::cambiarSlug($otro, 'login'));
    igual(true, Usuarios::cambiarSlug($otro, 'otra-nueva'));
    igual(true, Usuarios::cambiarSlug($uid, 'profesional-prueba'), 'conservar la propia');
});

prueba('cada profesional ve solo sus servicios, ajustes y horario', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $otro = Usuarios::crear('Otra Persona', 'otra@ejemplo.cl', 'clave-segura');
    $s = servicio($uid, 30);
    igual(null, Servicios::buscar($otro, (int) $s['id']));
    igual([], Servicios::activos($otro));
    igual('Prueba', Ajustes::get($uid, 'negocio_nombre'));
    igual('Otra Persona', Ajustes::get($otro, 'negocio_nombre'));
    $s2 = servicio($otro, 30);
    igual([], Disponibilidad::horasLibres($s2, $martes, $lunes), 'la otra no tiene horario');
});

echo "Disponibilidad\n";

prueba('ofrece horas dentro del horario según la duración', function () use ($lunes, $martes) {
    $s = servicio(base_nueva(), 60);
    igual(['10:00', '10:30', '11:00', '15:00'], Disponibilidad::horasLibres($s, $martes, $lunes));
});

prueba('no ofrece días sin horario y respeta días bloqueados', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $s = servicio($uid, 30);
    igual([], Disponibilidad::horasLibres($s, '2025-12-17', $lunes));
    Disponibilidad::bloquear($uid, $martes, 'Feriado');
    igual([], Disponibilidad::horasLibres($s, $martes, $lunes));
});

prueba('respeta el aviso mínimo', function () use ($martes) {
    $s = servicio(base_nueva(), 30);
    igual(['11:00', '11:30', '15:00', '15:30'], Disponibilidad::horasLibres($s, $martes, new DateTimeImmutable("$martes 08:45:00")));
});

prueba('no ofrece fechas pasadas, inválidas ni más allá del máximo', function () use ($lunes) {
    $s = servicio(base_nueva(), 30);
    igual([], Disponibilidad::horasLibres($s, '2025-12-09', $lunes));
    igual([], Disponibilidad::horasLibres($s, '2026-03-03', $lunes));
    igual([], Disponibilidad::horasLibres($s, '2025-13-40', $lunes));
});

echo "Reservas\n";

prueba('una reserva ocupa su tramo y los que se cruzan, solo para ese profesional', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $s = servicio($uid, 60);
    $codigo = Reservas::crear($s, $martes, '10:30', cliente($uid), '', $lunes);
    igual(16, strlen($codigo));
    igual(['15:00'], Disponibilidad::horasLibres($s, $martes, $lunes));
    $otro = Usuarios::crear('Otra Persona', 'otra@ejemplo.cl', 'clave-segura');
    Disponibilidad::guardarHorario($otro, [[2, '10:00', '12:00']]);
    igual(['10:00', '10:30', '11:00'], Disponibilidad::horasLibres(servicio($otro, 60), $martes, $lunes), 'la agenda de otro no se afecta');
});

prueba('no deja reservar dos veces la misma hora ni horas fuera de la grilla', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $s = servicio($uid, 60);
    $c = cliente($uid);
    Reservas::crear($s, $martes, '10:00', $c, '', $lunes);
    falla(fn () => Reservas::crear($s, $martes, '10:00', $c, '', $lunes), ErrorReserva::class, 'aceptó una duplicada');
    falla(fn () => Reservas::crear($s, $martes, '10:30', $c, '', $lunes), ErrorReserva::class, 'aceptó una que se cruza');
    foreach (['10:10', '09:00', 'x'] as $h) {
        falla(fn () => Reservas::crear($s, $martes, $h, $c, '', $lunes), ErrorReserva::class, "aceptó $h");
    }
});

prueba('no reserva servicios ocultos', function () use ($lunes, $martes) {
    $uid = base_nueva();
    falla(fn () => Reservas::crear(servicio($uid, 30, 0), $martes, '10:00', cliente($uid), '', $lunes), ErrorReserva::class, 'reservó uno oculto');
});

prueba('cancelar libera la hora, y solo lo puede hacer su profesional', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $s = servicio($uid, 120);
    $r = Reservas::porCodigo(Reservas::crear($s, $martes, '10:00', cliente($uid), '', $lunes));
    $otro = Usuarios::crear('Otra Persona', 'otra@ejemplo.cl', 'clave-segura');
    igual(false, Reservas::cancelar($otro, (int) $r['id']), 'otro profesional canceló');
    igual(true, Reservas::cancelar($uid, (int) $r['id']));
    igual(false, Reservas::cancelar($uid, (int) $r['id']), 'cancelar dos veces');
    igual(['10:00'], Disponibilidad::horasLibres($s, $martes, $lunes));
});

prueba('el cliente puede cambiar su hora y la anterior queda libre', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $s = servicio($uid, 60);
    $r = Reservas::porCodigo(Reservas::crear($s, $martes, '10:00', cliente($uid), '', $lunes));
    igual(true, in_array('10:30', Disponibilidad::horasLibres($s, $martes, $lunes, (int) $r['id']), true), 'su propia hora cuenta como libre');
    Reservas::reprogramar($r, $martes, '15:00', $lunes);
    $r2 = Reservas::porCodigo($r['codigo']);
    igual('2025-12-16 15:00:00', $r2['inicio']);
    igual(1, (int) $r2['reprogramaciones']);
    igual(['10:00', '10:30', '11:00'], Disponibilidad::horasLibres($s, $martes, $lunes));
});

prueba('no se puede cambiar a una hora tomada, ni muy encima, ni más de 3 veces', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $s = servicio($uid, 60);
    $c = cliente($uid);
    $r = Reservas::porCodigo(Reservas::crear($s, $martes, '10:00', $c, '', $lunes));
    Reservas::crear($s, $martes, '15:00', cliente($uid, 'otra@ejemplo.cl'), '', $lunes);
    falla(fn () => Reservas::reprogramar($r, $martes, '15:00', $lunes), ErrorReserva::class, 'pisó otra reserva');
    falla(fn () => Reservas::reprogramar($r, $martes, '10:30', new DateTimeImmutable("$martes 08:30:00")), ErrorReserva::class, 'cambió con menos del aviso mínimo');
    foreach (['10:30', '11:00', '10:00'] as $h) {
        Reservas::reprogramar(Reservas::porCodigo($r['codigo']), $martes, $h, $lunes);
    }
    falla(fn () => Reservas::reprogramar(Reservas::porCodigo($r['codigo']), $martes, '10:30', $lunes), ErrorReserva::class, 'cambió una cuarta vez');
});

prueba('el código de reserva no se puede adivinar ni inyectar', function () {
    base_nueva();
    igual(null, Reservas::porCodigo("' OR 1=1 --"));
    igual(null, Reservas::porCodigo('0000000000000000'));
});

echo "Clientes\n";

prueba('valida los datos del cliente', function () {
    [, $errores] = Clientes::validar(['nombre' => '', 'correo' => 'no-es-correo']);
    igual(2, count($errores));
    [$datos, $errores] = Clientes::validar(['nombre' => ' Ana ', 'correo' => 'Ana@Ejemplo.cl', 'telefono' => '+56 9 1234-5678<b>']);
    igual([], $errores);
    igual('Ana', $datos['nombre']);
    igual('ana@ejemplo.cl', $datos['correo']);
    igual('+56 9 12345678', $datos['telefono']);
});

prueba('el mismo correo es el mismo cliente y queda su historial', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $s = servicio($uid, 30);
    $a = Clientes::guardar($uid, ['nombre' => 'Ana', 'correo' => 'ana@ejemplo.cl', 'telefono' => '1']);
    $b = Clientes::guardar($uid, ['nombre' => 'Ana', 'correo' => 'ana@ejemplo.cl', 'telefono' => '1']);
    igual($a['id'], $b['id']);
    Reservas::crear($s, $martes, '10:00', (int) $a['id'], '', $lunes);
    Reservas::crear($s, $martes, '15:00', (int) $a['id'], '', $lunes);
    igual(2, count(Clientes::historial($uid, (int) $a['id'])));
    igual(1, count(Clientes::listar($uid)));
    igual(1, count(Clientes::listar($uid, 'ANA')));
    igual(0, count(Clientes::listar($uid, '%')), 'el % se busca como texto');
});

prueba('sin su código, nadie cambia los datos de otro cliente ni se los lleva', function () {
    $uid = base_nueva();
    $a = Clientes::guardar($uid, ['nombre' => 'Ana', 'correo' => 'ana@ejemplo.cl', 'telefono' => '111']);
    igual(true, $a['_propio']);
    $intruso = Clientes::guardar($uid, ['nombre' => 'Otro Nombre', 'correo' => 'ana@ejemplo.cl', 'telefono' => '999']);
    igual(false, $intruso['_propio'], 'no se puede recordar en otro dispositivo');
    igual('Ana', Clientes::porId($uid, (int) $a['id'])['nombre']);
    $propio = Clientes::guardar($uid, ['nombre' => 'Ana María', 'correo' => 'ana@ejemplo.cl', 'telefono' => '222'], $a['token']);
    igual(true, $propio['_propio']);
    igual('Ana María', Clientes::porId($uid, (int) $a['id'])['nombre']);
    igual(null, Clientes::porToken($uid, 'no-es-un-token'));
    $otro = Usuarios::crear('Otra Persona', 'otra@ejemplo.cl', 'clave-segura');
    igual(null, Clientes::porToken($otro, $a['token']), 'el código no sirve en otra agenda');
});

prueba('el enlace de la reserva muestra el nombre que se escribió, no el guardado', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $a = Clientes::guardar($uid, ['nombre' => 'Ana Real', 'correo' => 'ana@ejemplo.cl', 'telefono' => '']);
    $r = Reservas::porCodigo(Reservas::crear(servicio($uid, 30), $martes, '10:00', (int) $a['id'], '', $lunes, 'Otro Nombre'));
    igual('Otro Nombre', $r['nombre_reserva']);
    igual('Ana Real', $r['cliente_nombre'], 'en el panel se ve el cliente guardado');
});

echo "Tarjeta de cliente\n";

prueba('la tarjeta se entrega en la primera asistencia y suma sellos', function () use ($lunes, $martes) {
    $uid = base_nueva();
    $s = servicio($uid, 30);
    $c = cliente($uid);
    $r1 = Reservas::porCodigo(Reservas::crear($s, $martes, '10:00', $c, '', $lunes));
    $r2 = Reservas::porCodigo(Reservas::crear($s, $martes, '10:30', $c, '', $lunes));
    falla(fn () => Reservas::marcarAsistencia($uid, (int) $r1['id'], 'asistio', $lunes), ErrorReserva::class, 'marcó antes de la hora');
    $despues = new DateTimeImmutable("$martes 18:00:00");
    igual(null, Tarjetas::deCliente($uid, $c));
    igual('tarjeta_nueva', Reservas::marcarAsistencia($uid, (int) $r1['id'], 'asistio', $despues));
    igual('sin_cambio', Reservas::marcarAsistencia($uid, (int) $r1['id'], 'asistio', $despues));
    igual('sello', Reservas::marcarAsistencia($uid, (int) $r2['id'], 'asistio', $despues));
    $t = Tarjetas::deCliente($uid, $c);
    igual(2, (int) $t['sellos']);
    igual('quitado', Reservas::marcarAsistencia($uid, (int) $r2['id'], 'no_asistio', $despues));
    igual(1, (int) Tarjetas::deCliente($uid, $c)['sellos']);
    igual('Persona Prueba', Tarjetas::porCodigo($t['codigo'])['cliente_nombre']);
});

prueba('el premio se canjea solo con la tarjeta completa', function () {
    $uid = base_nueva(); // meta de 3 sellos
    $c = cliente($uid);
    Tarjetas::sumarSello($uid, $c);
    Tarjetas::sumarSello($uid, $c);
    $t = Tarjetas::deCliente($uid, $c);
    igual(false, Tarjetas::canjear($uid, (int) $t['id']));
    Tarjetas::sumarSello($uid, $c);
    Tarjetas::sumarSello($uid, $c);
    igual(true, Tarjetas::canjear($uid, (int) $t['id']));
    $t = Tarjetas::deCliente($uid, $c);
    igual(1, (int) $t['sellos']);
    igual(1, (int) $t['canjes']);
    $otro = Usuarios::crear('Otra Persona', 'otra@ejemplo.cl', 'clave-segura');
    igual(false, Tarjetas::canjear($otro, (int) $t['id']), 'otro profesional canjeó');
});

echo "Correos (modo prueba)\n";

prueba('confirmación y recordatorio, una sola vez y a su hora', function () use ($lunes, $martes) {
    $uid = base_nueva();
    Ajustes::guardar($uid, ['recordatorio_horas' => '24']);
    $s = servicio($uid, 30);
    $r = Reservas::porCodigo(Reservas::crear($s, $martes, '10:00', cliente($uid), '', $lunes));
    Avisos::confirmacion($r);
    igual(1, count(Mailer::$enviados));
    igual('persona@ejemplo.cl', Mailer::$enviados[0]['para']);
    igual(true, str_contains(Mailer::$enviados[0]['cuerpo'], '/reserva/' . $r['codigo']));
    igual(0, Avisos::enviarRecordatorios(new DateTimeImmutable('2025-12-14 09:00:00')), 'todavía faltan más de 24 horas');
    igual(0, Avisos::enviarRecordatorios($lunes), 'el lunes a las 9 faltan 25 horas');
    $lunes11 = new DateTimeImmutable('2025-12-15 11:00:00');
    igual(1, Avisos::enviarRecordatorios($lunes11));
    igual(0, Avisos::enviarRecordatorios($lunes11), 'no repite');
    igual(true, str_starts_with(Mailer::$enviados[1]['asunto'], 'Recordatorio'));
    Reservas::reprogramar($r, $martes, '15:00', $lunes);
    igual(1, Avisos::enviarRecordatorios(new DateTimeImmutable('2025-12-15 16:00:00')), 'al cambiar la hora se vuelve a recordar');
});

prueba('sin MAIL_DRIVER=memoria nada sale a internet: queda en el registro', function () {
    $src = (string) file_get_contents(dirname(__DIR__) . '/src/Mailer.php');
    igual(false, str_contains($src, 'mail('), 'no usa mail()');
    igual(false, str_contains($src, 'fsockopen'), 'no abre conexiones');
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
    for ($i = 0; $i < Auth::MAX_INTENTOS; $i++) {
        Auth::intentar('pro@ejemplo.cl', 'mala', '2.2.2.2');
    }
    igual(true, Auth::bloqueado('2.2.2.2'));
    igual(false, Auth::intentar('pro@ejemplo.cl', 'clave-segura', '2.2.2.2'), 'entró estando bloqueado');
    igual(true, Auth::intentar('pro@ejemplo.cl', 'clave-segura', '3.3.3.3'), 'otra IP no queda bloqueada');
});

prueba('no acepta contraseñas cortas ni correos repetidos', function () {
    base_nueva();
    falla(fn () => Auth::crearUsuario('Demo', 'demo@ejemplo.cl', '1234'), InvalidArgumentException::class, 'aceptó una contraseña corta');
    falla(fn () => Auth::crearUsuario('Demo', 'PRO@ejemplo.cl', 'clave-segura'), PDOException::class, 'aceptó un correo repetido');
});

prueba('token CSRF', function () {
    $_SESSION = [];
    $t = Csrf::token();
    igual(true, Csrf::valido($t));
    igual(false, Csrf::valido('otro'));
    igual(false, Csrf::valido(null));
});

prueba('el enlace de calendario lleva a su dueño y no acepta cualquier texto', function () {
    $uid = base_nueva();
    $token = Ajustes::get($uid, 'token_calendario');
    igual(40, strlen($token));
    igual($uid, (int) Usuarios::porTokenCalendario($token)['id']);
    igual(null, Usuarios::porTokenCalendario(''));
    igual(null, Usuarios::porTokenCalendario(str_repeat('0', 40)));
});

echo "Calendario\n";

prueba('genera .ics válido con hora en UTC', function () {
    $ics = Calendario::ics([[
        'codigo' => 'abcdef0123456789', 'servicio_nombre' => 'Uñas, diseño; especial', 'cliente_nombre' => 'Ana',
        'cliente_correo' => 'ana@ejemplo.cl', 'cliente_telefono' => '', 'comentario' => '',
        'inicio' => '2025-12-16 10:00:00', 'fin' => '2025-12-16 11:00:00', 'estado' => 'confirmada',
    ]], 'Prueba');
    igual(true, str_contains($ics, "DTSTART:20251216T130000Z"), 'Santiago en diciembre es UTC-3');
    igual(true, str_contains($ics, 'SUMMARY:Uñas\\, diseño\; especial - Ana'));
    igual(true, str_starts_with($ics, "BEGIN:VCALENDAR\r\n"));
    foreach (explode("\r\n", $ics) as $linea) {
        if (strlen($linea) > 75) {
            throw new RuntimeException('línea de más de 75 bytes');
        }
    }
});

prueba('enlace para agregar a Google Calendar', function () {
    $uid = base_nueva();
    $url = Calendario::enlaceGoogle(['usuario_id' => $uid, 'codigo' => 'abcdef0123456789', 'servicio_nombre' => 'A', 'inicio' => '2025-12-16 10:00:00', 'fin' => '2025-12-16 11:00:00']);
    igual(true, str_starts_with($url, 'https://calendar.google.com/calendar/render?action=TEMPLATE'));
    igual(true, str_contains($url, '20251216T130000Z%2F20251216T140000Z'));
});

echo "Personalización\n";

prueba('apariencia: texto legible sobre el color y aviso si no se lee', function () {
    igual('#ffffff', Apariencia::textoSobre('#7a3e65'));
    igual('#1a1a1a', Apariencia::textoSobre('#f0e68c'));
    igual(null, Apariencia::aviso('#7a3e65'));
    igual(true, Apariencia::contraste('#000000', '#ffffff') > 20);
    $css = Apariencia::css(['color_marca' => '#2f5fa7', 'fondo' => 'oscuro', 'fuente' => 'clasica', 'esquinas' => 'rectas']);
    igual(true, str_contains($css, '--acento: #2f5fa7;'));
    igual(true, str_contains($css, '--radio: 4px;'));
    // un color inválido no se cuela en la hoja de estilos
    $css = Apariencia::css(['color_marca' => 'red;}body{display:none']);
    igual(false, str_contains($css, 'display:none'));
});

prueba('campos: valida obligatorios, opciones y tipos', function () {
    $uid = base_nueva();
    Campos::crear($uid, ['etiqueta' => 'Alergias', 'tipo' => 'texto', 'opciones' => '', 'ayuda' => '', 'obligatorio' => 1, 'activo' => 1]);
    Campos::crear($uid, ['etiqueta' => 'Largo', 'tipo' => 'opcion', 'opciones' => "Corto\nLargo", 'ayuda' => '', 'obligatorio' => 0, 'activo' => 1]);
    Campos::crear($uid, ['etiqueta' => 'Edad', 'tipo' => 'numero', 'opciones' => '', 'ayuda' => '', 'obligatorio' => 0, 'activo' => 1]);
    Campos::crear($uid, ['etiqueta' => 'Oculta', 'tipo' => 'texto', 'opciones' => '', 'ayuda' => '', 'obligatorio' => 1, 'activo' => 0]);
    $campos = Campos::activos($uid);
    igual(3, count($campos));
    [$r, , $err] = Campos::validarRespuestas($campos, ['campo_2' => 'Mediano', 'campo_3' => 'diez']);
    igual(3, count($err), 'falta obligatoria, opción inventada y número inválido');
    [$r, , $err] = Campos::validarRespuestas($campos, ['campo_1' => 'Ninguna', 'campo_2' => 'Largo']);
    igual([], $err);
    igual([['etiqueta' => 'Alergias', 'valor' => 'Ninguna'], ['etiqueta' => 'Largo', 'valor' => 'Largo']], $r);
    [, $err] = Campos::validarDefinicion(['etiqueta' => 'X', 'tipo' => 'lista', 'opciones' => 'una']);
    igual(1, count($err), 'una lista necesita dos opciones');
    Campos::mover($uid, 3, -1);
    igual(['Alergias', 'Edad', 'Largo', 'Oculta'], array_column(Campos::todos($uid), 'etiqueta'));
});

prueba('campos por defecto: teléfono obligatorio o no pedido', function () {
    [, $err] = Campos::validarPredeterminados(['campo_telefono' => 'obligatorio', 'etiqueta_telefono' => 'Celular', 'campo_comentario' => 'opcional'], ['telefono' => '', 'comentario' => '']);
    igual(['Completa “Celular”.'], $err);
    [$d, $err] = Campos::validarPredeterminados(['campo_telefono' => 'oculto', 'campo_comentario' => 'oculto'], ['telefono' => '+569', 'comentario' => 'hola']);
    igual([], $err);
    igual('', $d['telefono']);
    igual('', $d['comentario']);
});

prueba('descuentos: usa el más conveniente, respeta código y primera visita', function () {
    $uid = base_nueva();
    $s = Servicios::buscar($uid, Servicios::crear($uid, ['nombre' => 'Corte', 'descripcion' => '', 'duracion_min' => 30, 'precio' => 20000, 'activo' => 1, 'orden' => 0]));
    $base = ['codigo' => '', 'servicio_id' => null, 'solo_primera' => 0, 'desde' => '', 'hasta' => '', 'activo' => 1];
    Descuentos::crear($uid, ['nombre' => 'Bienvenida', 'tipo' => 'porcentaje', 'valor' => 10, 'solo_primera' => 1] + $base);
    Descuentos::crear($uid, ['nombre' => 'Código', 'tipo' => 'porcentaje', 'valor' => 25, 'codigo' => 'AMIGA25'] + $base);
    Descuentos::crear($uid, ['nombre' => 'Vencido', 'tipo' => 'monto', 'valor' => 15000, 'hasta' => '2020-01-01'] + $base);
    $inv = null;
    [$d, $precio] = Descuentos::elegir($uid, $s, '2026-12-15', '', true, $inv);
    igual(['Bienvenida', 18000], [$d['nombre'], $precio]);
    igual(null, Descuentos::elegir($uid, $s, '2026-12-15', '', false, $inv), 'sin primera visita ni código no hay descuento');
    [$d, $precio] = Descuentos::elegir($uid, $s, '2026-12-15', ' amiga-25 ', true, $inv);
    igual(['Código', 15000, false], [$d['nombre'], $precio, $inv]);
    Descuentos::elegir($uid, $s, '2026-12-15', 'NOEXISTE', true, $inv);
    igual(true, $inv);
    [, $err] = Descuentos::validar($uid, ['nombre' => 'X', 'tipo' => 'porcentaje', 'valor' => '150']);
    igual(1, count($err));
});

prueba('la reserva guarda respuestas, precio con descuento y lo manda en el correo', function () {
    $uid = base_nueva();
    $s = Servicios::buscar($uid, Servicios::crear($uid, ['nombre' => 'Corte', 'descripcion' => '', 'duracion_min' => 30, 'precio' => 20000, 'activo' => 1, 'orden' => 0]));
    $ahora = new DateTimeImmutable('2026-12-14 08:00:00');
    $c = Clientes::guardar($uid, ['nombre' => 'Ana', 'correo' => 'ana@ejemplo.cl', 'telefono' => '']);
    $codigo = Reservas::crear($s, '2026-12-15', '10:00', (int) $c['id'], '', $ahora, 'Ana', [
        'respuestas' => [['etiqueta' => 'Alergias', 'valor' => 'Ninguna']], 'precio' => 18000, 'descuento' => 'Bienvenida (-10%)',
    ]);
    $r = Reservas::porCodigo($codigo);
    igual(18000, (int) $r['precio_final']);
    igual([['etiqueta' => 'Alergias', 'valor' => 'Ninguna']], Campos::leer($r['respuestas']));
    Avisos::confirmacion($r);
    $cuerpo = end(Mailer::$enviados)['cuerpo'];
    igual(true, str_contains($cuerpo, '$18.000'));
    igual(true, str_contains($cuerpo, 'Alergias: Ninguna'));
});

prueba('con la tarjeta apagada no se entregan sellos', function () {
    $uid = base_nueva();
    Ajustes::guardar($uid, ['tarjeta_activa' => '0']);
    $s = servicio($uid, 60);
    $c = Clientes::guardar($uid, ['nombre' => 'Ana', 'correo' => 'ana@ejemplo.cl', 'telefono' => '']);
    $codigo = Reservas::crear($s, '2026-12-15', '10:00', (int) $c['id'], '', new DateTimeImmutable('2026-12-14 08:00:00'), 'Ana');
    $r = Reservas::porCodigo($codigo);
    igual('asistio', Reservas::marcarAsistencia($uid, (int) $r['id'], 'asistio', new DateTimeImmutable('2026-12-15 12:00:00')));
    igual(null, Tarjetas::deCliente($uid, (int) $c['id']));
});

prueba('las imágenes se vuelven a dibujar como WebP y se rechaza lo que no es imagen', function () {
    $uid = base_nueva();
    $dir = sys_get_temp_dir() . '/agenda-prueba-' . bin2hex(random_bytes(4));
    Config::set('SUBIDAS_DIR', $dir);
    $png = tempnam(sys_get_temp_dir(), 'img');
    $img = imagecreatetruecolor(900, 700);
    imagepng($img, $png);
    $nombre = Imagenes::guardarDesde($uid, 'foto', $png);
    igual(true, Imagenes::nombreValido('foto', $nombre));
    [$ancho, $alto, $tipo] = getimagesize($dir . '/' . $uid . '/' . $nombre);
    igual([400, 400, IMAGETYPE_WEBP], [$ancho, $alto, $tipo]);
    file_put_contents($png, '<?php echo "hola";');
    falla(fn () => Imagenes::guardarDesde($uid, 'logo', $png), InvalidArgumentException::class, 'aceptó un archivo que no es imagen');
    igual(false, Imagenes::nombreValido('foto', '../../.env'));
    Imagenes::borrar($uid, 'foto', $nombre);
    @unlink($png);
    @rmdir($dir . '/' . $uid);
    @rmdir($dir);
});

prueba('solicitud de personalización llega al administrador', function () {
    $uid = base_nueva();
    Config::set('ADMIN_CORREO', 'admin@ejemplo.cl');
    falla(fn () => Solicitudes::crear($uid, 'tarjeta', '   '), InvalidArgumentException::class, 'aceptó un mensaje vacío');
    Solicitudes::crear($uid, 'tarjeta', 'Con flores');
    igual(1, Solicitudes::pendientes());
    igual('admin@ejemplo.cl', end(Mailer::$enviados)['para']);
    Solicitudes::marcar((int) Solicitudes::todas()[0]['id'], 'atendida');
    igual(0, Solicitudes::pendientes());
});


prueba('tarjeta: premios en el camino, validación y dibujo seguro', function () {
    igual([3 => '10% dto', 6 => '15% dto', 10 => 'Premio'], TarjetaSvg::premios("3 = 10% dto\nnada\n6=15% dto\n12 = fuera de la meta", 10));
    [$v, $err] = TarjetaSvg::desdeFormulario(['sellos_meta' => '1', 'premio' => '', 'tarjeta_icono' => 'calavera', 'tarjeta_fondo' => 'rojo']);
    igual(true, count($err) >= 2, 'debía rechazar meta 1 y premio vacío');
    igual('estrella', $v['tarjeta_icono'], 'un icono desconocido vuelve al predeterminado');
    [$v, $err] = TarjetaSvg::desdeFormulario(['sellos_meta' => '8', 'premio' => 'Uno gratis', 'tarjeta_icono' => 'corazon', 'tarjeta_premios' => "4 = 10% dto",
        'tarjeta_diseno' => 'lateral', 'tarjeta_forma' => 'cuadrado', 'tarjeta_fondo' => '#112233']);
    igual([], $err);
    $a = $v + ['negocio_nombre' => 'Estudio <b>&', 'profesion' => '', 'instagram' => ''];
    $svg = TarjetaSvg::render($a, ['nombre' => '<script>x</script>', 'sellos' => 5, 'canjes' => 0]);
    igual(true, str_starts_with($svg, '<svg class="tarjeta-svg"'));
    igual(false, str_contains($svg, '<script>'), 'el nombre del cliente debe ir escapado');
    igual(false, str_contains($svg, '<b>'), 'el nombre del negocio debe ir escapado');
    igual(['n' => 8, 'texto' => 'Uno gratis'], (fn ($p) => ['n' => $p[0], 'texto' => $p[1]])(TarjetaSvg::siguientePremio($v, 5)));
});

prueba('correo HTML: misma plantilla, color de marca y texto legible', function () {
    $m = ['asunto' => 'Reserva confirmada', 'estado' => 'Reserva confirmada', 'titulo' => 'Tu hora está reservada', 'saludo' => 'Hola Ana,',
        'intro' => 'tu hora quedó reservada.', 'filas' => [['Servicio', 'Corte <b>']], 'boton' => ['Ver mi reserva', 'http://localhost/reserva/abc"x']];
    $claro = CorreoHtml::render(['negocio' => 'Peluquería & Co', 'color' => '#f5d76e'], $m);
    $oscuro = CorreoHtml::render(['negocio' => 'Peluquería & Co', 'color' => '#1f2a44'], $m);
    igual(true, str_contains($claro, 'background:#f5d76e'), 'usa el color de marca');
    igual(true, str_contains($claro, 'color:#1a1a1a;text-decoration:none'), 'sobre un color claro el botón lleva texto oscuro');
    igual(true, str_contains($oscuro, 'color:#ffffff;text-decoration:none'), 'sobre un color oscuro el botón lleva texto blanco');
    igual(false, str_contains($claro, 'Corte <b>'), 'los datos van escapados');
    igual(false, str_contains($claro, 'abc"x'), 'el enlace va escapado');
    igual(true, str_contains($claro, 'Peluquería &amp; Co'));
    igual(true, str_contains(CorreoHtml::texto($m), 'Servicio: Corte <b>'), 'la versión de texto lleva lo mismo');
});

prueba('los avisos llevan versión HTML con el color de cada profesional', function () {
    $uid = base_nueva();
    Ajustes::guardar($uid, ['color_marca' => '#2f7a7a']);
    $s = servicio($uid, 60);
    $c = Clientes::guardar($uid, ['nombre' => 'Ana', 'correo' => 'ana@ejemplo.cl', 'telefono' => '']);
    $codigo = Reservas::crear($s, '2026-12-15', '10:00', (int) $c['id'], '', new DateTimeImmutable('2026-12-14 08:00:00'), 'Ana Pérez');
    $r = Reservas::porCodigo($codigo);
    Avisos::cancelacion($r);
    $correo = end(Mailer::$enviados);
    igual(true, str_contains($correo['html'], '#2f7a7a'));
    igual(true, str_contains($correo['html'], 'Hola Ana,'));
    igual(false, str_contains($correo['html'], '/reserva/' . $codigo), 'una cancelación no lleva botón');
});

echo "\n" . ($total - $fallas) . " de $total pruebas pasaron.\n";
exit($fallas ? 1 : 0);
