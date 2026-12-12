<?php
use App\Imagenes;
use App\TarjetaSvg;

$a = $negocio;
$uid = (int) $pro['id'];
$meta = max(2, (int) $a['sellos_meta']);
$sellos = min($meta, (int) $tarjeta['sellos']);
$nombre = explode(' ', trim($tarjeta['cliente_nombre']))[0];
$siguiente = TarjetaSvg::siguientePremio($a, $sellos);
$svg = TarjetaSvg::render($a, ['nombre' => $tarjeta['cliente_nombre'], 'sellos' => $sellos, 'canjes' => $tarjeta['canjes']], [
    'logo' => Imagenes::url($uid, (string) $a['logo']),
    'imagen' => Imagenes::url($uid, (string) $a['tarjeta_imagen']),
    'animar' => true,
]);
?>
<section class="pagina-tarjeta">
    <p class="tc-saludo">Hola, <?= e($nombre) ?></p>
    <div class="tarjeta-real"><?= $svg ?></div>
    <div class="tc-progreso">
        <p class="tc-cuenta"><strong><?= e($sellos) ?></strong> de <?= e($meta) ?> sellos</p>
        <progress max="<?= e($meta) ?>" value="<?= e($sellos) ?>"><?= e($sellos) ?> de <?= e($meta) ?></progress>
        <p class="detalle">
            <?php if ($sellos >= $meta): ?>
                ¡Completaste tu tarjeta! En tu próxima visita recibes: <strong><?= e($a['premio']) ?></strong>.
            <?php elseif ($siguiente): ?>
                <?php [$n, $texto] = $siguiente; $faltan = $n - $sellos; ?>
                <?= $faltan === 1 ? 'En tu próxima visita ganas' : 'Te faltan ' . e($faltan) . ' visitas para ganar' ?>: <strong><?= e($texto) ?></strong>.
            <?php endif; ?>
        </p>
    </div>
    <p class="centrada"><a class="boton" href="/<?= e($pro['slug']) ?>">Reservar otra hora</a></p>
</section>
