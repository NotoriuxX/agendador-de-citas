<?php use App\Csrf; ?>
<p><a href="<?= e(url('/reservar', ['servicio' => $servicio['id'], 'fecha' => $fecha])) ?>">← Cambiar hora</a></p>
<section class="tarjeta estrecha">
    <h1>3. Tus datos</h1>
    <p class="resumen"><strong><?= e($servicio['nombre']) ?></strong><br><?= e(ucfirst(fecha_larga($fecha))) ?> a las <?= e($hora) ?></p>
    <?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
    <form method="post" action="/reservar" class="formulario">
        <?= Csrf::campo() ?>
        <input type="hidden" name="servicio" value="<?= e($servicio['id']) ?>">
        <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
        <input type="hidden" name="hora" value="<?= e($hora) ?>">
        <label>Nombre <input name="nombre" required maxlength="150" value="<?= e($cliente['nombre'] ?? '') ?>" autocomplete="name"></label>
        <label>Correo <input type="email" name="correo" required maxlength="190" value="<?= e($cliente['correo'] ?? '') ?>" autocomplete="email"></label>
        <label>Teléfono <input type="tel" name="telefono" maxlength="30" value="<?= e($cliente['telefono'] ?? '') ?>" autocomplete="tel" placeholder="+56 9 ..."></label>
        <label>Comentario (opcional) <textarea name="comentario" maxlength="500" rows="3"><?= e($cliente['comentario'] ?? '') ?></textarea></label>
        <button class="boton" type="submit">Confirmar reserva</button>
    </form>
</section>
