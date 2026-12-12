<p><a href="/">← Servicios</a></p>
<h1><?= e($servicio['nombre']) ?></h1>
<p class="detalle"><?= e(duracion((int) $servicio['duracion_min'])) ?><?= $servicio['precio'] ? ' · ' . e(pesos((int) $servicio['precio'])) : '' ?></p>

<h2>1. Elige el día</h2>
<?php if (!array_filter($dias)): ?>
    <p class="aviso aviso-error">No quedan horas disponibles en los próximos días. Vuelve a revisar más adelante.</p>
<?php else: ?>
    <div class="dias">
        <?php foreach ($dias as $f => $hayHoras): ?>
            <?php if (!$hayHoras) continue; ?>
            <a class="dia<?= $f === $fecha ? ' activo' : '' ?>" href="<?= e(url('/reservar', ['servicio' => $servicio['id'], 'fecha' => $f])) ?>">
                <?= e(fecha_larga($f)) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($fecha): ?>
        <h2>2. Elige la hora del <?= e(fecha_larga($fecha)) ?></h2>
        <?php if (!$horas): ?>
            <p>Ese día ya no tiene horas libres.</p>
        <?php else: ?>
            <div class="horas">
                <?php foreach ($horas as $h): ?>
                    <a class="hora" href="<?= e(url('/reservar/datos', ['servicio' => $servicio['id'], 'fecha' => $fecha, 'hora' => $h])) ?>"><?= e($h) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
