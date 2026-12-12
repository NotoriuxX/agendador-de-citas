<?php $slug = '/' . $pro['slug']; ?>
<p><a href="<?= e($slug) ?>">← Servicios</a></p>
<h1><?= e($servicio['nombre']) ?></h1>
<p class="detalle"><?= e(duracion((int) $servicio['duracion_min'])) ?><?= $servicio['precio'] ? ' · ' . e(pesos((int) $servicio['precio'])) : '' ?></p>
<?= App\Vista::render('publico/_calendario', [
    'dias' => $dias, 'fecha' => $fecha, 'horas' => $horas,
    'urlDia' => fn ($f) => url($slug . '/reservar', ['servicio' => $servicio['id'], 'fecha' => $f]),
    'urlHora' => fn ($h) => url($slug . '/reservar/datos', ['servicio' => $servicio['id'], 'fecha' => $fecha, 'hora' => $h]),
]) ?>
