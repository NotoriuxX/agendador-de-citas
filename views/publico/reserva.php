<?php
use App\Calendario;
use App\Csrf;
use App\Reservas;

$cancelada = $reserva['estado'] === 'cancelada';
$pasada = $reserva['inicio'] <= $ahora->format('Y-m-d H:i:s');
$modificable = Reservas::modificable($reserva, $ahora);
$puedeCambiar = Reservas::puedeCambiarHora($reserva, $ahora);
?>
<section class="tarjeta estrecha">
    <h1><?= $cancelada ? 'Reserva cancelada' : ($pasada ? 'Tu reserva' : '¡Reserva confirmada!') ?></h1>
    <p class="resumen">
        <strong><?= e($reserva['servicio_nombre']) ?></strong> con <?= e($negocio['negocio_nombre']) ?><br>
        <?= e(ucfirst(fecha_larga($reserva['inicio']))) ?>, de <?= e(hora($reserva['inicio'])) ?> a <?= e(hora($reserva['fin'])) ?><br>
        A nombre de <?= e($reserva['nombre_reserva']) ?>
    </p>
    <?php if (!$cancelada && !$pasada): ?>
        <p>Guarda este enlace: con él puedes ver, cambiar o cancelar tu hora. Te enviamos un recordatorio <?= e($negocio['recordatorio_horas']) ?> horas antes.</p>
        <p class="acciones">
            <a class="boton" href="<?= e(Calendario::enlaceGoogle($reserva)) ?>" target="_blank" rel="noopener">Agregar a Google Calendar</a>
            <a class="boton secundario" href="/reserva/<?= e($reserva['codigo']) ?>.ics">Descargar .ics</a>
        </p>
        <?php if ($modificable): ?>
            <div class="acciones">
                <?php if ($puedeCambiar): ?>
                    <a class="boton secundario" href="/reserva/<?= e($reserva['codigo']) ?>/cambiar">Cambiar fecha u hora</a>
                <?php endif; ?>
                <form method="post" action="/reserva/<?= e($reserva['codigo']) ?>" class="en-linea">
                    <?= Csrf::campo() ?>
                    <button class="boton peligro" type="submit">Cancelar mi reserva</button>
                </form>
            </div>
        <?php else: ?>
            <p class="detalle">Faltan menos de <?= e($negocio['aviso_min_horas']) ?> horas: para cambiar o cancelar, escribe directamente<?= $negocio['telefono'] ? ' al ' . e($negocio['telefono']) : '' ?>.</p>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($tarjeta && $reserva['asistencia'] === 'asistio'): ?>
        <p class="aviso aviso-ok">Tienes <?= e($tarjeta['sellos']) ?> de <?= e($negocio['sellos_meta']) ?> sellos en tu tarjeta de cliente. <a href="/tarjeta/<?= e($tarjeta['codigo']) ?>">Ver mi tarjeta</a></p>
    <?php endif; ?>
    <p><a href="/<?= e($pro['slug']) ?>">Reservar otra hora</a></p>
</section>
