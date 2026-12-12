<?php
use App\Config;

$porDia = [];
foreach ($reservas as $r) {
    $porDia[substr($r['inicio'], 0, 10)][] = $r;
}
$ahoraTxt = $ahora->format('Y-m-d H:i:s');
$hoy = $ahora->format('Y-m-d');
$manana = $ahora->modify('+1 day')->format('Y-m-d');
$enlace = rtrim((string) Config::get('APP_URL', 'http://localhost:8000'), '/') . '/' . $usuario['slug'];
$nombre = explode(' ', trim($negocio['profesional_nombre'] ?: $negocio['negocio_nombre']))[0];
?>
<div class="encabezado">
    <div>
        <h1>Hola, <?= e($nombre) ?></h1>
        <p class="detalle"><?= e(ucfirst(fecha_larga($hoy))) ?></p>
    </div>
    <div class="copiar">
        <input class="copiable" readonly value="<?= e($enlace) ?>" aria-label="Enlace de tu página" id="enlace-pagina">
        <button class="boton secundario" type="button" data-copiar="enlace-pagina"><?= icono('copiar') ?> Copiar enlace</button>
    </div>
</div>

<div class="cifras">
    <div class="cifra"><span><?= icono('calendario') ?> Hoy</span><strong><?= e($resumen['hoy']) ?></strong></div>
    <div class="cifra"><span><?= icono('reloj') ?> Esta semana</span><strong><?= e($resumen['semana']) ?></strong></div>
    <div class="cifra"><span><?= icono('dinero') ?> Ingresos de la semana</span><strong><?= e(pesos($resumen['monto_semana'])) ?></strong></div>
    <div class="cifra"><span><?= icono('personas') ?> Clientes</span><strong><?= e($resumen['clientes']) ?></strong></div>
    <?php if ($negocio['tarjeta_activa'] === '1'): ?><div class="cifra"><span><?= icono('tarjeta') ?> Tarjetas entregadas</span><strong><?= e($resumen['tarjetas']) ?></strong></div><?php endif; ?>
</div>

<?php if ($porMarcar): ?>
    <section class="agenda-dia">
        <div class="seccion-titulo"><h2>¿Vinieron?</h2></div>
        <p class="detalle"><?= $negocio['tarjeta_activa'] === '1' ? 'Marca la asistencia: en su primera visita cada cliente recibe su tarjeta, y cada visita suma un sello.' : 'Marca la asistencia para llevar el historial de cada cliente.' ?></p>
        <?php foreach ($porMarcar as $r): ?>
            <p class="detalle"><?= e(ucfirst(fecha_larga($r['inicio']))) ?></p>
            <?= App\Vista::render('admin/_cita', ['r' => $r, 'porMarcar' => true]) ?>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<div class="encabezado">
    <h2>Próximas reservas</h2>
    <a href="<?= $verCanceladas ? '/panel' : '/panel?canceladas=1' ?>"><?= $verCanceladas ? 'Ocultar canceladas' : 'Ver también canceladas' ?></a>
</div>
<?php if (!$reservas): ?>
    <div class="tarjeta vacio">
        <p><strong>No tienes reservas próximas.</strong></p>
        <p class="detalle">Comparte el enlace de tu página en Instagram o WhatsApp para que te reserven.</p>
    </div>
<?php endif; ?>
<?php foreach ($porDia as $dia => $lista): ?>
    <section class="agenda-dia">
        <h2><?= $dia === $hoy ? 'Hoy' : ($dia === $manana ? 'Mañana' : e(ucfirst(fecha_larga($dia)))) ?> · <?= e(count($lista)) ?> <?= count($lista) === 1 ? 'reserva' : 'reservas' ?></h2>
        <?php foreach ($lista as $r): ?>
            <?= App\Vista::render('admin/_cita', ['r' => $r, 'futura' => $r['inicio'] > $ahoraTxt]) ?>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
