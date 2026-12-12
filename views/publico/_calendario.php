<?php
/**
 * Selector de día y hora. Los días van en una fila de botones (como en Booksy) y las horas
 * agrupadas en mañana, tarde y noche.
 */
$grupos = ['Mañana' => [], 'Tarde' => [], 'Noche' => []];
foreach ($horas as $h) {
    $grupos[$h < '12:00' ? 'Mañana' : ($h < '18:00' ? 'Tarde' : 'Noche')][] = $h;
}
?>
<?php if (!array_filter($dias)): ?>
    <p class="aviso aviso-alerta">No quedan horas disponibles en los próximos días. Vuelve a revisar más adelante.</p>
<?php else: ?>
    <h2>Elige el día</h2>
    <div class="dias" role="list">
        <?php foreach ($dias as $f => $hayHoras): ?>
            <?php if (!$hayHoras) continue; ?>
            <a role="listitem" class="dia<?= $f === $fecha ? ' activo' : '' ?>" href="<?= e($urlDia($f)) ?>"<?= $f === $fecha ? ' aria-current="date"' : '' ?>>
                <small><?= e(dia_corto($f)) ?></small><strong><?= e((int) substr($f, 8, 2)) ?></strong><small><?= e(mes_corto($f)) ?></small>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if ($fecha): ?>
        <h2>Horas libres el <?= e(fecha_larga($fecha)) ?></h2>
        <?php if (!$horas): ?>
            <p>Ese día ya no tiene horas libres.</p>
        <?php else: ?>
            <?php if (!empty($formHora)): ?>
                <form method="post" action="<?= e($formHora) ?>">
                    <?= App\Csrf::campo() ?>
                    <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
            <?php endif; ?>
            <?php foreach ($grupos as $nombre => $lista): ?>
                <?php if (!$lista) continue; ?>
                <div class="bloque-horas">
                    <h3><?= e($nombre) ?></h3>
                    <div class="horas">
                        <?php foreach ($lista as $h): ?>
                            <?php if (!empty($formHora)): ?>
                                <button class="hora" type="submit" name="hora" value="<?= e($h) ?>"><?= e($h) ?></button>
                            <?php else: ?>
                                <a class="hora" href="<?= e($urlHora($h)) ?>"><?= e($h) ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!empty($formHora)): ?></form><?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
