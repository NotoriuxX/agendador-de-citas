<?php
use App\Config;
use App\Csrf;

$base = rtrim((string) Config::get('APP_URL', 'http://localhost:8000'), '/');
$enlaceIcs = $ajustes['token_calendario'] ? $base . '/calendario.ics?token=' . $ajustes['token_calendario'] : '';
?>
<h1>Perfil y página pública</h1>
<?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
<form method="post" action="/panel/perfil" class="tarjeta formulario">
    <?= Csrf::campo() ?>
    <input type="hidden" name="accion" value="perfil">
    <label>Dirección de tu página
        <span class="con-prefijo"><span><?= e($base) ?>/</span><input name="slug" required maxlength="70" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?= e($usuario['slug']) ?>"></span>
    </label>
    <p class="detalle">Solo minúsculas, números y guiones. Si cambias la dirección, el enlace anterior deja de funcionar.</p>
    <label>Nombre del negocio <input name="negocio_nombre" required maxlength="150" value="<?= e($ajustes['negocio_nombre']) ?>"></label>
    <label>Tu nombre <input name="profesional_nombre" maxlength="150" value="<?= e($ajustes['profesional_nombre']) ?>"></label>
    <label>Profesión o especialidad <input name="profesion" maxlength="150" value="<?= e($ajustes['profesion']) ?>"></label>
    <label>Descripción <textarea name="descripcion" rows="4" maxlength="1000"><?= e($ajustes['descripcion']) ?></textarea></label>
    <label>Comuna o zona <input name="zona" maxlength="150" value="<?= e($ajustes['zona']) ?>"></label>
    <label>Teléfono de contacto <input name="telefono" maxlength="150" value="<?= e($ajustes['telefono']) ?>"></label>
    <label>Instagram <input name="instagram" maxlength="150" value="<?= e($ajustes['instagram']) ?>" placeholder="minegocio"></label>
    <h2>Tarjeta de cliente y recordatorio</h2>
    <label>Sellos para ganar el premio <input type="number" name="sellos_meta" min="2" max="30" value="<?= e($ajustes['sellos_meta']) ?>"></label>
    <label>Premio <input name="premio" maxlength="150" value="<?= e($ajustes['premio']) ?>"></label>
    <label>Enviar recordatorio (horas antes de la cita) <input type="number" name="recordatorio_horas" min="1" max="72" value="<?= e($ajustes['recordatorio_horas']) ?>"></label>
    <button class="boton" type="submit">Guardar perfil</button>
</form>

<section class="tarjeta">
    <h2>Ver tus reservas en Google Calendar</h2>
    <?php if ($enlaceIcs): ?>
        <p>En Google Calendar, ve a <strong>Otros calendarios → Desde URL</strong> y pega este enlace. Las reservas nuevas aparecen solas (Google lo actualiza cada algunas horas).</p>
        <p><input class="copiable" readonly value="<?= e($enlaceIcs) ?>"></p>
        <p class="detalle">No compartas este enlace: muestra los datos de tus clientes.</p>
    <?php else: ?>
        <p>Crea un enlace privado para suscribirte a tus reservas desde Google Calendar.</p>
    <?php endif; ?>
    <form method="post" action="/panel/perfil">
        <?= Csrf::campo() ?>
        <input type="hidden" name="accion" value="token">
        <button class="boton secundario" type="submit"><?= $enlaceIcs ? 'Cambiar enlace' : 'Crear enlace' ?></button>
    </form>
</section>

<form method="post" action="/panel/perfil" class="tarjeta formulario estrecha">
    <?= Csrf::campo() ?>
    <input type="hidden" name="accion" value="clave">
    <h2>Cambiar contraseña</h2>
    <label>Contraseña actual <input type="password" name="actual" required autocomplete="current-password"></label>
    <label>Nueva (mínimo 8 caracteres) <input type="password" name="nueva" required minlength="8" autocomplete="new-password"></label>
    <button class="boton" type="submit">Cambiar</button>
</form>
