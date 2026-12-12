<?php
use App\Apariencia;
use App\Config;
use App\Csrf;
use App\Imagenes;
use App\Solicitudes;
use App\Vista;

$aviso = Vista::tomarAviso();
$app = (string) Config::get('APP_NOMBRE', 'Agendador de citas');
$enPanel = !empty($usuario) && !empty($negocio) && empty($pro);
$publicoPro = !empty($pro['slug']) && !empty($negocio);
$marca = $publicoPro || $enPanel ? $negocio['negocio_nombre'] : $app;
$titulo = ($titulo ?? '') !== '' ? $titulo . ' · ' . $marca : $marca;
$rutaActual = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';
$marcaApp = '<span class="marca-punto">' . icono('calendario') . '</span><span>' . e($app) . '</span>';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?></title>
    <link rel="stylesheet" href="/css/app.css">
    <?php if ($publicoPro || !empty($temaPanel)): ?>
        <link rel="stylesheet" href="/tema/<?= e($pro['slug'] ?? $usuario['slug']) ?>.css?v=<?= e(Apariencia::version($negocio)) ?>">
    <?php endif; ?>
    <?php if ($enPanel || $publicoPro): ?><script src="/js/panel.js" defer></script><?php endif; ?>
</head>

<?php if ($enPanel): ?>
<?php
$secciones = [
    ['/panel', 'inicio', 'Inicio'],
    ['/panel/clientes', 'personas', 'Clientes'],
    'Tu negocio',
    ['/panel/servicios', 'servicios', 'Servicios'],
    ['/panel/horario', 'reloj', 'Horario'],
    ['/panel/descuentos', 'descuento', 'Descuentos'],
    'Tu página',
    ['/panel/apariencia', 'paleta', 'Apariencia'],
    ['/panel/formulario', 'formulario', 'Formulario'],
    ['/panel/tarjeta', 'tarjeta', 'Tarjeta de cliente'],
    ['/panel/perfil', 'ajustes', 'Datos y cuenta'],
];
if (($usuario['rol'] ?? '') === 'admin') {
    $secciones[] = 'Administración';
    $secciones[] = ['/panel/solicitudes', 'bandeja', 'Solicitudes', Solicitudes::pendientes()];
}
$foto = Imagenes::url((int) $usuario['id'], (string) ($negocio['foto'] ?? ''));
?>
<body class="panel">
<aside class="lateral">
    <a class="marca" href="/panel"><?= $marcaApp ?></a>
    <nav class="navegacion" aria-label="Panel">
        <?php foreach ($secciones as $s): ?>
            <?php if (is_string($s)): ?>
                <span class="grupo"><?= e($s) ?></span>
            <?php else: ?>
                <?php $activo = $s[0] === '/panel' ? $rutaActual === '/panel' : str_starts_with($rutaActual, $s[0]); ?>
                <a href="<?= e($s[0]) ?>"<?= $activo ? ' class="activo" aria-current="page"' : '' ?>>
                    <?= icono($s[1]) ?><span><?= e($s[2]) ?></span>
                    <?php if (!empty($s[3])): ?><span class="contador"><?= e($s[3]) ?></span><?php endif; ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="lateral-pie">
        <a class="boton secundario" href="/<?= e($usuario['slug']) ?>" target="_blank" rel="noopener"><?= icono('externo') ?> Ver mi página</a>
        <div class="usuario-mini">
            <span class="avatar"><?php if ($foto): ?><img src="<?= e($foto) ?>" alt=""><?php else: ?><?= e(inicial($negocio['profesional_nombre'] ?: $negocio['negocio_nombre'])) ?><?php endif; ?></span>
            <div><strong><?= e($negocio['negocio_nombre']) ?></strong><span><?= e($usuario['correo']) ?></span></div>
            <form method="post" action="/salir" class="en-linea">
                <?= Csrf::campo() ?>
                <button type="submit" title="Salir" aria-label="Salir"><?= icono('salir') ?></button>
            </form>
        </div>
    </div>
</aside>
<main class="principal">
    <?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
    <?php endif; ?>
    <?= $contenido ?>
</main>
</body>

<?php elseif ($publicoPro): ?>
<?php $logo = Imagenes::url((int) ($pro['id'] ?? 0), (string) ($negocio['logo'] ?? '')); ?>
<body class="tema-pro">
<header class="barra">
    <a class="marca" href="/<?= e($pro['slug']) ?>">
        <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="<?= e($negocio['negocio_nombre']) ?>"><?php else: ?><?= e($negocio['negocio_nombre']) ?><?php endif; ?>
    </a>
    <?php if (empty($ocultarBotonBarra)): ?>
        <a class="boton pequeno" href="/<?= e($pro['slug']) ?>#servicios"><?= e($negocio['texto_boton'] ?: 'Reservar') ?></a>
    <?php endif; ?>
</header>
<main class="contenedor<?= !empty($ancho) ? ' ancho' : '' ?>">
    <?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
    <?php endif; ?>
    <?= $contenido ?>
</main>
<footer class="pie">Agenda en línea con <a href="/"><?= e($app) ?></a></footer>
</body>

<?php else: ?>
<body class="sitio">
<header class="barra">
    <a class="marca" href="/"><?= $marcaApp ?></a>
    <nav class="menu">
        <?php if (!empty($usuario)): ?>
            <a class="boton pequeno" href="/panel">Ir a mi panel</a>
        <?php elseif ($rutaActual !== '/login'): ?>
            <a class="boton secundario pequeno" href="/login">Ingresar</a>
        <?php endif; ?>
    </nav>
</header>
<main class="<?= !empty($sinContenedor) ? 'landing' : 'contenedor' . (!empty($ancho) ? ' ancho' : '') ?>">
    <?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
    <?php endif; ?>
    <?= $contenido ?>
</main>
<footer class="pie"><?= e($app) ?> · <a href="/login">Ingreso profesionales</a></footer>
</body>
<?php endif; ?>
</html>
