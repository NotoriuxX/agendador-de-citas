<?php
use App\Csrf;
use App\Solicitudes;
?>
<div class="encabezado">
    <div><h1>Solicitudes de personalización</h1><p class="detalle">Lo que te piden los profesionales desde su panel. También te llega un aviso por correo.</p></div>
</div>
<?php if (!$solicitudes): ?>
    <div class="tarjeta vacio"><p>No hay solicitudes todavía.</p></div>
<?php endif; ?>
<?php foreach ($solicitudes as $s): ?>
    <article class="cita<?= $s['estado'] === 'pendiente' ? ' por-marcar' : ' cancelada' ?>">
        <div class="cita-hora"><?= e(date('d/m', strtotime($s['creado_en']))) ?><small><?= e(date('H:i', strtotime($s['creado_en']))) ?></small></div>
        <div class="cita-cuerpo">
            <strong><?= e($s['usuario_nombre']) ?></strong>
            <span class="detalle"> · <a href="/<?= e($s['usuario_slug']) ?>" target="_blank" rel="noopener">/<?= e($s['usuario_slug']) ?></a> · <?= e($s['usuario_correo']) ?></span>
            <span class="etiqueta acento"><?= e(Solicitudes::TIPOS[$s['tipo']] ?? $s['tipo']) ?></span>
            <p><?= nl2br(e($s['mensaje'])) ?></p>
        </div>
        <form method="post" action="/panel/solicitudes">
            <?= Csrf::campo() ?>
            <input type="hidden" name="id" value="<?= e($s['id']) ?>">
            <?php if ($s['estado'] === 'pendiente'): ?>
                <button class="boton pequeno" type="submit" name="estado" value="atendida">Marcar atendida</button>
            <?php else: ?>
                <button class="boton secundario pequeno" type="submit" name="estado" value="pendiente">Volver a pendiente</button>
            <?php endif; ?>
        </form>
    </article>
<?php endforeach; ?>
