<?php $slug = '/' . $pro['slug']; ?>
<a class="volver" href="<?= e($slug) ?>"><?= icono('atras') ?> Volver a los servicios</a>
<?= App\Vista::render('publico/_pasos', ['paso' => 2]) ?>
<div class="reserva-columnas">
    <section class="tarjeta">
        <h1><?= e($servicio['nombre']) ?></h1>
        <?php if ($servicio['descripcion']): ?><p class="detalle"><?= e($servicio['descripcion']) ?></p><?php endif; ?>
        <?= App\Vista::render('publico/_calendario', [
            'dias' => $dias, 'fecha' => $fecha, 'horas' => $horas,
            'urlDia' => fn ($f) => url($slug . '/reservar', ['servicio' => $servicio['id'], 'fecha' => $f]),
            'urlHora' => fn ($h) => url($slug . '/reservar/datos', ['servicio' => $servicio['id'], 'fecha' => $fecha, 'hora' => $h]),
        ]) ?>
    </section>
    <?= App\Vista::render('publico/_resumen', ['pro' => $pro, 'negocio' => $negocio, 'servicio' => $servicio, 'fecha' => $fecha, 'precioFinal' => $precioFinal ?? null, 'descuentoNombre' => $descuentoNombre ?? '']) ?>
</div>
