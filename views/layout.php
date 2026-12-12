<?php
use App\Config;
use App\Csrf;
use App\Vista;

$aviso = Vista::tomarAviso();
$app = (string) Config::get('APP_NOMBRE', 'Agendador de citas');
$enPanel = !empty($usuario) && !empty($negocio);
if (!empty($pro['slug']) && !empty($negocio)) {
    $marca = $negocio['negocio_nombre'];
    $marcaUrl = '/' . $pro['slug'];
} elseif ($enPanel) {
    $marca = $negocio['negocio_nombre'];
    $marcaUrl = '/panel';
} else {
    $marca = $app;
    $marcaUrl = '/';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($titulo ?? '') ? $titulo . ' · ' . $marca : $marca) ?></title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header class="barra">
    <a class="marca" href="<?= e($marcaUrl) ?>"><?= e($marca) ?></a>
    <?php if ($enPanel && empty($pro)): ?>
        <nav class="menu">
            <a href="/panel">Reservas</a>
            <a href="/panel/clientes">Clientes</a>
            <a href="/panel/servicios">Servicios</a>
            <a href="/panel/horario">Horario</a>
            <a href="/panel/perfil">Perfil</a>
            <a href="/<?= e($usuario['slug']) ?>">Mi página</a>
            <form method="post" action="/salir" class="en-linea">
                <?= Csrf::campo() ?>
                <button class="enlace" type="submit">Salir</button>
            </form>
        </nav>
    <?php elseif ($marcaUrl === '/'): ?>
        <nav class="menu"><a class="boton secundario pequeno" href="/login">Ingresar</a></nav>
    <?php endif; ?>
</header>
<main class="contenedor<?= !empty($ancho) ? ' ancho' : '' ?>">
    <?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
    <?php endif; ?>
    <?= $contenido ?>
</main>
<footer class="pie">
    <?php if (!empty($pro)): ?>
        Agenda hecha con <a href="/"><?= e($app) ?></a>
    <?php else: ?>
        <a href="/login">Ingreso profesionales</a>
    <?php endif; ?>
</footer>
</body>
</html>
