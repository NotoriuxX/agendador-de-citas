<?php $nombres = ['Servicio', 'Día y hora', 'Tus datos', 'Listo']; ?>
<ol class="pasos-reserva" aria-label="Pasos de la reserva">
    <?php foreach ($nombres as $i => $n): ?>
        <li class="<?= $i + 1 < $paso ? 'hecho' : ($i + 1 === $paso ? 'actual' : '') ?>"<?= $i + 1 === $paso ? ' aria-current="step"' : '' ?>><span><?= e($n) ?></span></li>
    <?php endforeach; ?>
</ol>
