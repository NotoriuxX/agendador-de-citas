<?php use App\Csrf; ?>
<section class="tarjeta estrecha">
    <h1>Ingreso profesional</h1>
    <?php if ($error): ?><p class="aviso aviso-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="/login" class="formulario">
        <?= Csrf::campo() ?>
        <label>Correo <input type="email" name="correo" required autocomplete="username"></label>
        <label>Contraseña <input type="password" name="clave" required autocomplete="current-password"></label>
        <button class="boton" type="submit">Entrar</button>
    </form>
</section>
