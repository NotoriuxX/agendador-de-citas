<?php
declare(strict_types=1);

use App\Ajustes;
use App\Apariencia;
use App\Auth;
use App\Avisos;
use App\Calendario;
use App\Campos;
use App\Clientes;
use App\Config;
use App\Csrf;
use App\Descuentos;
use App\Disponibilidad;
use App\ErrorReserva;
use App\Imagenes;
use App\Reservas;
use App\Servicios;
use App\Slug;
use App\Solicitudes;
use App\TarjetaSvg;
use App\Tarjetas;
use App\Usuarios;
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

// El enlace .ics de cada profesional no usa sesión: se protege con su propio token.
if ($ruta === '/calendario.ics') {
    $pro = Usuarios::porTokenCalendario((string) ($_GET['token'] ?? ''));
    if (!$pro) {
        http_response_code(404);
        exit('No encontrado');
    }
    $uid = (int) $pro['id'];
    header('Content-Type: text/calendar; charset=utf-8');
    echo Calendario::ics(Reservas::desde($uid, $ahora->modify('-60 days')->format('Y-m-d 00:00:00'), true, 1000), Ajustes::get($uid, 'negocio_nombre'));
    exit;
}

// Hoja de estilos con los colores de cada profesional (la política de seguridad no permite estilos dentro del HTML).
if (preg_match('#^/tema/([a-z0-9]+(?:-[a-z0-9]+)*)\.css$#', $ruta, $m)) {
    $pro = Usuarios::porSlug($m[1]);
    if (!$pro) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: text/css; charset=utf-8');
    header('Cache-Control: public, max-age=86400');
    echo Apariencia::css(Ajustes::todos((int) $pro['id']));
    exit;
}

// Foto, logo y portada de cada profesional.
if (preg_match('#^/imagen/(\d+)/([a-z]+-[a-f0-9]{16}\.webp)$#', $ruta, $m)) {
    if (!Imagenes::enviar((int) $m[1], $m[2])) {
        http_response_code(404);
    }
    exit;
}

Auth::iniciarSesion();

if ($metodo === 'POST' && !Csrf::valido($_POST['_csrf'] ?? null)) {
    Vista::mostrar('error', ['titulo' => 'La página expiró', 'mensaje' => 'Vuelve atrás, recarga la página e inténtalo de nuevo.'], 419);
    exit;
}

$usuario = Auth::usuario();
$noEncontrado = function (): never {
    Vista::mostrar('error', ['titulo' => 'No encontrado', 'mensaje' => 'La página que buscas no existe.'], 404);
    exit;
};

// Los datos del cliente se recuerdan en este dispositivo con una cookie que solo guarda un código aleatorio.
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with((string) Config::get('APP_URL', ''), 'https://');
$cookieCliente = fn (int $uid): string => 'agenda_cliente_' . $uid;
$recordarCliente = function (int $uid, string $token) use ($cookieCliente, $https): void {
    setcookie($cookieCliente($uid), $token, [
        'expires' => time() + 60 * 60 * 24 * 365, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax',
    ]);
};
$clienteRecordado = fn (int $uid): ?array => Clientes::porToken($uid, (string) ($_COOKIE[$cookieCliente($uid)] ?? ''));

// ---------- Página de inicio de la app ----------

if ($ruta === '/' && $metodo === 'GET') {
    Vista::mostrar('publico/landing', [
        'titulo' => 'Agenda en línea para profesionales',
        'sinContenedor' => true,
        'ejemplo' => Usuarios::porSlug((string) Config::get('EJEMPLO_SLUG', '')),
    ]);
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
        $error = Auth::bloqueado($ip) ? 'Demasiados intentos. Espera 15 minutos.' : 'Correo o contraseña incorrectos.';
    }
    Vista::mostrar('login', ['error' => $error, 'titulo' => 'Ingreso profesionales'], $error ? 401 : 200);
    exit;
}

if ($ruta === '/salir' && $metodo === 'POST') {
    Auth::salir();
    Vista::redirigir('/');
}

// ---------- Panel de cada profesional (requiere sesión) ----------

