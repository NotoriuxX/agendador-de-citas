<?php
/** Resumen lateral de la reserva, como el que muestran Fresha o AgendaPro antes de confirmar. */
use App\Imagenes;

$a = $negocio;
$foto = Imagenes::url((int) ($pro['id'] ?? 0), (string) $a['foto']);
$precio = (int) $servicio['precio'];
$final = $precioFinal ?? $precio;
?>
<aside class="tarjeta resumen-reserva">
    <div class="resumen-pro">
        <span class="avatar"><?php if ($foto): ?><img src="<?= e($foto) ?>" alt=""><?php else: ?><?= e(inicial($a['profesional_nombre'] ?: $a['negocio_nombre'])) ?><?php endif; ?></span>
        <div><strong><?= e($a['negocio_nombre']) ?></strong><?php if ($a['zona']): ?><p class="detalle"><?= e($a['zona']) ?></p><?php endif; ?></div>
    </div>
    <dl class="resumen-filas">
        <div><dt>Servicio</dt><dd><?= e($servicio['nombre']) ?></dd></div>
        <?php if ($a['mostrar_duracion'] === '1'): ?><div><dt>Duración</dt><dd><?= e(duracion((int) $servicio['duracion_min'])) ?></dd></div><?php endif; ?>
        <?php if (!empty($fecha)): ?><div><dt>Día</dt><dd><?= e(ucfirst(fecha_larga($fecha))) ?></dd></div><?php endif; ?>
        <?php if (!empty($hora)): ?><div><dt>Hora</dt><dd><?= e($hora) ?></dd></div><?php endif; ?>
        <?php if (!empty($descuentoNombre)): ?><div><dt>Descuento</dt><dd><?= e($descuentoNombre) ?></dd></div><?php endif; ?>
        <?php if ($a['mostrar_precios'] === '1' && $precio > 0): ?>
            <div class="resumen-total"><dt>Total</dt><dd><?php if ($final < $precio): ?><span class="precio-antes"><?= e(pesos($precio)) ?></span><?php endif; ?><?= e(pesos($final)) ?></dd></div>
        <?php endif; ?>
    </dl>
    <?php if (!empty($notaResumen)): ?><p class="detalle"><?= e($notaResumen) ?></p><?php endif; ?>
</aside>
