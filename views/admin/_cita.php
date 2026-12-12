<?php
use App\Campos;
use App\Csrf;

$respuestas = Campos::leer($r['respuestas'] ?? null);
$cancelada = $r['estado'] === 'cancelada';
?>
<article class="cita<?= $cancelada ? ' cancelada' : '' ?><?= !empty($porMarcar) ? ' por-marcar' : '' ?>">
    <div class="cita-hora"><?= e(hora($r['inicio'])) ?><small><?= e(hora($r['fin'])) ?></small></div>
    <div class="cita-cuerpo">
        <a href="/panel/clientes/<?= e($r['cliente_id']) ?>"><?= e($r['cliente_nombre']) ?></a>
        <span class="detalle"> · <?= e($r['servicio_nombre']) ?><?= (int) $r['precio_final'] > 0 ? ' · ' . e(pesos((int) $r['precio_final'])) : '' ?></span>
        <?php if ($cancelada): ?><span class="etiqueta peligro">Cancelada</span><?php endif; ?>
        <?php if ((int) $r['reprogramaciones'] > 0): ?><span class="etiqueta alerta">Cambió de hora</span><?php endif; ?>
        <?php if (!empty($r['descuento'])): ?><span class="etiqueta acento"><?= e($r['descuento']) ?></span><?php endif; ?>
        <div class="detalle">
            <a href="mailto:<?= e($r['cliente_correo']) ?>"><?= e($r['cliente_correo']) ?></a><?= $r['cliente_telefono'] ? ' · ' . e($r['cliente_telefono']) : '' ?>
        </div>
        <?php if ($r['comentario'] || $respuestas): ?>
            <dl class="respuestas">
                <?php if ($r['comentario']): ?><div><dt>Comentario</dt><dd><?= e($r['comentario']) ?></dd></div><?php endif; ?>
                <?php foreach ($respuestas as $x): ?><div><dt><?= e($x['etiqueta']) ?></dt><dd><?= e($x['valor']) ?></dd></div><?php endforeach; ?>
            </dl>
        <?php endif; ?>
    </div>
    <div>
        <?php if (!empty($porMarcar)): ?>
            <?= App\Vista::render('admin/_asistencia', ['r' => $r, 'volver' => '/panel']) ?>
        <?php elseif (!$cancelada && !empty($futura)): ?>
            <form method="post" action="/panel/reservas/<?= e($r['id']) ?>/cancelar">
                <?= Csrf::campo() ?>
                <button class="boton peligro-suave pequeno" type="submit" data-confirmar="¿Cancelar esta reserva? Se le avisará al cliente.">Cancelar</button>
            </form>
        <?php endif; ?>
    </div>
</article>