if ($ruta === '/panel' || str_starts_with($ruta, '/panel/')) {
    if (!$usuario) {
        Vista::redirigir('/login');
    }
    $uid = (int) $usuario['id'];
    $base = ['usuario' => $usuario, 'negocio' => Ajustes::todos($uid)];

    if ($ruta === '/panel') {
        $verCanceladas = !empty($_GET['canceladas']);
        Vista::mostrar('admin/reservas', $base + [
            'titulo' => 'Reservas',
            'reservas' => Reservas::desde($uid, $ahora->format('Y-m-d 00:00:00'), $verCanceladas),
            'porMarcar' => Reservas::porMarcar($uid, $ahora),
            'resumen' => Reservas::resumen($uid, $ahora),
            'verCanceladas' => $verCanceladas,
            'ahora' => $ahora,
        ]);
        exit;
    }

    if (preg_match('#^/panel/reservas/(\d+)/cancelar$#', $ruta, $m) && $metodo === 'POST') {
        $reserva = Reservas::porId($uid, (int) $m[1]);
        if ($reserva && Reservas::cancelar($uid, (int) $m[1])) {
            Avisos::cancelacion($reserva);
            Vista::aviso('Reserva cancelada. Se avisó al cliente por correo (simulado).');
        } else {
            Vista::aviso('Esa reserva ya estaba cancelada.');
        }
        Vista::redirigir('/panel');
    }

    if (preg_match('#^/panel/reservas/(\d+)/asistencia$#', $ruta, $m) && $metodo === 'POST') {
        try {
            $resultado = Reservas::marcarAsistencia($uid, (int) $m[1], (string) ($_POST['valor'] ?? ''), $ahora);
            Vista::aviso(match ($resultado) {
                'tarjeta_nueva' => 'Asistencia marcada. Era su primera visita: ya tiene su tarjeta de cliente con el primer sello.',
                'sello' => 'Asistencia marcada. Se sumó un sello a su tarjeta.',
                'quitado' => 'Asistencia corregida. Se quitó el sello de esa visita.',
                'asistio' => 'Asistencia marcada.',
                default => 'Asistencia guardada.',
            });
        } catch (ErrorReserva $e) {
            Vista::aviso($e->getMessage(), 'error');
        }
        $volver = (string) ($_POST['volver'] ?? '');
        Vista::redirigir(preg_match('#^/panel(/clientes/\d+)?$#', $volver) ? $volver : '/panel');
    }

    if ($ruta === '/panel/clientes') {
        $buscar = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        Vista::mostrar('admin/clientes', $base + ['titulo' => 'Clientes', 'clientes' => Clientes::listar($uid, $buscar), 'buscar' => $buscar]);
        exit;
    }

    if (preg_match('#^/panel/clientes/(\d+)$#', $ruta, $m)) {
        $cliente = Clientes::porId($uid, (int) $m[1]) ?? $noEncontrado();
        $tarjeta = Tarjetas::deCliente($uid, (int) $cliente['id']);
        if ($metodo === 'POST' && ($_POST['accion'] ?? '') === 'canjear' && $tarjeta) {
            Vista::aviso(Tarjetas::canjear($uid, (int) $tarjeta['id']) ? 'Premio entregado. Se descontaron los sellos.' : 'Todavía no completa los sellos.', 'ok');
            Vista::redirigir('/panel/clientes/' . $cliente['id']);
        }
        Vista::mostrar('admin/cliente', $base + [
            'titulo' => $cliente['nombre'],
            'cliente' => $cliente,
            'tarjeta' => $tarjeta,
            'historial' => Clientes::historial($uid, (int) $cliente['id']),
            'ahora' => $ahora,
        ]);
        exit;
    }

    if ($ruta === '/panel/servicios') {
        $errores = [];
        $editar = isset($_GET['editar']) ? Servicios::buscar($uid, (int) $_GET['editar']) : null;
        if ($metodo === 'POST') {
            [$datos, $errores] = Servicios::validar($_POST);
            $id = (int) ($_POST['id'] ?? 0);
            if ($id && !Servicios::buscar($uid, $id)) {
                $noEncontrado();
            }
            if (!$errores) {
                $id ? Servicios::actualizar($uid, $id, $datos) : Servicios::crear($uid, $datos);
                Vista::aviso('Servicio guardado.');
                Vista::redirigir('/panel/servicios');
            }
            $editar = $datos + ['id' => $id];
        }
        Vista::mostrar('admin/servicios', $base + ['titulo' => 'Servicios', 'servicios' => Servicios::todos($uid), 'editar' => $editar, 'errores' => $errores]);
        exit;
    }

    if ($ruta === '/panel/horario') {
        $errores = [];
        if ($metodo === 'POST') {
            $accion = (string) ($_POST['accion'] ?? '');
            if ($accion === 'horario') {
                $tramos = [];
                foreach ((array) ($_POST['tramos'] ?? []) as $dia => $lista) {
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
                    Disponibilidad::guardarHorario($uid, $tramos);
                    Ajustes::guardar($uid, ['paso_min' => $paso, 'aviso_min_horas' => $aviso, 'dias_max_adelante' => $maxDias]);
                    Vista::aviso('Horario guardado.');
                    Vista::redirigir('/panel/horario');
                }
            } elseif ($accion === 'bloquear') {
                $fecha = (string) ($_POST['fecha'] ?? '');
                if (Disponibilidad::fechaValida($fecha)) {
                    Disponibilidad::bloquear($uid, $fecha, (string) ($_POST['motivo'] ?? ''));
                    Vista::aviso('Día bloqueado. Las reservas que ya existían ese día siguen vigentes.');
                    Vista::redirigir('/panel/horario');
                }
                $errores[] = 'Elige una fecha válida.';
            } elseif ($accion === 'desbloquear') {
                Disponibilidad::desbloquear($uid, (string) ($_POST['fecha'] ?? ''));
                Vista::aviso('Día desbloqueado.');
                Vista::redirigir('/panel/horario');
            }
        }
        Vista::mostrar('admin/horario', $base + [
            'titulo' => 'Horario',
            'horario' => Disponibilidad::horario($uid),
            'bloqueados' => Disponibilidad::bloqueados($uid),
            'errores' => $errores,
        ]);
        exit;
    }

    if ($ruta === '/panel/perfil') {
        $errores = [];
        if ($metodo === 'POST') {
            $accion = (string) ($_POST['accion'] ?? 'perfil');
            if ($accion === 'perfil') {
                $campos = ['negocio_nombre', 'profesional_nombre', 'profesion', 'descripcion', 'zona', 'direccion', 'telefono', 'whatsapp', 'instagram'];
                $valores = [];
                foreach ($campos as $c) {
                    $valores[$c] = mb_substr(trim((string) ($_POST[$c] ?? '')), 0, $c === 'descripcion' ? 1000 : 150);
                }
                $valores['instagram'] = ltrim($valores['instagram'], '@');
                $valores['recordatorio_horas'] = (int) ($_POST['recordatorio_horas'] ?? 24);
                $slug = Slug::desde((string) ($_POST['slug'] ?? $usuario['slug']));
                if ($valores['negocio_nombre'] === '') {
                    $errores[] = 'El nombre del negocio es obligatorio.';
                }
                if ($valores['recordatorio_horas'] < 1 || $valores['recordatorio_horas'] > 72) {
                    $errores[] = 'El recordatorio va de 1 a 72 horas antes.';
                }
                if ($slug !== $usuario['slug'] && !Slug::libre($slug, $uid)) {
                    $errores[] = 'Esa dirección ya está ocupada o no se puede usar. Prueba con otra.';
                }
                if (!$errores) {
                    Ajustes::guardar($uid, $valores);
                    if ($slug !== $usuario['slug']) {
                        Usuarios::cambiarSlug($uid, $slug);
                    }
                    Vista::aviso('Datos guardados.');
                    Vista::redirigir('/panel/perfil');
                }
            } elseif ($accion === 'token') {
                Ajustes::guardar($uid, ['token_calendario' => bin2hex(random_bytes(20))]);
                Vista::aviso('Enlace de calendario nuevo creado. El anterior dejó de funcionar.');
                Vista::redirigir('/panel/perfil');
            } elseif ($accion === 'clave') {
                if (Auth::cambiarClave($uid, (string) ($_POST['actual'] ?? ''), (string) ($_POST['nueva'] ?? ''))) {
                    Vista::aviso('Contraseña cambiada.');
                    Vista::redirigir('/panel/perfil');
                }
                $errores[] = 'La contraseña actual no coincide o la nueva tiene menos de 8 caracteres.';
            }
        }
        Vista::mostrar('admin/perfil', $base + ['titulo' => 'Datos y cuenta', 'ajustes' => Ajustes::todos($uid), 'errores' => $errores]);
        exit;
    }

    // Vista previa del correo que reciben los clientes, con los colores y textos de este profesional.
    if ($ruta === '/panel/correo-ejemplo') {
        $tipo = (string) ($_GET['tipo'] ?? 'confirmacion');
        $tipo = in_array($tipo, ['confirmacion', 'cambio', 'cancelacion', 'recordatorio'], true) ? $tipo : 'confirmacion';
        $inicio = $ahora->modify('+2 days')->setTime(11, 0);
        $ejemplo = [
            'usuario_id' => $uid, 'codigo' => 'ejemplo', 'nombre_reserva' => 'Valentina Ejemplo', 'cliente_correo' => 'valentina@ejemplo.cl',
            'servicio_nombre' => Servicios::activos($uid)[0]['nombre'] ?? 'Servicio de ejemplo',
            'inicio' => $inicio->format('Y-m-d H:i:s'), 'fin' => $inicio->modify('+60 minutes')->format('Y-m-d H:i:s'),
            'precio_final' => 18000, 'descuento' => '', 'respuestas' => json_encode([['etiqueta' => 'Comentario', 'valor' => 'Es mi primera vez']]),
        ];
        // El correo lleva sus estilos dentro (así lo exigen los programas de correo), por eso esta página tiene su propia política.
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'self'");
        echo Avisos::html($ejemplo, $tipo);
        exit;
    }

    if ($ruta === '/panel/apariencia') {
        $errores = [];
        if ($metodo === 'POST') {
            $accion = (string) ($_POST['accion'] ?? '');
            $tipo = (string) ($_POST['tipo'] ?? '');
            $tipo = in_array($tipo, ['foto', 'logo', 'portada'], true) ? $tipo : '';
            if ($accion === 'subir' && $tipo !== '') {
                try {
                    $nuevo = Imagenes::subir($uid, $tipo, $_FILES['imagen'] ?? []);
                    $anterior = Ajustes::get($uid, $tipo);
                    Ajustes::guardar($uid, [$tipo => $nuevo]);
                    if ($anterior !== '') {
                        Imagenes::borrar($uid, $tipo, $anterior);
                    }
                    Vista::aviso('Imagen guardada.');
                    Vista::redirigir('/panel/apariencia');
                } catch (\InvalidArgumentException $e) {
                    $errores[] = $e->getMessage();
                }
            } elseif ($accion === 'quitar' && $tipo !== '') {
                $anterior = Ajustes::get($uid, $tipo);
                Ajustes::guardar($uid, [$tipo => '']);
                if ($anterior !== '') {
                    Imagenes::borrar($uid, $tipo, $anterior);
                }
                Vista::aviso('Imagen quitada.');
                Vista::redirigir('/panel/apariencia');
            } elseif ($accion === 'guardar') {
                $paleta = (string) ($_POST['color_paleta'] ?? '');
                $color = strtolower($paleta === 'libre' ? (string) ($_POST['color_libre'] ?? '') : $paleta);
                if (!Apariencia::colorValido($color)) {
                    $errores[] = 'Elige un color de la lista o uno propio.';
                }
                $valores = [
                    'color_marca' => $color,
                    'fondo' => isset(Apariencia::FONDOS[$_POST['fondo'] ?? '']) ? $_POST['fondo'] : 'claro',
                    'fuente' => isset(Apariencia::FUENTES[$_POST['fuente'] ?? '']) ? $_POST['fuente'] : 'moderna',
                    'esquinas' => isset(Apariencia::ESQUINAS[$_POST['esquinas'] ?? '']) ? $_POST['esquinas'] : 'suaves',
                    'bienvenida' => mb_substr(trim((string) ($_POST['bienvenida'] ?? '')), 0, 200),
                    'texto_boton' => mb_substr(trim((string) ($_POST['texto_boton'] ?? '')), 0, 30) ?: 'Reservar',
                    'politicas' => mb_substr(trim((string) ($_POST['politicas'] ?? '')), 0, 1000),
                    'mensaje_confirmacion' => mb_substr(trim((string) ($_POST['mensaje_confirmacion'] ?? '')), 0, 600),
                    'mostrar_precios' => !empty($_POST['mostrar_precios']) ? '1' : '0',
                    'mostrar_duracion' => !empty($_POST['mostrar_duracion']) ? '1' : '0',
                    'permitir_cambios' => !empty($_POST['permitir_cambios']) ? '1' : '0',
                ];
                if (!$errores) {
                    Ajustes::guardar($uid, $valores);
                    $aviso = Apariencia::aviso($color);
                    Vista::aviso($aviso ? 'Apariencia guardada. ' . $aviso : 'Apariencia guardada.', $aviso ? 'alerta' : 'ok');
                    Vista::redirigir('/panel/apariencia');
                }
            }
        }
        $base['negocio'] = Ajustes::todos($uid);
        Vista::mostrar('admin/apariencia', $base + [
            'titulo' => 'Apariencia', 'ajustes' => $base['negocio'], 'errores' => $errores,
            'servicios' => Servicios::activos($uid), 'temaPanel' => true,
        ]);
        exit;
    }

    if ($ruta === '/panel/formulario') {
        $errores = [];
        $editar = isset($_GET['editar']) ? Campos::buscar($uid, (int) $_GET['editar']) : null;
        if ($metodo === 'POST') {
            $accion = (string) ($_POST['accion'] ?? '');
            $id = (int) ($_POST['id'] ?? 0);
            if ($accion === 'predeterminados') {
                $valores = [];
                foreach (['telefono', 'comentario'] as $c) {
                    $valores['campo_' . $c] = isset(Campos::MODOS[$_POST['campo_' . $c] ?? '']) ? $_POST['campo_' . $c] : 'opcional';
                    $valores['etiqueta_' . $c] = mb_substr(trim((string) ($_POST['etiqueta_' . $c] ?? '')), 0, 80) ?: Ajustes::POR_DEFECTO['etiqueta_' . $c];
                }
                Ajustes::guardar($uid, $valores);
                Vista::aviso('Campos por defecto guardados.');
                Vista::redirigir('/panel/formulario');
            } elseif ($accion === 'guardar') {
                [$datos, $errores] = Campos::validarDefinicion($_POST);
                if ($id && !Campos::buscar($uid, $id)) {
                    $noEncontrado();
                }
                if (!$errores) {
                    try {
                        $id ? Campos::actualizar($uid, $id, $datos) : Campos::crear($uid, $datos);
                        Vista::aviso('Pregunta guardada.');
                        Vista::redirigir('/panel/formulario');
                    } catch (\InvalidArgumentException $e) {
                        $errores[] = $e->getMessage();
                    }
                }
                $editar = $datos + ['id' => $id];
            } elseif ($accion === 'sugerido') {
                try {
                    Campos::crearSugerido($uid, (string) ($_POST['clave'] ?? ''));
                    Vista::aviso('Pregunta agregada. Puedes editarla cuando quieras.');
                } catch (\InvalidArgumentException $e) {
                    Vista::aviso($e->getMessage(), 'error');
                }
                Vista::redirigir('/panel/formulario');
            } elseif ($accion === 'eliminar') {
                Campos::eliminar($uid, $id);
                Vista::aviso('Pregunta eliminada.');
                Vista::redirigir('/panel/formulario');
            } elseif ($accion === 'subir' || $accion === 'bajar') {
                Campos::mover($uid, $id, $accion === 'subir' ? -1 : 1);
                Vista::redirigir('/panel/formulario');
            }
        }
        Vista::mostrar('admin/formulario', $base + [
            'titulo' => 'Formulario', 'ajustes' => Ajustes::todos($uid), 'campos' => Campos::todos($uid),
            'editar' => $editar, 'errores' => $errores,
        ]);
        exit;
    }

    if ($ruta === '/panel/descuentos') {
        $errores = [];
        $editar = isset($_GET['editar']) ? Descuentos::buscar($uid, (int) $_GET['editar']) : null;
        if ($metodo === 'POST') {
            $accion = (string) ($_POST['accion'] ?? '');
            $id = (int) ($_POST['id'] ?? 0);
            if ($id && !Descuentos::buscar($uid, $id)) {
                $noEncontrado();
            }
            if ($accion === 'eliminar') {
                Descuentos::eliminar($uid, $id);
                Vista::aviso('Descuento eliminado.');
                Vista::redirigir('/panel/descuentos');
            }
            [$datos, $errores] = Descuentos::validar($uid, $_POST);
            if (!$errores) {
                $id ? Descuentos::actualizar($uid, $id, $datos) : Descuentos::crear($uid, $datos);
                Vista::aviso('Descuento guardado.');
                Vista::redirigir('/panel/descuentos');
            }
            $editar = $datos + ['id' => $id];
        }
        Vista::mostrar('admin/descuentos', $base + [
            'titulo' => 'Descuentos', 'descuentos' => Descuentos::todos($uid), 'servicios' => Servicios::todos($uid),
            'editar' => $editar, 'errores' => $errores,
        ]);
        exit;
    }

    if ($ruta === '/panel/tarjeta' || $ruta === '/panel/tarjeta/vista') {
        // El administrador puede diseñar la tarjeta de otro profesional (cuando se la piden).
        $uidT = $uid;
        $pedido = (int) ($_GET['usuario'] ?? 0);
        if ($pedido > 0 && $pedido !== $uid && ($usuario['rol'] ?? '') === 'admin' && Usuarios::porId($pedido)) {
            $uidT = $pedido;
        }
        $sufijo = $uidT !== $uid ? '?usuario=' . $uidT : '';
        $actual = Ajustes::todos($uidT);
        $imagenesDe = fn (array $a) => [
            'logo' => Imagenes::url($uidT, (string) $a['logo']),
            'imagen' => Imagenes::url($uidT, (string) $a['tarjeta_imagen']),
        ];

        if ($ruta === '/panel/tarjeta/vista') {
            // Vista previa en vivo: dibuja la tarjeta con lo que está en el formulario, sin guardar.
            if ($metodo !== 'POST') {
                $noEncontrado();
            }
            [$valores] = TarjetaSvg::desdeFormulario($_POST);
            $a = array_merge($actual, array_map('strval', $valores));
            $meta = max(2, min(30, (int) $a['sellos_meta']));
            $muestra = max(0, min($meta, (int) ($_POST['muestra'] ?? 3)));
            header('Content-Type: text/html; charset=utf-8');
            echo TarjetaSvg::render($a, ['nombre' => 'Valentina Ejemplo', 'sellos' => $muestra], $imagenesDe($a));
            exit;
        }

        $errores = [];
        if ($metodo === 'POST') {
            $accion = (string) ($_POST['accion'] ?? '');
            if ($accion === 'guardar') {
                [$valores, $errores] = TarjetaSvg::desdeFormulario($_POST);
                if (!$errores) {
                    Ajustes::guardar($uidT, $valores);
                    Vista::aviso('Tarjeta guardada.');
                    Vista::redirigir('/panel/tarjeta' . $sufijo);
                }
            } elseif ($accion === 'subir') {
                try {
                    $nuevo = Imagenes::subir($uidT, 'tarjeta', $_FILES['imagen'] ?? []);
                    $anterior = (string) $actual['tarjeta_imagen'];
                    Ajustes::guardar($uidT, ['tarjeta_imagen' => $nuevo]);
                    if ($anterior !== '') {
                        Imagenes::borrar($uidT, 'tarjeta', $anterior);
                    }
                    Vista::aviso('Foto de fondo guardada.');
                    Vista::redirigir('/panel/tarjeta' . $sufijo);
                } catch (\InvalidArgumentException $e) {
                    $errores[] = $e->getMessage();
                }
            } elseif ($accion === 'quitar') {
                $anterior = (string) $actual['tarjeta_imagen'];
                Ajustes::guardar($uidT, ['tarjeta_imagen' => '']);
                if ($anterior !== '') {
                    Imagenes::borrar($uidT, 'tarjeta', $anterior);
                }
                Vista::aviso('Foto de fondo quitada.');
                Vista::redirigir('/panel/tarjeta' . $sufijo);
            } elseif ($accion === 'solicitar' && $uidT === $uid) {
                try {
                    Solicitudes::crear($uid, (string) ($_POST['tipo'] ?? ''), (string) ($_POST['mensaje'] ?? ''));
                    Vista::aviso('Solicitud enviada. Te escribiremos para coordinar.');
                    Vista::redirigir('/panel/tarjeta');
                } catch (\InvalidArgumentException $e) {
                    $errores[] = $e->getMessage();
                }
            }
            if ($errores && $accion === 'guardar') {
                $actual = array_merge($actual, array_map('strval', $valores));
                $actual['tarjeta_premios'] = (string) ($_POST['tarjeta_premios'] ?? '');
            }
        }
        $base['negocio'] = Ajustes::todos($uid);
        Vista::mostrar('admin/tarjeta', $base + [
            'titulo' => 'Tarjeta de cliente', 'ajustes' => $actual, 'errores' => $errores,
            'solicitudes' => $uidT === $uid ? Solicitudes::deUsuario($uid) : [],
            'sufijo' => $sufijo, 'ajeno' => $uidT !== $uid ? Usuarios::porId($uidT) : null,
            'vistaTarjeta' => TarjetaSvg::render($actual, ['nombre' => 'Valentina Ejemplo', 'sellos' => 3], $imagenesDe($actual)),
            'temaPanel' => true,
        ]);
        exit;
    }

    if ($ruta === '/panel/solicitudes') {
        if (($usuario['rol'] ?? '') !== 'admin') {
            $noEncontrado();
        }
        if ($metodo === 'POST') {
            Solicitudes::marcar((int) ($_POST['id'] ?? 0), (string) ($_POST['estado'] ?? ''));
            Vista::aviso('Solicitud actualizada.');
            Vista::redirigir('/panel/solicitudes');
        }
        Vista::mostrar('admin/solicitudes', $base + ['titulo' => 'Solicitudes', 'solicitudes' => Solicitudes::todas()]);
        exit;
    }

    $noEncontrado();
}

