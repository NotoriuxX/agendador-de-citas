<?php
use App\Apariencia;
use App\Descuentos;
use App\Disponibilidad;

$a = $negocio;
$porDia = [];
foreach ($horario as $t) {
    $porDia[(int) $t['dia_semana']][] = substr($t['hora_inicio'], 0, 5) . '–' . substr($t['hora_fin'], 0, 5);
}
$hoyN = (int) $ahora->format('N');
$icono = App\TarjetaSvg::icono((string) $a['tarjeta_icono']);
?>
<?= App\Vista::render('publico/_hero', ['negocio' => $a, 'pro' => $pro]) ?>

<div class="dos-columnas">
    <section id="servicios">
        <h2>Servicios</h2>
        <?php if (!$servicios): ?>
            <p class="tarjeta">Todavía no hay servicios publicados.</p>
        <?php else: ?>
            <ul class="servicios">
                <?php foreach ($servicios as $s): ?>
                    <?= App\Vista::render('publico/_servicio', [
                        's' => $s, 'a' => $a,
                        'descuentos' => Descuentos::visibles((int) $pro['id'], $s, $ahora->format('Y-m-d')),
                        'urlReservar' => url('/' . $pro['slug'] . '/reservar', ['servicio' => $s['id']]),
                    ]) ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <aside class="lado">
        <?php if ($a['descripcion']): ?>
            <section class="tarjeta">
                <h3><?= icono('personas') ?>Sobre <?= e($a['profesional_nombre'] ?: $a['negocio_nombre']) ?></h3>
                <p><?= nl2br(e($a['descripcion'])) ?></p>
            </section>
        <?php endif; ?>
        <?php if ($horario): ?>
            <section class="tarjeta">
                <h3><?= icono('reloj') ?>Horario de atención</h3>
                <ul class="horario-lista">
                    <?php foreach (Disponibilidad::DIAS as $n => $nombre): ?>
                        <li class="<?= $n === $hoyN ? 'hoy' : '' ?>">
                            <span><?= e($nombre) ?></span>
                            <span class="<?= empty($porDia[$n]) ? 'cerrado' : '' ?>"><?= e(!empty($porDia[$n]) ? implode(', ', $porDia[$n]) : 'Cerrado') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
        <?php if ($a['tarjeta_activa'] === '1'): ?>
            <section class="tarjeta promo-tarjeta">
                <span class="mini-tarjeta" aria-hidden="true"><?= $icono ?></span>
                <div>
                    <h3><?= e($a['tarjeta_titulo'] ?: 'Tarjeta de cliente') ?></h3>
                    <p class="detalle">Desde tu primera visita juntas sellos. Con <?= e($a['sellos_meta']) ?> ganas: <strong><?= e($a['premio']) ?></strong>.</p>
                </div>
            </section>
        <?php endif; ?>
        <?php if ($a['politicas']): ?>
            <section class="tarjeta">
                <h3><?= icono('escudo') ?>Antes de reservar</h3>
                <p class="detalle"><?= nl2br(e($a['politicas'])) ?></p>
            </section>
        <?php endif; ?>
        <?php if ($a['direccion'] && $a['zona']): ?>
            <section class="tarjeta">
                <h3><?= icono('ubicacion') ?>Dónde atiendo</h3>
                <p><?= e($a['direccion']) ?><br><span class="detalle"><?= e($a['zona']) ?></span></p>
            </section>
        <?php endif; ?>
    </aside>
</div>
