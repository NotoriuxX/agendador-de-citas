<?php
use App\Csrf;

$slug = '/' . $pro['slug'];
$a = $negocio;
$primerNombre = !empty($recordado) ? explode(' ', trim($recordado['nombre']))[0] : '';
$modo = fn (string $c) => $a['campo_' . $c] ?? 'opcional';
?>
<a class="volver" href="<?= e(url($slug . '/reservar', ['servicio' => $servicio['id'], 'fecha' => $fecha])) ?>"><?= icono('atras') ?> Cambiar día u hora</a>
<?= App\Vista::render('publico/_pasos', ['paso' => 3]) ?>
<div class="reserva-columnas">
    <section class="tarjeta">
        <h1>Tus datos</h1>
        <?php if ($primerNombre): ?>
            <p class="detalle">Hola de nuevo, <?= e($primerNombre) ?>. Dejamos tus datos listos; revisa que estén bien.</p>
        <?php endif; ?>
        <?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
        <form method="post" action="<?= e($slug) ?>/reservar" class="formulario">
            <?= Csrf::campo() ?>
            <input type="hidden" name="servicio" value="<?= e($servicio['id']) ?>">
            <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
            <input type="hidden" name="hora" value="<?= e($hora) ?>">
            <div class="en-fila">
                <label>Nombre y apellido <input name="nombre" required maxlength="150" value="<?= e($cliente['nombre'] ?? '') ?>" autocomplete="name"></label>
                <label>Correo <input type="email" name="correo" required maxlength="190" value="<?= e($cliente['correo'] ?? '') ?>" autocomplete="email"></label>
            </div>
            <?php if ($modo('telefono') !== 'oculto'): ?>
                <label><?= e($a['etiqueta_telefono'] ?: 'Teléfono') ?><?= $modo('telefono') === 'opcional' ? ' <span class="opcional">(opcional)</span>' : '' ?>
                    <input type="tel" name="telefono" maxlength="30" value="<?= e($cliente['telefono'] ?? '') ?>" autocomplete="tel" placeholder="+56 9 ..."<?= $modo('telefono') === 'obligatorio' ? ' required' : '' ?>>
                </label>
            <?php endif; ?>
            <?php foreach ($campos as $c): ?>
                <?= App\Vista::render('publico/_campo', ['c' => $c, 'valores' => $valores]) ?>
            <?php endforeach; ?>
            <?php if ($modo('comentario') !== 'oculto'): ?>
                <label><?= e($a['etiqueta_comentario'] ?: 'Comentario') ?><?= $modo('comentario') === 'opcional' ? ' <span class="opcional">(opcional)</span>' : '' ?>
                    <textarea name="comentario" maxlength="500" rows="3"<?= $modo('comentario') === 'obligatorio' ? ' required' : '' ?>><?= e($cliente['comentario'] ?? '') ?></textarea>
                </label>
            <?php endif; ?>
            <?php if ($hayCodigos): ?>
                <label>Código de descuento <span class="opcional">(si tienes uno)</span>
                    <input name="codigo" maxlength="30" value="<?= e($codigo ?? '') ?>" autocomplete="off" class="codigo">
                </label>
            <?php endif; ?>
            <?php if ($a['politicas']): ?>
                <div class="nota-pro"><?= icono('escudo') ?><div><strong>Antes de reservar</strong><p><?= nl2br(e($a['politicas'])) ?></p></div></div>
            <?php endif; ?>
            <label class="casilla"><input type="checkbox" name="recordar" value="1" <?= empty($errores) || !empty($_POST['recordar']) ? 'checked' : '' ?>> Recordar mis datos en este dispositivo</label>
            <button class="boton grande ancho" type="submit"><?= icono('check') ?> Confirmar reserva</button>
        </form>
        <?php if ($primerNombre): ?>
            <form method="post" action="<?= e($slug) ?>/olvidar" class="olvidar">
                <?= Csrf::campo() ?>
                <input type="hidden" name="volver" value="<?= e(url($slug . '/reservar/datos', ['servicio' => $servicio['id'], 'fecha' => $fecha, 'hora' => $hora])) ?>">
                <button class="enlace" type="submit">¿No eres <?= e($primerNombre) ?>? Usar otros datos</button>
            </form>
        <?php endif; ?>
    </section>
    <?= App\Vista::render('publico/_resumen', [
        'pro' => $pro, 'negocio' => $negocio, 'servicio' => $servicio, 'fecha' => $fecha, 'hora' => $hora,
        'precioFinal' => $precioFinal ?? null, 'descuentoNombre' => $descuentoNombre ?? '',
        'notaResumen' => $notaResumen ?? '',
    ]) ?>
</div>
