<?php
use App\Apariencia;
use App\Imagenes;

$a = $negocio;
$meta = max(1, (int) $a['sellos_meta']);
$sellos = (int) $tarjeta['sellos'];
$completa = $sellos >= $meta;
$nombre = explode(' ', trim($tarjeta['cliente_nombre']))[0];
$simbolo = Apariencia::ICONOS[$a['tarjeta_icono']] ?? '★';
$logo = Imagenes::url((int) $pro['id'], (string) $a['logo']);
$estilo = isset(Apariencia::ESTILOS_TARJETA[$a['tarjeta_estilo']]) ? $a['tarjeta_estilo'] : 'degradado';
?>
<section class="tarjeta-cliente estilo-<?= e($estilo) ?>">
    <div class="tc-cabeza">
        <?php if ($logo): ?><img class="tc-logo" src="<?= e($logo) ?>" alt="<?= e($a['negocio_nombre']) ?>"><?php else: ?><p class="tc-negocio"><?= e($a['negocio_nombre']) ?></p><?php endif; ?>
        <span class="tc-titulo"><?= e($a['tarjeta_titulo']) ?></span>
    </div>
    <h1><?= e($nombre) ?></h1>
    <div class="sellos" role="img" aria-label="<?= e($sellos) ?> de <?= e($meta) ?> sellos">
        <?php for ($i = 1; $i <= $meta; $i++): ?>
            <span class="sello<?= $i <= $sellos ? ' lleno' : '' ?>"><?= $i <= $sellos ? e($simbolo) : e($i) ?></span>
        <?php endfor; ?>
    </div>
    <p class="tc-premio">
        <?php if ($completa): ?>
            ¡Completaste tu tarjeta! En tu próxima visita recibes: <strong><?= e($a['premio']) ?></strong>.
        <?php else: ?>
            Te faltan <?= e($meta - $sellos) ?> visitas para ganar: <strong><?= e($a['premio']) ?></strong>.
        <?php endif; ?>
    </p>
    <p class="tc-pie"><?= e($a['tarjeta_mensaje']) ?><?php if ((int) $tarjeta['canjes'] > 0): ?> Premios recibidos: <?= e($tarjeta['canjes']) ?>.<?php endif; ?></p>
</section>
<p class="centrada acciones"><a class="boton" href="/<?= e($pro['slug']) ?>">Reservar otra hora</a></p>
