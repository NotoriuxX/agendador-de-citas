<?php
declare(strict_types=1);

use App\Ajustes;
use App\Auth;
use App\Calendario;
use App\Csrf;
use App\Disponibilidad;
use App\ErrorReserva;
use App\Reservas;
use App\Servicios;
use App\Vista;

// Con "php -S", dejar que el servidor entregue los archivos estáticos (css, imágenes).
if (PHP_SAPI === 'cli-server') {
    $archivo = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($archivo !== __DIR__ . '/' && is_file($archivo)) {
        return false;
    }
}

require dirname(__DIR__) . '/src/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'");

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$ruta = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';
$ahora = new DateTimeImmutable('now');

// El enlace .ics no usa sesión: se protege con su propio token.
if ($ruta === '/calendario.ics') {
    $token = Ajustes::get('token_calendario');
    if ($token === '' || !hash_equals($token, (string) ($_GET['token'] ?? ''))) {
        http_response_code(404);
        exit('No encontrado');
    }
    header('Content-Type: text/calendar; charset=utf-8');
    echo Calendario::ics(Reservas::desde($ahora->modify('-60 days')->format('Y-m-d 00:00:00'), true, 1000), Ajustes::get('negocio_nombre'));
    exit;
}

Auth::iniciarSesion();

if ($metodo === 'POST' && !Csrf::valido($_POST['_csrf'] ?? null)) {
    Vista::mostrar('error', ['titulo' => 'La página expiró', 'mensaje' => 'Vuelve atrás, recarga la página e inténtalo de nuevo.'], 419);
    exit;
}

$usuario = Auth::usuario();
$exigirLogin = function () use ($usuario): void {
    if (!$usuario) {
        Vista::redirigir('/login');
    }
};
$noEncontrado = function (): never {
    Vista::mostrar('error', ['titulo' => 'No encontrado', 'mensaje' => 'La página que buscas no existe.'], 404);
    exit;
};

// ---------- Páginas públicas ----------

if ($ruta === '/' && $metodo === 'GET') {
    Vista::mostrar('publico/inicio', ['servicios' => Servicios::activos()]);
    exit;
}

if ($ruta === '/reservar' && $metodo === 'GET') {
    $servicio = Servicios::buscar((int) ($_GET['servicio'] ?? 0));
    if (!$servicio || !$servicio['activo']) {
        Vista::redirigir('/');
    }
    $dias = Disponibilidad::proximosDias($servicio, $ahora);
    $fecha = (string) ($_GET['fecha'] ?? '');
    if (!isset($dias[$fecha])) {
        $fecha = (string) (array_search(true, $dias, true) ?: '');
    }
    Vista::mostrar('publico/reservar', [
        'servicio' => $servicio,
        'dias' => $dias,
        'fecha' => $fecha,
        'horas' => $fecha ? Disponibilidad::horasLibres($servicio, $fecha, $ahora) : [],
    ]);
    exit;
}

if ($ruta === '/reservar/datos' && $metodo === 'GET') {
    $servicio = Servicios::buscar((int) ($_GET['servicio'] ?? 0));
    $fecha = (string) ($_GET['fecha'] ?? '');
    $horaElegida = (string) ($_GET['hora'] ?? '');
    if (!$servicio || !in_array($horaElegida, Disponibilidad::horasLibres($servicio, $fecha, $ahora), true)) {
        Vista::aviso('Esa hora ya no está disponible. Elige otra.', 'error');
        Vista::redirigir(url('/reservar', ['servicio' => $servicio['id'] ?? 0, 'fecha' => $fecha]));
    }
    Vista::mostrar('publico/datos', ['servicio' => $servicio, 'fecha' => $fecha, 'hora' => $horaElegida, 'cliente' => [], 'errores' => []]);
    exit;
}

if ($ruta === '/reservar' && $metodo === 'POST') {
    $servicio = Servicios::buscar((int) ($_POST['servicio'] ?? 0)) ?? $noEncontrado();
    $fecha = (string) ($_POST['fecha'] ?? '');
    $horaElegida = (string) ($_POST['hora'] ?? '');
    [$cliente, $errores] = Reservas::validarCliente($_POST);
    if ($errores) {
        Vista::mostrar('publico/datos', compact('servicio', 'fecha', 'cliente', 'errores') + ['hora' => $horaElegida], 422);
        exit;
    }
    try {
        $codigo = Reservas::crear($servicio, $fecha, $horaElegida, $cliente, $ahora);
    } catch (ErrorReserva $e) {
        Vista::aviso($e->getMessage(), 'error');
        Vista::redirigir(url('/reservar', ['servicio' => $servicio['id'], 'fecha' => $fecha]));
    }
    Vista::redirigir('/reserva/' . $codigo);
}

