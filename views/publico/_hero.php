<?php
/** Cabecera del perfil público (también se usa en la vista previa del panel). */
use App\Imagenes;

$a = $negocio;
$uidHero = (int) ($pro['id'] ?? 0);
$foto = Imagenes::url($uidHero, (string) $a['foto']);
$portada = Imagenes::url($uidHero, (string) $a['portada']);
$whatsapp = preg_replace('/\D/', '', (string) $a['whatsapp']);
?>
<section class="hero">
    <div class="hero-portada"><?php if ($portada): ?><img src="<?= e($portada) ?>" alt=""><?php endif; ?></div>
    <div class="hero-cuerpo">
        <div class="hero-avatar"><?php if ($foto): ?><img src="<?= e($foto) ?>" alt="<?= e($a['profesional_nombre'] ?: $a['negocio_nombre']) ?>"><?php else: ?><?= e(inicial($a['profesional_nombre'] ?: $a['negocio_nombre'])) ?><?php endif; ?></div>
        <div class="hero-texto">
            <h1><?= e($a['negocio_nombre']) ?></h1>
            <?php if ($a['profesional_nombre'] || $a['profesion']): ?>
                <p class="subtitulo"><?= e(implode(' · ', array_filter([$a['profesional_nombre'] !== $a['negocio_nombre'] ? $a['profesional_nombre'] : '', $a['profesion']]))) ?></p>
            <?php endif; ?>
            <?php if ($a['bienvenida']): ?><p><?= e($a['bienvenida']) ?></p><?php endif; ?>
            <ul class="chips">
                <?php if ($a['zona'] || $a['direccion']): ?><li><?= icono('ubicacion') ?><?= e($a['direccion'] ?: $a['zona']) ?></li><?php endif; ?>
                <?php if ($a['instagram']): ?><li><a href="https://instagram.com/<?= e(rawurlencode($a['instagram'])) ?>" rel="noopener" target="_blank"><?= icono('instagram') ?>@<?= e($a['instagram']) ?></a></li><?php endif; ?>
                <?php if ($whatsapp): ?><li><a href="https://wa.me/<?= e($whatsapp) ?>" rel="noopener" target="_blank"><?= icono('chat') ?>WhatsApp</a></li><?php endif; ?>
                <?php if ($a['telefono']): ?><li><a href="tel:<?= e(preg_replace('/[^\d+]/', '', (string) $a['telefono'])) ?>"><?= icono('telefono') ?><?= e($a['telefono']) ?></a></li><?php endif; ?>
            </ul>
        </div>
        <?php if (empty($sinBotonHero)): ?>
            <div class="hero-acciones"><a class="boton grande" href="#servicios"><?= icono('calendario') ?><?= e($a['texto_boton'] ?: 'Reservar') ?></a></div>
        <?php endif; ?>
    </div>
</section>
