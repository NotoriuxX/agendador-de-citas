<?php
use App\Campos;
use App\Csrf;

$a = $ajustes;
$f = $editar ?? ['id' => 0, 'etiqueta' => '', 'tipo' => 'texto', 'opciones' => '', 'ayuda' => '', 'obligatorio' => 0, 'activo' => 1];
$etiquetasActuales = array_map(fn ($c) => mb_strtolower($c['etiqueta']), $campos);
?>
<div class="encabezado">
    <div><h1>Formulario de reserva</h1><p class="detalle">Qué le preguntas a tus clientes al reservar. Nombre y correo siempre se piden.</p></div>
</div>
<?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>

<div class="columnas-panel">
    <div>
        <form method="post" action="/panel/formulario" class="tarjeta formulario">
            <?= Csrf::campo() ?>
            <input type="hidden" name="accion" value="predeterminados">
            <h2>Campos que vienen por defecto</h2>
            <div class="pregunta"><div class="pregunta-texto"><strong>Nombre y apellido</strong><span class="detalle">Siempre obligatorio</span></div></div>
            <div class="pregunta"><div class="pregunta-texto"><strong>Correo</strong><span class="detalle">Siempre obligatorio: ahí llega la confirmación y el recordatorio</span></div></div>
            <?php foreach (['telefono' => 'Teléfono', 'comentario' => 'Comentario'] as $campo => $nombre): ?>
                <div class="pregunta">
                    <div class="pregunta-texto">
                        <label>Texto de la pregunta (<?= e(mb_strtolower($nombre)) ?>)<input name="etiqueta_<?= e($campo) ?>" maxlength="80" value="<?= e($a['etiqueta_' . $campo]) ?>"></label>
                    </div>
                    <label>Cómo se pide
                        <select name="campo_<?= e($campo) ?>">
                            <?php foreach (Campos::MODOS as $k => $n): ?><option value="<?= e($k) ?>"<?= $a['campo_' . $campo] === $k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                </div>
            <?php endforeach; ?>
            <button class="boton secundario" type="submit">Guardar campos por defecto</button>
        </form>

        <section class="tarjeta">
            <div class="seccion-titulo"><h2>Tus preguntas</h2><span class="detalle"><?= e(count($campos)) ?> de <?= e(Campos::MAX) ?></span></div>
            <?php if (!$campos): ?><p class="detalle">Todavía no agregas preguntas propias. Usa una sugerida o crea la tuya.</p><?php endif; ?>
            <?php foreach ($campos as $i => $c): ?>
                <div class="pregunta">
                    <div class="pregunta-texto">
                        <strong><?= e($c['etiqueta']) ?></strong>
                        <span class="detalle"><?= e(Campos::TIPOS[$c['tipo']] ?? $c['tipo']) ?><?= (int) $c['obligatorio'] ? ' · obligatoria' : ' · opcional' ?><?= $c['lista_opciones'] ? ' · ' . e(implode(', ', $c['lista_opciones'])) : '' ?></span>
                        <?php if (!(int) $c['activo']): ?><span class="etiqueta">Pausada</span><?php endif; ?>
                    </div>
                    <div class="pregunta-botones">
                        <form method="post" action="/panel/formulario"><?= Csrf::campo() ?><input type="hidden" name="accion" value="subir"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="icono-boton" type="submit" title="Subir"<?= $i === 0 ? ' disabled' : '' ?>><?= icono('arriba') ?><span class="oculto-visual">Subir</span></button></form>
                        <form method="post" action="/panel/formulario"><?= Csrf::campo() ?><input type="hidden" name="accion" value="bajar"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="icono-boton" type="submit" title="Bajar"<?= $i === count($campos) - 1 ? ' disabled' : '' ?>><?= icono('abajo') ?><span class="oculto-visual">Bajar</span></button></form>
                        <a class="icono-boton" href="/panel/formulario?editar=<?= e($c['id']) ?>" title="Editar"><?= icono('formulario') ?><span class="oculto-visual">Editar</span></a>
                        <form method="post" action="/panel/formulario"><?= Csrf::campo() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="icono-boton peligro" type="submit" title="Eliminar" data-confirmar="¿Eliminar esta pregunta? Las respuestas que ya recibiste se conservan."><?= icono('basura') ?><span class="oculto-visual">Eliminar</span></button></form>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    </div>

    <div class="lado">
        <form method="post" action="/panel/formulario" class="tarjeta formulario">
            <?= Csrf::campo() ?>
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id" value="<?= e($f['id']) ?>">
            <h3><?= icono('mas') ?> <?= $f['id'] ? 'Editar pregunta' : 'Nueva pregunta' ?></h3>
            <label>Pregunta <input name="etiqueta" required maxlength="150" value="<?= e($f['etiqueta']) ?>" placeholder="¿Tienes alguna alergia?"></label>
            <label>Tipo de respuesta
                <select name="tipo">
                    <?php foreach (Campos::TIPOS as $k => $n): ?><option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Opciones <span class="opcional">(una por línea, para listas y opciones)</span><textarea name="opciones" rows="3" maxlength="3000"><?= e($f['opciones']) ?></textarea></label>
            <label>Texto de ayuda <span class="opcional">(opcional)</span><input name="ayuda" maxlength="255" value="<?= e($f['ayuda']) ?>"></label>
            <label class="casilla"><input type="checkbox" name="obligatorio" value="1"<?= (int) $f['obligatorio'] ? ' checked' : '' ?>> Obligatoria</label>
            <label class="casilla"><input type="checkbox" name="activo" value="1"<?= (int) $f['activo'] ? ' checked' : '' ?>> Mostrar en el formulario</label>
            <div class="acciones">
                <button class="boton" type="submit">Guardar pregunta</button>
                <?php if ($f['id']): ?><a class="boton secundario" href="/panel/formulario">Cancelar</a><?php endif; ?>
            </div>
        </form>
        <section class="tarjeta">
            <h3><?= icono('estrella') ?> Preguntas sugeridas</h3>
            <?php foreach (Campos::SUGERIDOS as $clave => $sug): ?>
                <?php if (in_array(mb_strtolower($sug[0]), $etiquetasActuales, true)) continue; ?>
                <form method="post" action="/panel/formulario" class="fila sugerida">
                    <?= Csrf::campo() ?>
                    <input type="hidden" name="accion" value="sugerido">
                    <input type="hidden" name="clave" value="<?= e($clave) ?>">
                    <span><?= e($sug[0]) ?></span>
                    <button class="boton suave pequeno" type="submit">Agregar</button>
                </form>
            <?php endforeach; ?>
        </section>
    </div>
</div>
