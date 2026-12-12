<?php
use App\Ajustes;
use App\Csrf;
use App\Vista;

$aviso = Vista::tomarAviso();
$negocio = Ajustes::get('negocio_nombre');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($titulo ?? '') ? $titulo . ' · ' . $negocio : $negocio) ?></title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header class="barra">
    <a class="marca" href="/"><?= e($negocio) ?></a>
    <?php if (!empty($usuario)): ?>
        <nav class="menu">
            <a href="/panel">Reservas</a>
            <a href="/panel/servicios">Servicios</a>
            <a href="/panel/horario">Horario</a>
            <a href="/panel/perfil">Perfil</a>
            <form method="post" action="/salir" class="en-linea">
                <?= Csrf::campo() ?>
                <button class="enlace" type="submit">Salir</button>
            </form>
        </nav>
    <?php endif; ?>
</header>
<main class="contenedor">
    <?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
    <?php endif; ?>
    <?= $contenido ?>
</main>
<footer class="pie">
    <a href="/login">Ingreso profesional</a>
</footer>
</body>
</html>
