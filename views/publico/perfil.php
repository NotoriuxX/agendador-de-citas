<?php $a = $negocio; ?>
<section class="perfil">
    <div class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($a['profesional_nombre'] ?: $a['negocio_nombre'], 0, 1))) ?></div>
    <div>
        <h1><?= e($a['negocio_nombre']) ?></h1>
        <?php if ($a['profesional_nombre'] || $a['profesion']): ?>
            <p class="subtitulo"><?= e(trim($a['profesional_nombre'] . ($a['profesion'] ? ' · ' . $a['profesion'] : ''))) ?></p>
        <?php endif; ?>
        <?php if ($a['descripcion']): ?><p><?= nl2br(e($a['descripcion'])) ?></p><?php endif; ?>
        <p class="datos">
            <?php if ($a['zona']): ?><span><?= e($a['zona']) ?></span><?php endif; ?>
            <?php if ($a['instagram']): ?><a href="https://instagram.com/<?= e(rawurlencode($a['instagram'])) ?>" rel="noopener">@<?= e($a['instagram']) ?></a><?php endif; ?>
        </p>
    </div>
</section>

<h2>Servicios</h2>
<?php if (!$servicios): ?>
    <p>Todavía no hay servicios publicados.</p>
<?php else: ?>
    <ul class="servicios">
        <?php foreach ($servicios as $s): ?>
            <li class="tarjeta servicio">
                <div>
                    <h3><?= e($s['nombre']) ?></h3>
                    <?php if ($s['descripcion']): ?><p><?= e($s['descripcion']) ?></p><?php endif; ?>
                    <p class="detalle"><?= e(duracion((int) $s['duracion_min'])) ?><?= $s['precio'] ? ' · ' . e(pesos((int) $s['precio'])) : '' ?></p>
                </div>
                <a class="boton" href="<?= e(url('/' . $pro['slug'] . '/reservar', ['servicio' => $s['id']])) ?>">Reservar</a>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="detalle">Desde tu primera visita recibes una tarjeta de cliente: con <?= e($a['sellos_meta']) ?> sellos ganas <?= e(mb_strtolower($a['premio'])) ?>.</p>
<?php endif; ?>
