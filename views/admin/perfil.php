<?php
use App\Config;
use App\Csrf;

$base = rtrim((string) Config::get('APP_URL', 'http://localhost:8000'), '/');
$enlaceIcs = $ajustes['token_calendario'] ? $base . '/calendario.ics?token=' . $ajustes['token_calendario'] : '';
?>
<div class="encabezado"><div><h1>Datos y cuenta</h1><p class="detalle">Los datos de tu negocio, tu dirección web y tu contraseña. Lo visual se cambia en Apariencia.</p></div></div>
<?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
<div class="columnas-panel">
    <form method="post" action="/panel/perfil" class="tarjeta formulario">
        <?= Csrf::campo() ?>
        <input type="hidden" name="accion" value="perfil">
        <label>Dirección de tu página
            <span class="con-prefijo"><span><?= e($base) ?>/</span><input name="slug" required maxlength="70" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?= e($usuario['slug']) ?>"></span>
            <small class="ayuda">Solo minúsculas, números y guiones. Si la cambias, el enlace anterior deja de funcionar.</small>
        </label>
        <div class="en-fila">
            <label>Nombre del negocio <input name="negocio_nombre" required maxlength="150" value="<?= e($ajustes['negocio_nombre']) ?>"></label>
            <label>Tu nombre <input name="profesional_nombre" maxlength="150" value="<?= e($ajustes['profesional_nombre']) ?>"></label>
        </div>
        <label>Profesión o especialidad <input name="profesion" maxlength="150" value="<?= e($ajustes['profesion']) ?>"></label>
        <label>Sobre ti o tu negocio <textarea name="descripcion" rows="4" maxlength="1000"><?= e($ajustes['descripcion']) ?></textarea></label>
        <div class="en-fila">
            <label>Comuna o zona <input name="zona" maxlength="150" value="<?= e($ajustes['zona']) ?>"></label>
            <label>Dirección <span class="opcional">(opcional)</span> <input name="direccion" maxlength="150" value="<?= e($ajustes['direccion']) ?>"></label>
        </div>
        <div class="en-fila">
            <label>Teléfono <input name="telefono" maxlength="150" value="<?= e($ajustes['telefono']) ?>"></label>
            <label>WhatsApp <input name="whatsapp" maxlength="150" value="<?= e($ajustes['whatsapp']) ?>" placeholder="+56 9 ..."></label>
            <label>Instagram <input name="instagram" maxlength="150" value="<?= e($ajustes['instagram']) ?>" placeholder="minegocio"></label>
        </div>
        <label>Enviar recordatorio (horas antes de la cita) <input type="number" name="recordatorio_horas" min="1" max="72" value="<?= e($ajustes['recordatorio_horas']) ?>"></label>
        <button class="boton" type="submit">Guardar datos</button>
    </form>
    <div class="lado">
        <section class="tarjeta">
            <h3><?= icono('calendario') ?> Tus reservas en Google Calendar</h3>
            <?php if ($enlaceIcs): ?>
                <p class="detalle">En Google Calendar ve a <strong>Otros calendarios → Desde URL</strong> y pega este enlace. Google lo actualiza cada algunas horas.</p>
                <div class="copiar"><input class="copiable" readonly id="enlace-ics" value="<?= e($enlaceIcs) ?>"><button class="boton secundario pequeno" type="button" data-copiar="enlace-ics">Copiar</button></div>
                <p class="detalle">No compartas este enlace: muestra los datos de tus clientes.</p>
            <?php else: ?>
                <p class="detalle">Crea un enlace privado para ver tus reservas en tu calendario.</p>
            <?php endif; ?>
            <form method="post" action="/panel/perfil">
                <?= Csrf::campo() ?>
                <input type="hidden" name="accion" value="token">
                <button class="boton secundario pequeno" type="submit"><?= $enlaceIcs ? 'Cambiar enlace' : 'Crear enlace' ?></button>
            </form>
        </section>
        <form method="post" action="/panel/perfil" class="tarjeta formulario">
            <?= Csrf::campo() ?>
            <input type="hidden" name="accion" value="clave">
            <h3><?= icono('escudo') ?> Cambiar contraseña</h3>
            <label>Contraseña actual <input type="password" name="actual" required autocomplete="current-password"></label>
            <label>Nueva (mínimo 8 caracteres) <input type="password" name="nueva" required minlength="8" autocomplete="new-password"></label>
            <button class="boton secundario" type="submit">Cambiar contraseña</button>
        </form>
    </div>
</div>
