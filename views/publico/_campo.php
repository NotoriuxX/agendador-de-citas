<?php
/** Una pregunta propia del profesional en el formulario de reserva. */
$nombre = 'campo_' . $c['id'];
$valor = $valores[$c['id']] ?? ($c['tipo'] === 'casillas' ? [] : '');
$req = (int) $c['obligatorio'] === 1;
$marca = $req ? '' : ' <span class="opcional">(opcional)</span>';
?>
<?php if ($c['tipo'] === 'si_no'): ?>
    <label class="casilla"><input type="checkbox" name="<?= e($nombre) ?>" value="1"<?= $valor ? ' checked' : '' ?><?= $req ? ' required' : '' ?>> <?= e($c['etiqueta']) ?></label>
<?php elseif ($c['tipo'] === 'opcion' || $c['tipo'] === 'casillas'): ?>
    <fieldset class="grupo-opciones">
        <legend><?= e($c['etiqueta']) ?><?= $marca ?></legend>
        <?php foreach ($c['lista_opciones'] as $op): ?>
            <?php if ($c['tipo'] === 'opcion'): ?>
                <label class="opcion-caja"><input type="radio" name="<?= e($nombre) ?>" value="<?= e($op) ?>"<?= $valor === $op ? ' checked' : '' ?><?= $req ? ' required' : '' ?>> <span><?= e($op) ?></span></label>
            <?php else: ?>
                <label class="opcion-caja"><input type="checkbox" name="<?= e($nombre) ?>[]" value="<?= e($op) ?>"<?= in_array($op, (array) $valor, true) ? ' checked' : '' ?>> <span><?= e($op) ?></span></label>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($c['ayuda']): ?><small class="ayuda"><?= e($c['ayuda']) ?></small><?php endif; ?>
    </fieldset>
<?php else: ?>
    <label><?= e($c['etiqueta']) ?><?= $marca ?>
        <?php if ($c['tipo'] === 'parrafo'): ?>
            <textarea name="<?= e($nombre) ?>" rows="3" maxlength="1000"<?= $req ? ' required' : '' ?>><?= e($valor) ?></textarea>
        <?php elseif ($c['tipo'] === 'lista'): ?>
            <select name="<?= e($nombre) ?>"<?= $req ? ' required' : '' ?>>
                <option value="">Elige una opción</option>
                <?php foreach ($c['lista_opciones'] as $op): ?><option<?= $valor === $op ? ' selected' : '' ?>><?= e($op) ?></option><?php endforeach; ?>
            </select>
        <?php elseif ($c['tipo'] === 'numero'): ?>
            <input name="<?= e($nombre) ?>" inputmode="decimal" maxlength="12" value="<?= e($valor) ?>"<?= $req ? ' required' : '' ?>>
        <?php elseif ($c['tipo'] === 'fecha'): ?>
            <input type="date" name="<?= e($nombre) ?>" value="<?= e($valor) ?>"<?= $req ? ' required' : '' ?>>
        <?php else: ?>
            <input name="<?= e($nombre) ?>" maxlength="200" value="<?= e($valor) ?>"<?= $req ? ' required' : '' ?>>
        <?php endif; ?>
        <?php if ($c['ayuda']): ?><small class="ayuda"><?= e($c['ayuda']) ?></small><?php endif; ?>
    </label>
<?php endif; ?>
