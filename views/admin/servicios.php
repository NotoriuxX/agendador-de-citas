<?php use App\Csrf; $f = $editar ?? []; ?>
<div class="encabezado">
    <div><h1>Servicios</h1><p class="detalle">Lo que tus clientes pueden reservar, con su duración y precio.</p></div>
</div>
<div class="columnas-panel">
    <section>
        <?php if (!$servicios): ?><div class="tarjeta vacio"><p>Agrega tu primer servicio para que aparezca en tu página.</p></div><?php endif; ?>
        <?php foreach ($servicios as $s): ?>
            <div class="servicio<?= $s['activo'] ? '' : ' apagado' ?>">
                <div>
                    <h3><?= e($s['nombre']) ?> <?php if (!$s['activo']): ?><span class="etiqueta">Oculto</span><?php endif; ?></h3>
                    <?php if ($s['descripcion']): ?><p><?= e($s['descripcion']) ?></p><?php endif; ?>
                    <div class="servicio-meta"><span><?= icono('reloj') ?> <?= e(duracion((int) $s['duracion_min'])) ?></span><strong><?= e(pesos((int) $s['precio'])) ?></strong></div>
                </div>
                <a class="boton secundario pequeno" href="/panel/servicios?editar=<?= e($s['id']) ?>">Editar</a>
            </div>
        <?php endforeach; ?>
    </section>
    <section class="tarjeta">
        <h2><?= !empty($f['id']) ? 'Editar servicio' : 'Nuevo servicio' ?></h2>
        <?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
        <form method="post" action="/panel/servicios" class="formulario">
            <?= Csrf::campo() ?>
            <input type="hidden" name="id" value="<?= e($f['id'] ?? 0) ?>">
            <label>Nombre <input name="nombre" required maxlength="150" value="<?= e($f['nombre'] ?? '') ?>"></label>
            <label>Descripción <span class="opcional">(opcional)</span> <textarea name="descripcion" rows="2"><?= e($f['descripcion'] ?? '') ?></textarea></label>
            <div class="en-fila">
                <label>Duración (min) <input type="number" name="duracion_min" min="5" max="600" required value="<?= e($f['duracion_min'] ?? 60) ?>"></label>
                <label>Precio ($) <input type="number" name="precio" min="0" value="<?= e($f['precio'] ?? 0) ?>"></label>
                <label>Orden <input type="number" name="orden" value="<?= e($f['orden'] ?? 0) ?>"></label>
            </div>
            <label class="casilla"><input type="checkbox" name="activo" value="1" <?= ($f['activo'] ?? 1) ? 'checked' : '' ?>> Publicado en mi página</label>
            <div class="acciones">
                <button class="boton" type="submit">Guardar</button>
                <?php if (!empty($f['id'])): ?><a class="boton secundario" href="/panel/servicios">Cancelar</a><?php endif; ?>
            </div>
        </form>
    </section>
</div>
