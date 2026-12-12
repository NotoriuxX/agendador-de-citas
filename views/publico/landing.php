<?php
use App\Config;

$app = (string) Config::get('APP_NOMBRE', 'Agendador de citas');
$ejemploUrl = !empty($ejemplo) ? '/' . $ejemplo['slug'] : '';
$negocios = ['Manicure y estética', 'Peluquería y barbería', 'Psicología y terapias', 'Kinesiología y salud', 'Clases particulares', 'Talleres y servicios por hora'];
$funciones = [
    ['calendario', 'Reservas sin cruces', 'Solo se ven las horas libres de tu horario. Al cliente le llega la confirmación y un recordatorio antes de su hora.'],
    ['personas', 'La ficha de cada cliente', 'Sus datos quedan guardados: vuelve a reservar sin escribir todo y tú ves sus visitas y lo que te contó.'],
    ['tarjeta', 'Tarjeta de puntos', 'Cada visita suma un sello. Tú eliges los premios, los iconos y los colores, o la copiamos de tu tarjeta física.'],
    ['paleta', 'Con tu marca', 'Tu foto, tu logo y tus colores, y las preguntas que necesitas hacer antes de cada hora.'],
];
?>
<section class="l-hero">
    <div class="l-envoltura l-hero-rejilla">
        <div>
            <p class="l-etiqueta">Agenda en línea para profesionales independientes</p>
            <h1>Tu página de reservas, lista para compartir.</h1>
            <p class="l-bajada">Tus clientes eligen el servicio, el día y la hora sin escribirte. Tú solo atiendes.</p>
            <p class="acciones">
                <?php if ($ejemploUrl): ?><a class="boton grande" href="<?= e($ejemploUrl) ?>">Ver una página de ejemplo</a><?php endif; ?>
                <a class="boton secundario grande" href="/login">Ingresar</a>
            </p>
        </div>
        <div class="maqueta" aria-hidden="true">
            <div class="maqueta-portada"></div>
            <div class="maqueta-cuerpo">
                <div class="maqueta-avatar">C</div>
                <h3>Camila Ejemplo</h3>
                <p class="detalle">Manicurista · Providencia</p>
                <div class="maqueta-servicio"><span>Manicure clásica<br><small class="detalle">45 min · $12.000</small></span><b>Reservar</b></div>
                <div class="maqueta-servicio"><span>Esmaltado permanente<br><small class="detalle">1 h · $18.000</small></span><b>Reservar</b></div>
            </div>
        </div>
    </div>
</section>

<section class="l-seccion">
    <div class="l-envoltura">
        <h2>Cómo funciona</h2>
        <ol class="l-pasos">
            <li><strong>Arma tu página</strong><span>Agrega tus servicios, precios y horario desde el panel.</span></li>
            <li><strong>Comparte tu enlace</strong><span>En Instagram, WhatsApp o donde ya te encuentran.</span></li>
            <li><strong>Recibe las reservas</strong><span>Llegan ordenadas a tu agenda y a tu Google Calendar.</span></li>
        </ol>
    </div>
</section>

<section class="l-seccion l-suave">
    <div class="l-envoltura">
        <h2>Lo que incluye</h2>
        <ul class="l-funciones">
            <?php foreach ($funciones as [$ico, $titulo, $texto]): ?>
                <li><?= icono($ico) ?><h3><?= e($titulo) ?></h3><p><?= e($texto) ?></p></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="l-seccion">
    <div class="l-envoltura l-para">
        <h2>Para quien trabaja con horas agendadas</h2>
        <ul class="l-chips">
            <?php foreach ($negocios as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="l-cierre">
    <div class="l-envoltura">
        <h2>Mira cómo la ven tus clientes</h2>
        <p>Abre una página de ejemplo y prueba reservar una hora.</p>
        <p class="acciones">
            <?php if ($ejemploUrl): ?><a class="boton grande l-boton-claro" href="<?= e($ejemploUrl) ?>">Ver una página de ejemplo</a><?php endif; ?>
            <a class="boton grande l-boton-borde" href="/login">Ingresar</a>
        </p>
    </div>
</section>
