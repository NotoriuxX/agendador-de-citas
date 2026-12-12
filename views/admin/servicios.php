<?php use App\Csrf; $f = $editar ?? []; ?>
<h1>Servicios</h1>
<table class="tabla">
    <thead><tr><th>Servicio</th><th>Duración</th><th>Precio</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($servicios as $s): ?>
        <tr>
            <td><?= e($s['nombre']) ?></td>
            <td><?= e(duracion((int) $s['duracion_min'])) ?></td>
            <td><?= e(pesos((int) $s['precio'])) ?></td>
            <td><?= $s['activo'] ? 'Publicado' : 'Oculto' ?></td>
            <td><a href="/panel/servicios?editar=<?= e($s['id']) ?>">Editar</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<section class="tarjeta estrecha">
    <h2><?= !empty($f['id']) ? 'Editar servicio' : 'Nuevo servicio' ?></h2>
    <?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
    <form method="post" action="/panel/servicios" class="formulario">
        <?= Csrf::campo() ?>
        <input type="hidden" name="id" value="<?= e($f['id'] ?? 0) ?>">
        <label>Nombre <input name="nombre" required maxlength="150" value="<?= e($f['nombre'] ?? '') ?>"></label>
        <label>Descripción <textarea name="descripcion" rows="2"><?= e($f['descripcion'] ?? '') ?></textarea></label>
        <label>Duración en minutos <input type="number" name="duracion_min" min="5" max="600" required value="<?= e($f['duracion_min'] ?? 60) ?>"></label>
        <label>Precio en pesos <input type="number" name="precio" min="0" value="<?= e($f['precio'] ?? 0) ?>"></label>
        <label>Orden en la lista <input type="number" name="orden" value="<?= e($f['orden'] ?? 0) ?>"></label>
        <label class="casilla"><input type="checkbox" name="activo" value="1" <?= ($f['activo'] ?? 1) ? 'checked' : '' ?>> Publicado en la página</label>
        <button class="boton" type="submit">Guardar</button>
        <?php if (!empty($f['id'])): ?><a href="/panel/servicios">Cancelar edición</a><?php endif; ?>
    </form>
</section>
