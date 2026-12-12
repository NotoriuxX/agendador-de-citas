<?php
use App\Csrf;
use App\Vista;

$porDia = [];
foreach ($reservas as $r) {
    $porDia[substr($r['inicio'], 0, 10)][] = $r;
}
$ahoraTxt = $ahora->format('Y-m-d H:i:s');
?>
<?php if ($porMarcar): ?>
    <h1>¿Vinieron?</h1>
    <p class="detalle">Marca la asistencia. En su primera visita cada cliente recibe su tarjeta, y cada visita suma un sello.</p>
    <ul class="lista">
        <?php foreach ($porMarcar as $r): ?>
            <li class="tarjeta fila">
                <div>
                    <strong><?= e(ucfirst(fecha_larga($r['inicio']))) ?>, <?= e(hora($r['inicio'])) ?></strong> · <?= e($r['servicio_nombre']) ?><br>
                    <a href="/panel/clientes/<?= e($r['cliente_id']) ?>"><?= e($r['cliente_nombre']) ?></a>
                </div>
                <?= Vista::render('admin/_asistencia', ['r' => $r, 'volver' => '/panel']) ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="encabezado">
    <h1>Próximas reservas</h1>
    <a href="<?= $verCanceladas ? '/panel' : '/panel?canceladas=1' ?>"><?= $verCanceladas ? 'Ocultar canceladas' : 'Ver también canceladas' ?></a>
</div>
<?php if (!$reservas): ?>
    <p>No hay reservas próximas. Comparte el enlace de tu página para que te reserven: <a href="/<?= e($usuario['slug']) ?>">/<?= e($usuario['slug']) ?></a></p>
<?php endif; ?>
<?php foreach ($porDia as $dia => $lista): ?>
    <h2><?= e(ucfirst(fecha_larga($dia))) ?></h2>
    <ul class="lista">
        <?php foreach ($lista as $r): ?>
            <li class="tarjeta fila<?= $r['estado'] === 'cancelada' ? ' tachada' : '' ?>">
                <div>
                    <strong><?= e(hora($r['inicio'])) ?>–<?= e(hora($r['fin'])) ?></strong>
                    · <?= e($r['servicio_nombre']) ?>
                    <?= $r['estado'] === 'cancelada' ? '<span class="etiqueta">Cancelada</span>' : '' ?>
                    <?= (int) $r['reprogramaciones'] > 0 ? '<span class="etiqueta">Cambió de hora</span>' : '' ?>
                    <br><a href="/panel/clientes/<?= e($r['cliente_id']) ?>"><?= e($r['cliente_nombre']) ?></a>
                    <span class="detalle">
                        · <a href="mailto:<?= e($r['cliente_correo']) ?>"><?= e($r['cliente_correo']) ?></a>
                        <?= $r['cliente_telefono'] ? '· ' . e($r['cliente_telefono']) : '' ?>
                    </span>
                    <?php if ($r['comentario']): ?><br><span class="detalle">“<?= e($r['comentario']) ?>”</span><?php endif; ?>
                </div>
                <?php if ($r['estado'] === 'confirmada' && $r['inicio'] > $ahoraTxt): ?>
                    <form method="post" action="/panel/reservas/<?= e($r['id']) ?>/cancelar">
                        <?= Csrf::campo() ?>
                        <button class="boton peligro pequeno" type="submit">Cancelar</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endforeach; ?>
