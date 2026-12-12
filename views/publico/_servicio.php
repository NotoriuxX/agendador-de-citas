<?php
/** Una fila de servicio en la página pública. Recibe $s, $a (ajustes), $descuentos, $urlReservar. */
use App\Descuentos;

$precio = (int) $s['precio'];
$mejor = null;
foreach ($descuentos as $d) {
    if ((int) $d['solo_primera'] === 1) {
        continue; // el precio tachado solo muestra los descuentos que sirven para todos
    }
    $final = Descuentos::precioCon($precio, $d);
    if ($mejor === null || $final < $mejor[1]) {
        $mejor = [$d, $final];
    }
}
?>
<li class="servicio">
    <div>
        <h3><?= e($s['nombre']) ?></h3>
        <?php if ($s['descripcion']): ?><p><?= e($s['descripcion']) ?></p><?php endif; ?>
        <div class="servicio-meta">
            <?php if ($a['mostrar_duracion'] === '1'): ?><span><?= icono('reloj') ?> <?= e(duracion((int) $s['duracion_min'])) ?></span><?php endif; ?>
            <?php if ($a['mostrar_precios'] === '1' && $precio > 0): ?>
                <?php if ($mejor && $mejor[1] < $precio): ?>
                    <span><span class="precio-antes"><?= e(pesos($precio)) ?></span><strong><?= e(pesos($mejor[1])) ?></strong></span>
                <?php else: ?>
                    <strong><?= e(pesos($precio)) ?></strong>
                <?php endif; ?>
            <?php endif; ?>
            <?php foreach ($descuentos as $d): ?>
                <span class="etiqueta acento"><?= icono('descuento') ?><?= e(Descuentos::etiqueta($d)) ?> <?= e($d['nombre']) ?><?= (int) $d['solo_primera'] ? ' (primera visita)' : '' ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <a class="boton" href="<?= e($urlReservar) ?>"><?= e($a['texto_boton'] ?: 'Reservar') ?></a>
</li>
