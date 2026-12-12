<?php
use App\Ajustes;
use App\Csrf;

$porDia = [];
foreach ($reservas as $r) {
    $porDia[substr($r['inicio'], 0, 10)][] = $r;
}
?>
<div class="encabezado">
    <h1>Próximas reservas</h1>
    <a href="<?= $verCanceladas ? '/panel' : '/panel?canceladas=1' ?>"><?= $verCanceladas ? 'Ocultar canceladas' : 'Ver también canceladas' ?></a>
</div>
<?php if (!$reservas): ?>
    <p>No hay reservas próximas. Comparte el enlace de tu página para que te reserven.</p>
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
                    <br><?= e($r['cliente_nombre']) ?>
                    <span class="detalle">
                        · <a href="mailto:<?= e($r['cliente_correo']) ?>"><?= e($r['cliente_correo']) ?></a>
                        <?= $r['cliente_telefono'] ? '· ' . e($r['cliente_telefono']) : '' ?>
                    </span>
                    <?php if ($r['comentario']): ?><br><span class="detalle">“<?= e($r['comentario']) ?>”</span><?php endif; ?>
                </div>
                <?php if ($r['estado'] === 'confirmada'): ?>
                    <form method="post" action="/panel/reservas/<?= e($r['id']) ?>/cancelar">
                        <?= Csrf::campo() ?>
                        <button class="boton peligro pequeno" type="submit">Cancelar</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endforeach; ?>
