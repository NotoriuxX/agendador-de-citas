<?php
use App\Config;

$app = (string) Config::get('APP_NOMBRE', 'Agendador de citas');
$ancho = true;
$negocios = [
    ['Manicure y estética', 'Uñas, pestañas, depilación y tratamientos faciales.'],
    ['Peluquería y barbería', 'Cortes, color y barba, con la duración justa de cada uno.'],
    ['Psicología y terapias', 'Sesiones con hora fija y recordatorio para que nadie falte.'],
    ['Kinesiología y salud', 'Kinesiólogos, nutricionistas, fonoaudiólogos y podólogos.'],
    ['Clases particulares', 'Profesores, música, idiomas y entrenadores personales.'],
    ['Talleres y servicios', 'Mecánica, tatuajes, fotografía y cualquier trabajo por hora.'],
];
?>
<section class="portada">
    <div>
        <span class="sello-portada"><?= icono('calendario') ?> Agenda en línea para profesionales</span>
        <h1>Tus clientes reservan solos. Tú te dedicas a atender.</h1>
        <p class="subtitulo"><?= e($app) ?> le da a cada profesional su propia página para agendar, con su foto, su logo, sus colores, sus servicios y sus precios. Nada de ir y venir por WhatsApp para encontrar una hora.</p>
        <p class="acciones">
            <?php if (!empty($ejemplo)): ?>
                <a class="boton grande" href="/<?= e($ejemplo['slug']) ?>">Ver una página de ejemplo</a>
            <?php endif; ?>
            <a class="boton secundario grande" href="/login">Ya tengo cuenta</a>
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
            <div class="maqueta-servicio"><span>Pedicure spa<br><small class="detalle">1 h 15 min · $22.000</small></span><b>Reservar</b></div>
        </div>
    </div>
</section>

<h2>Qué hace</h2>
<ul class="rejilla">
    <li class="tarjeta"><h3>Tu página con tu nombre</h3><p>Una dirección fácil de compartir, como <span class="codigo">/camila-ejemplo</span>, con tu perfil y tus servicios.</p></li>
    <li class="tarjeta"><h3>Reserva en cuatro pasos</h3><p>El cliente elige el servicio, el día y la hora libre. No se pueden tomar dos horas que se crucen.</p></li>
    <li class="tarjeta"><h3>Recuerda a tus clientes</h3><p>Sus datos quedan guardados: la próxima vez reservan sin escribir todo de nuevo, y tú ves su historial.</p></li>
    <li class="tarjeta"><h3>Recordatorio y cambios</h3><p>El cliente recibe un recordatorio antes de su hora y un enlace para cambiarla o cancelarla.</p></li>
    <li class="tarjeta"><h3>Tarjeta de cliente</h3><p>Desde su primera visita recibe una tarjeta con sellos. Al completarla gana el premio que tú elijas.</p></li>
    <li class="tarjeta"><h3>Con tu imagen</h3><p>Sube tu foto, tu logo y una portada, y elige colores, tipografía y textos. Cada página se ve distinta.</p></li>
    <li class="tarjeta"><h3>Tu propio formulario</h3><p>Agrega las preguntas que necesitas (alergias, cómo te conocieron, qué estilo buscan) y decide qué datos pedir.</p></li>
    <li class="tarjeta"><h3>Descuentos opcionales</h3><p>Primera visita, códigos para Instagram o promociones con fecha. Si no quieres, no los usas.</p></li>
    <li class="tarjeta"><h3>Tu agenda en Google Calendar</h3><p>Tus reservas aparecen solas en tu calendario, y el cliente puede agregar su hora al suyo.</p></li>
</ul>

<h2>Para quién sirve</h2>
<p class="detalle">Para cualquier persona o negocio que trabaje con horas agendadas.</p>
<ul class="rejilla">
    <?php foreach ($negocios as [$nombre, $texto]): ?>
        <li class="tarjeta"><h3><?= e($nombre) ?></h3><p><?= e($texto) ?></p></li>
    <?php endforeach; ?>
</ul>

<h2>Cómo empezar</h2>
<ol class="pasos-inicio">
    <li>Contratas tu plan y recibes tu usuario.</li>
    <li>Entras al panel y agregas tus servicios, precios y horario.</li>
    <li>Compartes el enlace de tu página en Instagram, WhatsApp o donde quieras.</li>
</ol>