// ---------- Tarjeta de cliente (enlace privado) ----------

if (preg_match('#^/tarjeta/([a-f0-9]{16})$#', $ruta, $m)) {
    $tarjeta = Tarjetas::porCodigo($m[1]) ?? $noEncontrado();
    $uid = (int) $tarjeta['usuario_id'];
    Vista::mostrar('publico/tarjeta', [
        'titulo' => 'Tarjeta de cliente',
        'tarjeta' => $tarjeta,
        'pro' => ['slug' => $tarjeta['usuario_slug'], 'id' => $uid],
        'negocio' => Ajustes::todos($uid),
        'ocultarBotonBarra' => true,
    ]);
    exit;
}

// ---------- Reserva del cliente (enlace privado) ----------

if (preg_match('#^/reserva/([a-f0-9]{16})(\.ics|/cambiar)?$#', $ruta, $m)) {
    $reserva = Reservas::porCodigo($m[1]) ?? $noEncontrado();
    $uid = (int) $reserva['usuario_id'];
    $vistaBase = ['pro' => ['slug' => $reserva['usuario_slug'], 'id' => $uid], 'negocio' => Ajustes::todos($uid), 'reserva' => $reserva, 'ahora' => $ahora];
    $sufijo = $m[2] ?? '';

    if ($sufijo === '.ics') {
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="reserva.ics"');
        unset($reserva['cliente_correo'], $reserva['cliente_telefono'], $reserva['cliente_nombre']);
        echo Calendario::ics([$reserva], Ajustes::get($uid, 'negocio_nombre'));
        exit;
    }

    if ($sufijo === '/cambiar') {
        if (!Reservas::puedeCambiarHora($reserva, $ahora) || Ajustes::get($uid, 'permitir_cambios') !== '1') {
            Vista::aviso('Esta reserva ya no se puede cambiar en línea. Escribe para coordinar.', 'error');
            Vista::redirigir('/reserva/' . $reserva['codigo']);
        }
        $servicio = Servicios::buscar($uid, (int) $reserva['servicio_id']) ?? $noEncontrado();
        if ($metodo === 'POST') {
            try {
                Reservas::reprogramar($reserva, (string) ($_POST['fecha'] ?? ''), (string) ($_POST['hora'] ?? ''), $ahora);
                $nueva = Reservas::porCodigo($reserva['codigo']);
                Avisos::cambio($nueva);
                Vista::aviso('Listo, tu hora quedó cambiada.');
                Vista::redirigir('/reserva/' . $reserva['codigo']);
            } catch (ErrorReserva $e) {
                Vista::aviso($e->getMessage(), 'error');
                Vista::redirigir(url('/reserva/' . $reserva['codigo'] . '/cambiar', ['fecha' => (string) ($_POST['fecha'] ?? '')]));
            }
        }
        $dias = Disponibilidad::proximosDias($servicio, $ahora, (int) $reserva['id']);
        $fecha = (string) ($_GET['fecha'] ?? '');
        if (!isset($dias[$fecha]) || !$dias[$fecha]) {
            $fecha = (string) (array_search(true, $dias, true) ?: '');
        }
        Vista::mostrar('publico/cambiar', $vistaBase + [
            'titulo' => 'Cambiar hora',
            'dias' => $dias,
            'fecha' => $fecha,
            'horas' => $fecha ? Disponibilidad::horasLibres($servicio, $fecha, $ahora, (int) $reserva['id']) : [],
        ]);
        exit;
    }

    if ($metodo === 'POST') {
        // El cliente cancela con su enlace privado, hasta el mismo aviso mínimo que se pide para reservar.
        if (!Reservas::modificable($reserva, $ahora) || Ajustes::get($uid, 'permitir_cambios') !== '1') {
            Vista::aviso('Esta reserva no se puede cancelar en línea. Escribe para avisar.', 'error');
        } elseif (Reservas::cancelar($uid, (int) $reserva['id'])) {
            Avisos::cancelacion($reserva);
            Vista::aviso('Tu reserva quedó cancelada.');
        }
        Vista::redirigir('/reserva/' . $reserva['codigo']);
    }
    Vista::mostrar('publico/reserva', $vistaBase + [
        'titulo' => 'Tu reserva',
        'tarjeta' => Tarjetas::deCliente($uid, (int) $reserva['cliente_id']),
    ]);
    exit;
}

