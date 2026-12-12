<a class="volver" href="/reserva/<?= e($reserva['codigo']) ?>"><?= icono('atras') ?> Volver a mi reserva</a>
<div class="reserva-columnas">
    <section class="tarjeta">
        <h1>Cambiar mi hora</h1>
        <p class="detalle">Ahora tienes: <?= e(fecha_larga($reserva['inicio'])) ?> a las <?= e(hora($reserva['inicio'])) ?>. Al elegir otra hora, tu reserva se mueve y la anterior queda libre.</p>
        <?= App\Vista::render('publico/_calendario', [
            'dias' => $dias, 'fecha' => $fecha, 'horas' => $horas,
            'urlDia' => fn ($f) => url('/reserva/' . $reserva['codigo'] . '/cambiar', ['fecha' => $f]),
            'formHora' => '/reserva/' . $reserva['codigo'] . '/cambiar',
        ]) ?>
    </section>
</div>
