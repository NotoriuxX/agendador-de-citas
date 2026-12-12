<?php
use App\Calendario;
use App\Campos;
use App\Csrf;
use App\Reservas;

$a = $negocio;
$cancelada = $reserva['estado'] === 'cancelada';
$pasada = $reserva['inicio'] <= $ahora->format('Y-m-d H:i:s');
$modificable = $a['permitir_cambios'] === '1' && Reservas::modificable($reserva, $ahora);
$puedeCambiar = $modificable && Reservas::puedeCambiarHora($reserva, $ahora);
$respuestas = Campos::leer($reserva['respuestas'] ?? null);
$precio = (int) ($reserva['precio_final'] ?? 0);
?>
<?php if (!$cancelada && !$pasada): ?><?= App\Vista::render('publico/_pasos', ['paso' => 4]) ?><?php endif; ?>
<section class="tarjeta confirmado">
    <span class="confirmado-icono<?= $cancelada ? ' cancelado' : '' ?>"><?= icono($cancelada ? 'basura' : 'check') ?></span>
    <h1><?= $cancelada ? 'Reserva cancelada' : ($pasada ? 'Tu reserva' : '¡Listo, tu hora está reservada!') ?></h1>
    <?php if (!$cancelada && !$pasada): ?>
        <p class="detalle">Te enviamos la confirmación a tu correo y un recordatorio <?= e($a['recordatorio_horas']) ?> horas antes.</p>
    <?php endif; ?>
    <dl class="resumen-filas">
        <div><dt>Servicio</dt><dd><?= e($reserva['servicio_nombre']) ?></dd></div>
        <div><dt>Con</dt><dd><?= e($a['profesional_nombre'] ?: $a['negocio_nombre']) ?></dd></div>
        <div><dt>Día</dt><dd><?= e(ucfirst(fecha_larga($reserva['inicio']))) ?></dd></div>
        <div><dt>Hora</dt><dd><?= e(hora($reserva['inicio'])) ?> a <?= e(hora($reserva['fin'])) ?></dd></div>
        <div><dt>A nombre de</dt><dd><?= e($reserva['nombre_reserva']) ?></dd></div>
        <?php if ($a['direccion']): ?><div><dt>Dirección</dt><dd><?= e($a['direccion']) ?></dd></div><?php endif; ?>
        <?php if (!empty($reserva['descuento'])): ?><div><dt>Descuento</dt><dd><?= e($reserva['descuento']) ?></dd></div><?php endif; ?>
        <?php if ($a['mostrar_precios'] === '1' && $precio > 0): ?><div class="resumen-total"><dt>Total a pagar en el local</dt><dd><?= e(pesos($precio)) ?></dd></div><?php endif; ?>
    </dl>
    <?php if ($respuestas): ?>
        <details class="respuestas-cliente"><summary>Tus respuestas</summary>
            <dl class="resumen-filas"><?php foreach ($respuestas as $r): ?><div><dt><?= e($r['etiqueta']) ?></dt><dd><?= e($r['valor']) ?></dd></div><?php endforeach; ?></dl>
        </details>
    <?php endif; ?>
    <?php if (!$cancelada && !$pasada && $a['mensaje_confirmacion']): ?>
        <div class="nota-pro"><?= icono('chat') ?><div><strong>Mensaje de <?= e($a['profesional_nombre'] ?: $a['negocio_nombre']) ?></strong><p><?= nl2br(e($a['mensaje_confirmacion'])) ?></p></div></div>
    <?php endif; ?>
    <?php if (!$cancelada && !$pasada): ?>
        <div class="acciones">
            <a class="boton" href="<?= e(Calendario::enlaceGoogle($reserva)) ?>" target="_blank" rel="noopener"><?= icono('calendario') ?> Agregar a Google Calendar</a>
            <a class="boton secundario" href="/reserva/<?= e($reserva['codigo']) ?>.ics">Descargar .ics</a>
        </div>
        <p class="detalle">Guarda este enlace: con él puedes ver tu hora<?= $a['permitir_cambios'] === '1' ? ', cambiarla o cancelarla' : '' ?>.</p>
        <?php if ($modificable): ?>
            <div class="acciones">
                <?php if ($puedeCambiar): ?><a class="boton secundario" href="/reserva/<?= e($reserva['codigo']) ?>/cambiar">Cambiar fecha u hora</a><?php endif; ?>
                <form method="post" action="/reserva/<?= e($reserva['codigo']) ?>" class="en-linea">
                    <?= Csrf::campo() ?>
                    <button class="boton peligro" type="submit" data-confirmar="¿Seguro que quieres cancelar tu hora?">Cancelar mi reserva</button>
                </form>
            </div>
        <?php else: ?>
            <p class="detalle">Para cambiar o cancelar, escribe directamente<?= $a['whatsapp'] ? ' por WhatsApp al ' . e($a['whatsapp']) : ($a['telefono'] ? ' al ' . e($a['telefono']) : '') ?>.</p>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($tarjeta && $a['tarjeta_activa'] === '1'): ?>
        <a class="enlace-tarjeta" href="/tarjeta/<?= e($tarjeta['codigo']) ?>"><span class="mini-tarjeta"><?= e(App\Apariencia::ICONOS[$a['tarjeta_icono']] ?? '★') ?></span><span>Tienes <?= e($tarjeta['sellos']) ?> de <?= e($a['sellos_meta']) ?> sellos en tu <?= e(mb_strtolower($a['tarjeta_titulo'])) ?></span><?= icono('flecha') ?></a>
    <?php endif; ?>
    <p><a href="/<?= e($pro['slug']) ?>">Reservar otra hora</a></p>
</section>
