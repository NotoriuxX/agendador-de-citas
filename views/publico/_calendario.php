<h2>1. Elige el día</h2>
<?php if (!array_filter($dias)): ?>
    <p class="aviso aviso-error">No quedan horas disponibles en los próximos días. Vuelve a revisar más adelante.</p>
<?php else: ?>
    <div class="dias">
        <?php foreach ($dias as $f => $hayHoras): ?>
            <?php if (!$hayHoras) continue; ?>
            <a class="dia<?= $f === $fecha ? ' activo' : '' ?>" href="<?= e($urlDia($f)) ?>"><?= e(fecha_larga($f)) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if ($fecha): ?>
        <h2>2. Elige la hora del <?= e(fecha_larga($fecha)) ?></h2>
        <?php if (!$horas): ?>
            <p>Ese día ya no tiene horas libres.</p>
        <?php elseif (!empty($formHora)): ?>
            <form method="post" action="<?= e($formHora) ?>" class="horas">
                <?= App\Csrf::campo() ?>
                <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
                <?php foreach ($horas as $h): ?>
                    <button class="hora" type="submit" name="hora" value="<?= e($h) ?>"><?= e($h) ?></button>
                <?php endforeach; ?>
            </form>
        <?php else: ?>
            <div class="horas">
                <?php foreach ($horas as $h): ?>
                    <a class="hora" href="<?= e($urlHora($h)) ?>"><?= e($h) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