if (preg_match('#^/reserva/([a-f0-9]{16})$#', $ruta, $m)) {
    $reserva = Reservas::porCodigo($m[1]) ?? $noEncontrado();
    if ($metodo === 'POST') {
        // El cliente cancela con su enlace privado, hasta el mismo aviso mínimo que se pide para reservar.
        $limite = $ahora->modify('+' . Ajustes::int('aviso_min_horas') . ' hours')->format('Y-m-d H:i:s');
        if ($reserva['inicio'] <= $limite) {
            Vista::aviso('Ya no se puede cancelar en línea. Escríbenos para avisar.', 'error');
        } elseif (Reservas::cancelar((int) $reserva['id'])) {
            Vista::aviso('Tu reserva quedó cancelada.');
        }
        Vista::redirigir('/reserva/' . $reserva['codigo']);
    }
    Vista::mostrar('publico/reserva', ['reserva' => $reserva, 'ahora' => $ahora]);
    exit;
}

if (preg_match('#^/reserva/([a-f0-9]{16})\.ics$#', $ruta, $m)) {
    $reserva = Reservas::porCodigo($m[1]) ?? $noEncontrado();
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="reserva.ics"');
    unset($reserva['cliente_correo'], $reserva['cliente_telefono'], $reserva['cliente_nombre']);
    echo Calendario::ics([$reserva], Ajustes::get('negocio_nombre'));
    exit;
}

// ---------- Ingreso al panel ----------

if ($ruta === '/login') {
    if ($usuario) {
        Vista::redirigir('/panel');
    }
    $error = null;
    if ($metodo === 'POST') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
        if (Auth::intentar((string) ($_POST['correo'] ?? ''), (string) ($_POST['clave'] ?? ''), $ip)) {
            Vista::redirigir('/panel');
        }
        $error = Auth::bloqueado($ip)
            ? 'Demasiados intentos. Espera 15 minutos.'
            : 'Correo o contraseña incorrectos.';
    }
    Vista::mostrar('login', ['error' => $error], $error ? 401 : 200);
    exit;
}

if ($ruta === '/salir' && $metodo === 'POST') {
    Auth::salir();
    Vista::redirigir('/');
}

// ---------- Panel (requiere sesión) ----------

