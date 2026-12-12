<p><a href="/reserva/<?= e($reserva['codigo']) ?>">← Volver a mi reserva</a></p>
<h1>Cambiar mi hora</h1>
<p class="resumen">
    <strong><?= e($reserva['servicio_nombre']) ?></strong><br>
    Ahora: <?= e(fecha_larga($reserva['inicio'])) ?> a las <?= e(hora($reserva['inicio'])) ?>
</p>
<?= App\Vista::render('publico/_calendario', [
    'dias' => $dias, 'fecha' => $fecha, 'horas' => $horas,
    'urlDia' => fn ($f) => url('/reserva/' . $reserva['codigo'] . '/cambiar', ['fecha' => $f]),
    'formHora' => '/reserva/' . $reserva['codigo'] . '/cambiar',
]) ?>
<p class="detalle">Al elegir una hora, tu reserva se mueve a ese horario y la anterior queda libre.</p>
