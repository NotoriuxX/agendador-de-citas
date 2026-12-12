<?php
use App\Csrf;
use App\Disponibilidad;

$porDia = [];
foreach ($horario as $t) {
    $porDia[(int) $t['dia_semana']][] = $t;
}
?>
<div class="encabezado"><div><h1>Horario</h1><p class="detalle">Cuándo atiendes y con cuánta anticipación te pueden reservar.</p></div></div>
<?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
<form method="post" action="/panel/horario" class="tarjeta formulario">
    <?= Csrf::campo() ?>
    <input type="hidden" name="accion" value="horario">
    <p class="detalle">Deja un día vacío si no atiendes. Puedes poner dos tramos para separar la mañana y la tarde.</p>
    <?php foreach (Disponibilidad::DIAS as $n => $nombre): ?>
        <fieldset class="dia-horario">
            <legend><?= e($nombre) ?></legend>
            <?php for ($i = 0; $i < 2; $i++): $t = $porDia[$n][$i] ?? null; ?>
                <label>Desde <input type="time" name="tramos[<?= $n ?>][<?= $i ?>][inicio]" value="<?= e($t['hora_inicio'] ?? '') ?>"></label>
                <label>Hasta <input type="time" name="tramos[<?= $n ?>][<?= $i ?>][fin]" value="<?= e($t['hora_fin'] ?? '') ?>"></label>
            <?php endfor; ?>
        </fieldset>
    <?php endforeach; ?>
    <h2>Reglas para reservar</h2>
    <div class="en-fila">
    <label>Ofrecer una hora cada (minutos) <input type="number" name="paso_min" min="5" max="240" value="<?= e($negocio['paso_min']) ?>"></label>
    <label>Aviso mínimo para reservar o cancelar (horas) <input type="number" name="aviso_min_horas" min="0" max="168" value="<?= e($negocio['aviso_min_horas']) ?>"></label>
    <label>Se puede reservar hasta (días hacia adelante) <input type="number" name="dias_max_adelante" min="1" max="365" value="<?= e($negocio['dias_max_adelante']) ?>"></label>
    </div>
    <button class="boton" type="submit">Guardar horario</button>
</form>

<h2>Días bloqueados</h2>
<p class="detalle">Feriados, vacaciones o días que no atiendes.</p>
<ul class="lista sin-viñetas">
    <?php foreach ($bloqueados as $b): ?>
        <li class="tarjeta fila">
            <span><?= e(ucfirst(fecha_larga($b['fecha']))) ?><?= $b['motivo'] ? ' · ' . e($b['motivo']) : '' ?></span>
            <form method="post" action="/panel/horario">
                <?= Csrf::campo() ?>
                <input type="hidden" name="accion" value="desbloquear">
                <input type="hidden" name="fecha" value="<?= e($b['fecha']) ?>">
                <button class="boton secundario pequeno" type="submit">Desbloquear</button>
            </form>
        </li>
    <?php endforeach; ?>
</ul>
<form method="post" action="/panel/horario" class="tarjeta formulario en-fila">
    <?= Csrf::campo() ?>
    <input type="hidden" name="accion" value="bloquear">
    <label>Fecha <input type="date" name="fecha" required></label>
    <label>Motivo <input name="motivo" maxlength="255" placeholder="Feriado"></label>
    <button class="boton" type="submit">Bloquear día</button>
</form>
