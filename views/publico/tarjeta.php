<?php
$meta = max(1, (int) $negocio['sellos_meta']);
$sellos = (int) $tarjeta['sellos'];
$completa = $sellos >= $meta;
$nombre = explode(' ', trim($tarjeta['cliente_nombre']))[0];
?>
<section class="tarjeta-cliente estrecha">
    <p class="tc-negocio"><?= e($negocio['negocio_nombre']) ?></p>
    <h1>Tarjeta de <?= e($nombre) ?></h1>
    <div class="sellos" role="img" aria-label="<?= e($sellos) ?> de <?= e($meta) ?> sellos">
        <?php for ($i = 1; $i <= $meta; $i++): ?>
            <span class="sello<?= $i <= $sellos ? ' lleno' : '' ?>"><?= $i <= $sellos ? '★' : e($i) ?></span>
        <?php endfor; ?>
    </div>
    <p class="tc-premio">
        <?php if ($completa): ?>
            ¡Completaste tu tarjeta! En tu próxima visita recibes: <strong><?= e($negocio['premio']) ?></strong>.
        <?php else: ?>
            Te faltan <?= e($meta - $sellos) ?> visitas para ganar: <strong><?= e($negocio['premio']) ?></strong>.
        <?php endif; ?>
    </p>
    <?php if ((int) $tarjeta['canjes'] > 0): ?>
        <p class="detalle">Premios recibidos: <?= e($tarjeta['canjes']) ?></p>
    <?php endif; ?>
    <p class="detalle">Cada vez que asistes a tu hora se suma un sello.</p>
</section>
<p><a class="boton" href="/<?= e($pro['slug']) ?>">Reservar otra hora</a></p>
