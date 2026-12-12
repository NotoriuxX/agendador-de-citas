<?php
use App\Csrf;
use App\Descuentos;

$f = $editar ?? ['id' => 0, 'nombre' => '', 'tipo' => 'porcentaje', 'valor' => '', 'codigo' => '', 'servicio_id' => null, 'solo_primera' => 0, 'desde' => '', 'hasta' => '', 'activo' => 1];
?>
<div class="encabezado">
    <div><h1>Descuentos</h1><p class="detalle">Son opcionales: si no creas ninguno, tu página no muestra nada. Si a una reserva le sirven varios, se usa el que deja el precio más bajo; nunca se suman.</p></div>
</div>
<?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
<div class="columnas-panel">
    <section>
        <?php if (!$descuentos): ?>
            <div class="tarjeta vacio"><?= icono('regalo') ?><p><strong>No tienes descuentos.</strong></p><p class="detalle">Ideas: 10% en la primera visita, un código para tus seguidoras de Instagram o una promoción con fecha.</p></div>
        <?php endif; ?>
        <?php foreach ($descuentos as $d): ?>
            <div class="servicio<?= (int) $d['activo'] ? '' : ' apagado' ?>">
                <div>
                    <h3><?= e($d['nombre']) ?> <span class="etiqueta acento"><?= e(Descuentos::etiqueta($d)) ?></span><?= (int) $d['activo'] ? '' : ' <span class="etiqueta">Pausado</span>' ?></h3>
                    <div class="servicio-meta">
                        <span><?= $d['codigo'] !== '' ? 'Código <strong>' . e($d['codigo']) . '</strong>' : 'Se aplica solo' ?></span>
                        <span><?= $d['servicio_nombre'] ? 'Solo ' . e($d['servicio_nombre']) : 'Todos los servicios' ?></span>
                        <?php if ((int) $d['solo_primera']): ?><span>Solo primera visita</span><?php endif; ?>
                        <?php if ($d['desde'] || $d['hasta']): ?><span><?= $d['desde'] ? 'desde ' . e(date('d-m-Y', strtotime($d['desde']))) : '' ?> <?= $d['hasta'] ? 'hasta ' . e(date('d-m-Y', strtotime($d['hasta']))) : '' ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="pregunta-botones">
                    <a class="boton secundario pequeno" href="/panel/descuentos?editar=<?= e($d['id']) ?>">Editar</a>
                    <form method="post" action="/panel/descuentos"><?= Csrf::campo() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= e($d['id']) ?>"><button class="icono-boton peligro" type="submit" title="Eliminar" data-confirmar="¿Eliminar este descuento? Las reservas que ya lo usaron no cambian."><?= icono('basura') ?><span class="oculto-visual">Eliminar</span></button></form>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
    <form method="post" action="/panel/descuentos" class="tarjeta formulario">
        <?= Csrf::campo() ?>
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id" value="<?= e($f['id']) ?>">
        <h2><?= $f['id'] ? 'Editar descuento' : 'Nuevo descuento' ?></h2>
        <label>Nombre que ve el cliente <input name="nombre" required maxlength="150" value="<?= e($f['nombre']) ?>" placeholder="Bienvenida"></label>
        <div class="en-fila">
            <label>Tipo
                <select name="tipo"><?php foreach (Descuentos::TIPOS as $k => $n): ?><option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
            </label>
            <label>Valor <input name="valor" inputmode="numeric" required value="<?= e($f['valor']) ?>" placeholder="10"></label>
        </div>
        <label>Código <span class="opcional">(opcional: si lo dejas vacío se aplica solo)</span><input name="codigo" maxlength="20" class="codigo" value="<?= e($f['codigo']) ?>" placeholder="AMIGA10"></label>
        <label>Servicio
            <select name="servicio_id">
                <option value="0">Todos los servicios</option>
                <?php foreach ($servicios as $s): ?><option value="<?= e($s['id']) ?>"<?= (int) $f['servicio_id'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <div class="en-fila">
            <label>Desde <span class="opcional">(opcional)</span><input type="date" name="desde" value="<?= e($f['desde']) ?>"></label>
            <label>Hasta <span class="opcional">(opcional)</span><input type="date" name="hasta" value="<?= e($f['hasta']) ?>"></label>
        </div>
        <label class="casilla"><input type="checkbox" name="solo_primera" value="1"<?= (int) $f['solo_primera'] ? ' checked' : '' ?>> Solo para la primera visita</label>
        <label class="casilla"><input type="checkbox" name="activo" value="1"<?= (int) $f['activo'] ? ' checked' : '' ?>> Activo</label>
        <div class="acciones">
            <button class="boton" type="submit">Guardar descuento</button>
            <?php if ($f['id']): ?><a class="boton secundario" href="/panel/descuentos">Cancelar</a><?php endif; ?>
        </div>
    </form>
</div>
