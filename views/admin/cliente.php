<?php
use App\Config;
use App\Csrf;
use App\Vista;

$meta = max(1, (int) $negocio['sellos_meta']);
$base = rtrim((string) Config::get('APP_URL', 'http://localhost:8000'), '/');
$ahoraTxt = $ahora->format('Y-m-d H:i:s');
$estado = ['pendiente' => '', 'asistio' => 'Vino', 'no_asistio' => 'No vino'];
?>
<p><a href="/panel/clientes">← Clientes</a></p>
<h1><?= e($cliente['nombre']) ?></h1>
<p class="detalle">
    <a href="mailto:<?= e($cliente['correo']) ?>"><?= e($cliente['correo']) ?></a>
    <?= $cliente['telefono'] ? ' · ' . e($cliente['telefono']) : '' ?>
    · Cliente desde <?= e(fecha_larga($cliente['creado_en'])) ?>
</p>

<section class="tarjeta">
    <h2>Tarjeta de cliente</h2>
    <?php if (!$tarjeta): ?>
        <p>Se entrega cuando venga a su primera cita. Marca su asistencia en Reservas.</p>
    <?php else: ?>
        <div class="sellos pequenos" role="img" aria-label="<?= e($tarjeta['sellos']) ?> de <?= e($meta) ?> sellos">
            <?php for ($i = 1; $i <= $meta; $i++): ?>
                <span class="sello<?= $i <= (int) $tarjeta['sellos'] ? ' lleno' : '' ?>"><?= $i <= (int) $tarjeta['sellos'] ? '★' : e($i) ?></span>
            <?php endfor; ?>
        </div>
        <p><?= e($tarjeta['sellos']) ?> de <?= e($meta) ?> sellos · premios entregados: <?= e($tarjeta['canjes']) ?></p>
        <p>Enlace de su tarjeta para enviárselo:</p>
        <p><input class="copiable" readonly value="<?= e($base . '/tarjeta/' . $tarjeta['codigo']) ?>"></p>
        <?php if ((int) $tarjeta['sellos'] >= $meta): ?>
            <form method="post" action="/panel/clientes/<?= e($cliente['id']) ?>">
                <?= Csrf::campo() ?>
                <input type="hidden" name="accion" value="canjear">
                <button class="boton" type="submit">Entregar premio: <?= e($negocio['premio']) ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>

<h2>Historial</h2>
<ul class="lista">
    <?php foreach ($historial as $r): ?>
        <li class="tarjeta fila<?= $r['estado'] === 'cancelada' ? ' tachada' : '' ?>">
            <div>
                <strong><?= e(ucfirst(fecha_larga($r['inicio']))) ?>, <?= e(hora($r['inicio'])) ?></strong> · <?= e($r['servicio_nombre']) ?>
                <?= $r['estado'] === 'cancelada' ? '<span class="etiqueta">Cancelada</span>' : '' ?>
                <?= $estado[$r['asistencia']] ? '<span class="etiqueta">' . e($estado[$r['asistencia']]) . '</span>' : '' ?>
            </div>
            <?php if ($r['estado'] === 'confirmada' && $r['inicio'] <= $ahoraTxt): ?>
                <?= Vista::render('admin/_asistencia', ['r' => $r, 'volver' => '/panel/clientes/' . $cliente['id']]) ?>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
