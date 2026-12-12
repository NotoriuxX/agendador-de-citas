<?php
use App\Ajustes;
use App\Calendario;
use App\Csrf;

$cancelada = $reserva['estado'] === 'cancelada';
$puedeCancelar = !$cancelada && $reserva['inicio'] > $ahora->modify('+' . Ajustes::int('aviso_min_horas') . ' hours')->format('Y-m-d H:i:s');
?>
<section class="tarjeta estrecha">
    <h1><?= $cancelada ? 'Reserva cancelada' : '¡Reserva confirmada!' ?></h1>
    <p class="resumen">
        <strong><?= e($reserva['servicio_nombre']) ?></strong><br>
        <?= e(ucfirst(fecha_larga($reserva['inicio']))) ?>, de <?= e(hora($reserva['inicio'])) ?> a <?= e(hora($reserva['fin'])) ?><br>
        A nombre de <?= e($reserva['cliente_nombre']) ?>
    </p>
    <?php if (!$cancelada): ?>
        <p>Guarda este enlace: con él puedes ver o cancelar tu reserva.</p>
        <p class="acciones">
            <a class="boton" href="<?= e(Calendario::enlaceGoogle($reserva)) ?>" target="_blank" rel="noopener">Agregar a Google Calendar</a>
            <a class="boton secundario" href="/reserva/<?= e($reserva['codigo']) ?>.ics">Descargar .ics</a>
        </p>
        <?php if ($puedeCancelar): ?>
            <form method="post" action="/reserva/<?= e($reserva['codigo']) ?>">
                <?= Csrf::campo() ?>
                <button class="boton peligro" type="submit">Cancelar mi reserva</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
