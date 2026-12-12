<?php use App\Csrf; ?>
<form method="post" action="/panel/reservas/<?= e($r['id']) ?>/asistencia" class="asistencia">
    <?= Csrf::campo() ?>
    <input type="hidden" name="volver" value="<?= e($volver) ?>">
    <?php if ($r['asistencia'] !== 'asistio'): ?>
        <button class="boton pequeno" type="submit" name="valor" value="asistio">Vino</button>
    <?php endif; ?>
    <?php if ($r['asistencia'] !== 'no_asistio'): ?>
        <button class="boton secundario pequeno" type="submit" name="valor" value="no_asistio">No vino</button>
    <?php endif; ?>
</form>
