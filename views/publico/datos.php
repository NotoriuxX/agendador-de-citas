<?php use App\Csrf; $slug = '/' . $pro['slug']; ?>
<p><a href="<?= e(url($slug . '/reservar', ['servicio' => $servicio['id'], 'fecha' => $fecha])) ?>">← Cambiar hora</a></p>
<section class="tarjeta estrecha">
    <h1>3. Tus datos</h1>
    <p class="resumen"><strong><?= e($servicio['nombre']) ?></strong><br><?= e(ucfirst(fecha_larga($fecha))) ?> a las <?= e($hora) ?></p>
    <?php if (!empty($recordado)): ?>
        <p class="detalle">Hola de nuevo, <?= e(explode(' ', $recordado['nombre'])[0]) ?>. Tus datos ya están listos; revisa que estén bien.</p>
    <?php endif; ?>
    <?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
    <form method="post" action="<?= e($slug) ?>/reservar" class="formulario">
        <?= Csrf::campo() ?>
        <input type="hidden" name="servicio" value="<?= e($servicio['id']) ?>">
        <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
        <input type="hidden" name="hora" value="<?= e($hora) ?>">
        <label>Nombre <input name="nombre" required maxlength="150" value="<?= e($cliente['nombre'] ?? '') ?>" autocomplete="name"></label>
        <label>Correo <input type="email" name="correo" required maxlength="190" value="<?= e($cliente['correo'] ?? '') ?>" autocomplete="email"></label>
        <label>Teléfono <input type="tel" name="telefono" maxlength="30" value="<?= e($cliente['telefono'] ?? '') ?>" autocomplete="tel" placeholder="+56 9 ..."></label>
        <label>Comentario (opcional) <textarea name="comentario" maxlength="500" rows="3"><?= e($cliente['comentario'] ?? '') ?></textarea></label>
        <label class="casilla"><input type="checkbox" name="recordar" value="1" <?= empty($errores) || !empty($_POST['recordar']) ? 'checked' : '' ?>> Recordar mis datos en este dispositivo</label>
        <button class="boton" type="submit">Confirmar reserva</button>
    </form>
    <?php if (!empty($recordado)): ?>
        <form method="post" action="<?= e($slug) ?>/olvidar" class="olvidar">
            <?= Csrf::campo() ?>
            <input type="hidden" name="volver" value="<?= e(url($slug . '/reservar/datos', ['servicio' => $servicio['id'], 'fecha' => $fecha, 'hora' => $hora])) ?>">
            <button class="enlace" type="submit">¿No eres <?= e(explode(' ', $recordado['nombre'])[0]) ?>? Usar otros datos</button>
        </form>
    <?php endif; ?>
</section>