if (str_starts_with($ruta, '/panel')) {
    $exigirLogin();
    $base = ['usuario' => $usuario];

    if ($ruta === '/panel') {
        Vista::mostrar('admin/reservas', $base + [
            'reservas' => Reservas::desde($ahora->format('Y-m-d 00:00:00'), !empty($_GET['canceladas'])),
            'verCanceladas' => !empty($_GET['canceladas']),
        ]);
        exit;
    }

    if (preg_match('#^/panel/reservas/(\d+)/cancelar$#', $ruta, $m) && $metodo === 'POST') {
        Vista::aviso(Reservas::cancelar((int) $m[1]) ? 'Reserva cancelada.' : 'Esa reserva ya estaba cancelada.');
        Vista::redirigir('/panel');
    }

    if ($ruta === '/panel/servicios') {
        $errores = [];
        $editar = isset($_GET['editar']) ? Servicios::buscar((int) $_GET['editar']) : null;
        if ($metodo === 'POST') {
            [$datos, $errores] = Servicios::validar($_POST);
            if (!$errores) {
                $id = (int) ($_POST['id'] ?? 0);
                $id ? Servicios::actualizar($id, $datos) : Servicios::crear($datos);
                Vista::aviso('Servicio guardado.');
                Vista::redirigir('/panel/servicios');
            }
            $editar = $datos + ['id' => (int) ($_POST['id'] ?? 0)];
        }
        Vista::mostrar('admin/servicios', $base + ['servicios' => Servicios::todos(), 'editar' => $editar, 'errores' => $errores]);
        exit;
    }

    if ($ruta === '/panel/horario') {
        $errores = [];
        if ($metodo === 'POST') {
            $accion = (string) ($_POST['accion'] ?? '');
            if ($accion === 'horario') {
                $tramos = [];
                foreach (($_POST['tramos'] ?? []) as $dia => $lista) {
                    foreach ((array) $lista as $t) {
                        $ini = (string) ($t['inicio'] ?? '');
                        $fin = (string) ($t['fin'] ?? '');
                        if ($ini === '' && $fin === '') {
                            continue;
                        }
                        if (!Disponibilidad::horaValida($ini) || !Disponibilidad::horaValida($fin) || $ini >= $fin || (int) $dia < 1 || (int) $dia > 7) {
                            $errores[] = 'Revisa el ' . mb_strtolower(Disponibilidad::DIAS[(int) $dia] ?? 'día') . ': la hora de inicio debe ser antes que la de término.';
                            continue;
                        }
                        $tramos[] = [(int) $dia, $ini, $fin];
                    }
                }
                $paso = (int) ($_POST['paso_min'] ?? 30);
                $aviso = (int) ($_POST['aviso_min_horas'] ?? 2);
                $maxDias = (int) ($_POST['dias_max_adelante'] ?? 30);
                if ($paso < 5 || $paso > 240 || $aviso < 0 || $aviso > 168 || $maxDias < 1 || $maxDias > 365) {
                    $errores[] = 'Revisa las reglas: intervalo de 5 a 240 minutos, aviso de 0 a 168 horas y de 1 a 365 días.';
                }
                if (!$errores) {
                    Disponibilidad::guardarHorario($tramos);
                    Ajustes::guardar(['paso_min' => $paso, 'aviso_min_horas' => $aviso, 'dias_max_adelante' => $maxDias]);
                    Vista::aviso('Horario guardado.');
                    Vista::redirigir('/panel/horario');
                }
            } elseif ($accion === 'bloquear') {
                $fecha = (string) ($_POST['fecha'] ?? '');
                if (Disponibilidad::fechaValida($fecha)) {
                    Disponibilidad::bloquear($fecha, (string) ($_POST['motivo'] ?? ''));
                    Vista::aviso('Día bloqueado. Las reservas que ya existían ese día siguen vigentes.');
                    Vista::redirigir('/panel/horario');
                }
                $errores[] = 'Elige una fecha válida.';
            } elseif ($accion === 'desbloquear') {
                Disponibilidad::desbloquear((string) ($_POST['fecha'] ?? ''));
                Vista::aviso('Día desbloqueado.');
                Vista::redirigir('/panel/horario');
            }
        }
        Vista::mostrar('admin/horario', $base + [
            'horario' => Disponibilidad::horario(),
            'bloqueados' => Disponibilidad::bloqueados(),
            'errores' => $errores,
        ]);
        exit;
    }

    if ($ruta === '/panel/perfil') {
        $errores = [];
        if ($metodo === 'POST') {
            $accion = (string) ($_POST['accion'] ?? 'perfil');
            if ($accion === 'perfil') {
                $campos = ['negocio_nombre', 'profesional_nombre', 'profesion', 'descripcion', 'zona', 'telefono', 'instagram'];
                $valores = [];
                foreach ($campos as $c) {
                    $valores[$c] = mb_substr(trim((string) ($_POST[$c] ?? '')), 0, $c === 'descripcion' ? 1000 : 150);
                }
                $valores['instagram'] = ltrim($valores['instagram'], '@');
                if ($valores['negocio_nombre'] === '') {
                    $errores[] = 'El nombre del negocio es obligatorio.';
                } else {
                    Ajustes::guardar($valores);
                    Vista::aviso('Perfil guardado.');
                    Vista::redirigir('/panel/perfil');
                }
            } elseif ($accion === 'token') {
                Ajustes::guardar(['token_calendario' => bin2hex(random_bytes(20))]);
                Vista::aviso('Enlace de calendario nuevo creado. El anterior dejó de funcionar.');
                Vista::redirigir('/panel/perfil');
            } elseif ($accion === 'clave') {
                if (Auth::cambiarClave((int) $usuario['id'], (string) ($_POST['actual'] ?? ''), (string) ($_POST['nueva'] ?? ''))) {
                    Vista::aviso('Contraseña cambiada.');
                    Vista::redirigir('/panel/perfil');
                }
                $errores[] = 'La contraseña actual no coincide o la nueva tiene menos de 8 caracteres.';
            }
        }
        Vista::mostrar('admin/perfil', $base + ['ajustes' => Ajustes::todos(), 'errores' => $errores]);
        exit;
    }
}

$noEncontrado();
