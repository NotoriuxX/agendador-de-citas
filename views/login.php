<?php use App\Csrf; ?>
<section class="ingreso">
    <div class="ingreso-lado">
        <h2>Tu agenda, siempre al día</h2>
        <ul>
            <li>Ve tus reservas de hoy y de la semana.</li>
            <li>Marca quién vino y entrega su tarjeta de cliente.</li>
            <li>Cambia tu horario, tus servicios y cómo se ve tu página.</li>
        </ul>
    </div>
    <div class="ingreso-form">
        <h1>Ingreso profesionales</h1>
        <p class="detalle">Entra con el correo y la contraseña de tu cuenta.</p>
        <?php if ($error): ?><p class="aviso aviso-error"><?= e($error) ?></p><?php endif; ?>
        <form method="post" action="/login" class="formulario">
            <?= Csrf::campo() ?>
            <label>Correo <input type="email" name="correo" required autocomplete="username"></label>
            <label>Contraseña <input type="password" name="clave" required autocomplete="current-password"></label>
            <button class="boton grande ancho" type="submit">Entrar</button>
        </form>
    </div>
</section>