// ---------- Página pública de cada profesional: /nombre-del-profesional ----------

if (preg_match('#^/([a-z0-9]+(?:-[a-z0-9]+)*)(/reservar|/reservar/datos|/olvidar)?$#', $ruta, $m)) {
    $pro = Usuarios::porSlug($m[1]) ?? $noEncontrado();
    $uid = (int) $pro['id'];
    $sub = $m[2] ?? '';
    $slug = '/' . $pro['slug'];
    $vistaBase = ['pro' => $pro, 'negocio' => Ajustes::todos($uid)];

    // Precio con el descuento que se aplica solo (sin código ni primera visita), para el resumen lateral.
    $precioPublico = function (array $servicio, string $fecha) use ($uid): array {
        $mejor = null;
        foreach (Descuentos::visibles($uid, $servicio, $fecha) as $d) {
            if ((int) $d['solo_primera'] === 1 || ($d['desde'] !== '' && $fecha < $d['desde']) || ($d['hasta'] !== '' && $fecha > $d['hasta'])) {
                continue;
            }
            $final = Descuentos::precioCon((int) $servicio['precio'], $d);
            if ($mejor === null || $final < $mejor[1]) {
                $mejor = [$d, $final];
            }
        }
        $nota = '';
        foreach (Descuentos::visibles($uid, $servicio, $fecha) as $d) {
            if ((int) $d['solo_primera'] === 1) {
                $nota = 'Si es tu primera vez, se aplica ' . Descuentos::etiqueta($d) . ' (' . $d['nombre'] . ') al confirmar.';
            }
        }
        return [
            'precioFinal' => $mejor[1] ?? null,
            'descuentoNombre' => $mejor ? $mejor[0]['nombre'] . ' ' . Descuentos::etiqueta($mejor[0]) : '',
            'notaResumen' => $nota,
        ];
    };
    $formularioBase = fn (array $servicio, string $fecha, string $hora): array => [
        'titulo' => 'Tus datos', 'servicio' => $servicio, 'fecha' => $fecha, 'hora' => $hora,
        'campos' => Campos::activos($uid), 'hayCodigos' => Descuentos::hayCodigos($uid), 'ancho' => true,
    ];

    if ($sub === '' && $metodo === 'GET') {
        Vista::mostrar('publico/perfil', $vistaBase + [
            'servicios' => Servicios::activos($uid),
            'horario' => Disponibilidad::horario($uid),
            'ahora' => $ahora,
            'ancho' => true,
        ]);
        exit;
    }

    if ($sub === '/olvidar' && $metodo === 'POST') {
        setcookie($cookieCliente($uid), '', ['expires' => time() - 3600, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
        Vista::aviso('Listo, este dispositivo ya no recuerda tus datos.');
        $volver = (string) ($_POST['volver'] ?? '');
        Vista::redirigir(str_starts_with($volver, $slug . '/reservar') ? $volver : $slug);
    }

    if ($sub === '/reservar' && $metodo === 'GET') {
        $servicio = Servicios::buscar($uid, (int) ($_GET['servicio'] ?? 0));
        if (!$servicio || !$servicio['activo']) {
            Vista::redirigir($slug);
        }
        $dias = Disponibilidad::proximosDias($servicio, $ahora);
        $fecha = (string) ($_GET['fecha'] ?? '');
        if (!isset($dias[$fecha]) || !$dias[$fecha]) {
            $fecha = (string) (array_search(true, $dias, true) ?: '');
        }
        Vista::mostrar('publico/reservar', $vistaBase + [
            'titulo' => $servicio['nombre'],
            'servicio' => $servicio,
            'dias' => $dias,
            'fecha' => $fecha,
            'horas' => $fecha ? Disponibilidad::horasLibres($servicio, $fecha, $ahora) : [],
            'ancho' => true,
        ] + $precioPublico($servicio, $fecha ?: $ahora->format('Y-m-d')));
        exit;
    }

    if ($sub === '/reservar/datos' && $metodo === 'GET') {
        $servicio = Servicios::buscar($uid, (int) ($_GET['servicio'] ?? 0));
        $fecha = (string) ($_GET['fecha'] ?? '');
        $horaElegida = (string) ($_GET['hora'] ?? '');
        if (!$servicio || !$servicio['activo'] || !in_array($horaElegida, Disponibilidad::horasLibres($servicio, $fecha, $ahora), true)) {
            Vista::aviso('Esa hora ya no está disponible. Elige otra.', 'error');
            Vista::redirigir(url($slug . '/reservar', ['servicio' => $servicio['id'] ?? 0, 'fecha' => $fecha]));
        }
        $recordado = $clienteRecordado($uid);
        Vista::mostrar('publico/datos', $vistaBase + $formularioBase($servicio, $fecha, $horaElegida) + [
            'cliente' => $recordado ? ['nombre' => $recordado['nombre'], 'correo' => $recordado['correo'], 'telefono' => $recordado['telefono']] : [],
            'recordado' => $recordado,
            'valores' => Clientes::extras($recordado),
            'errores' => [],
        ] + $precioPublico($servicio, $fecha));
        exit;
    }

    if ($sub === '/reservar' && $metodo === 'POST') {
        $servicio = Servicios::buscar($uid, (int) ($_POST['servicio'] ?? 0)) ?? $noEncontrado();
        $fecha = (string) ($_POST['fecha'] ?? '');
        $horaElegida = (string) ($_POST['hora'] ?? '');
        if (!$servicio['activo']) {
            $noEncontrado();
        }
        $ajustesPro = $vistaBase['negocio'];
        [$datos, $errores] = Clientes::validar($_POST);
        [$datos, $erroresBase] = Campos::validarPredeterminados($ajustesPro, $datos);
        $campos = Campos::activos($uid);
        [$respuestas, $valores, $erroresCampos] = Campos::validarRespuestas($campos, $_POST);
        $errores = array_merge($errores, $erroresBase, $erroresCampos);
        $codigoDescuento = mb_substr((string) ($_POST['codigo'] ?? ''), 0, 30);
        $codigoInvalido = false;
        $elegido = null;
        if (!$errores) {
            $primera = Descuentos::esPrimeraVisita($uid, $datos['correo']);
            $elegido = Descuentos::elegir($uid, $servicio, $fecha, $codigoDescuento, $primera, $codigoInvalido);
            if ($codigoInvalido) {
                $errores[] = 'Ese código de descuento no existe o no sirve para esta reserva. Revísalo o déjalo en blanco.';
            }
        }
        if ($errores) {
            Vista::mostrar('publico/datos', $vistaBase + $formularioBase($servicio, $fecha, $horaElegida) + [
                'cliente' => $datos, 'recordado' => $clienteRecordado($uid), 'valores' => $valores,
                'codigo' => $codigoDescuento, 'errores' => $errores,
            ] + $precioPublico($servicio, $fecha), 422);
            exit;
        }
        $extra = ['respuestas' => $respuestas];
        if ($elegido) {
            $extra['precio'] = $elegido[1];
            $extra['descuento'] = $elegido[0]['nombre'] . ' (' . Descuentos::etiqueta($elegido[0]) . ')';
        }
        try {
            $token = (string) ($_COOKIE[$cookieCliente($uid)] ?? '');
            $cliente = Clientes::guardar($uid, $datos, $token !== '' ? $token : null);
            $codigo = Reservas::crear($servicio, $fecha, $horaElegida, (int) $cliente['id'], $datos['comentario'], $ahora, $datos['nombre'], $extra);
        } catch (ErrorReserva $e) {
            Vista::aviso($e->getMessage(), 'error');
            Vista::redirigir(url($slug . '/reservar', ['servicio' => $servicio['id'], 'fecha' => $fecha]));
        }
        if (!empty($cliente['_propio'])) {
            Clientes::guardarExtras((int) $cliente['id'], $valores);
            if (!empty($_POST['recordar'])) {
                $recordarCliente($uid, (string) $cliente['token']);
            }
        }
        Avisos::confirmacion(Reservas::porCodigo($codigo));
        Vista::redirigir('/reserva/' . $codigo);
    }
}

$noEncontrado();
