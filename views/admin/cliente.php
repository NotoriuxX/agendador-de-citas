<?php
use App\Config;
use App\Csrf;
use App\Vista;

$meta = max(1, (int) $negocio['sellos_meta']);
$base = rtrim((string) Config::get('APP_URL', 'http://localhost:8000'), '/');
$ahoraTxt = $ahora->format('Y-m-d H:i:s');
$estado = ['pendiente' => '', 'asistio' => 'Vino', 'no_asistio' => 'No vino'];
?>
<a class="volver" href="/panel/clientes"><?= icono('atras') ?> Clientes</a>
<div class="encabezado"><div>
<h1><?= e($cliente['nombre']) ?></h1>
<p class="detalle">
    <a href="mailto:<?= e($cliente['correo']) ?>"><?= e($cliente['correo']) ?></a>
    <?= $cliente['telefono'] ? ' · ' . e($cliente['telefono']) : '' ?>
    · Cliente desde <?= e(fecha_larga($cliente['creado_en'])) ?>
</p>
</div></div>
<?php $extras = App\Clientes::extras($cliente); $campos = App\Campos::todos((int) $usuario['id']); ?>

<div class="columnas-panel">
<section>
<h2>Historial</h2>
<?php foreach ($historial as $r): ?>
    <?php $respuestas = App\Campos::leer($r['respuestas'] ?? null); ?>
    <article class="cita<?= $r['estado'] === 'cancelada' ? ' cancelada' : '' ?>">
        <div class="cita-hora"><?= e(hora($r['inicio'])) ?><small><?= e(substr($r['inicio'], 8, 2) . '/' . substr($r['inicio'], 5, 2)) ?></small></div>
        <div class="cita-cuerpo">
            <strong><?= e($r['servicio_nombre']) ?></strong>
            <?= $r['estado'] === 'cancelada' ? '<span class="etiqueta peligro">Cancelada</span>' : '' ?>
            <?= $estado[$r['asistencia']] ? '<span class="etiqueta ' . ($r['asistencia'] === 'asistio' ? 'ok' : 'alerta') . '">' . e($estado[$r['asistencia']]) . '</span>' : '' ?>
            <?php if (!empty($r['descuento'])): ?><span class="etiqueta acento"><?= e($r['descuento']) ?></span><?php endif; ?>
            <div class="detalle"><?= e(ucfirst(fecha_larga($r['inicio']))) ?></div>
            <?php if ($r['comentario'] || $respuestas): ?>
                <dl class="respuestas">
                    <?php if ($r['comentario']): ?><div><dt>Comentario</dt><dd><?= e($r['comentario']) ?></dd></div><?php endif; ?>
                    <?php foreach ($respuestas as $x): ?><div><dt><?= e($x['etiqueta']) ?></dt><dd><?= e($x['valor']) ?></dd></div><?php endforeach; ?>
                </dl>
            <?php endif; ?>
        </div>
        <div>
            <?php if ($r['estado'] === 'confirmada' && $r['inicio'] <= $ahoraTxt): ?>
                <?= Vista::render('admin/_asistencia', ['r' => $r, 'volver' => '/panel/clientes/' . $cliente['id']]) ?>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</section>
<div class="lado">
<?php if ($negocio['tarjeta_activa'] === '1'): ?>
<section class="tarjeta">
    <h2>Tarjeta de cliente</h2>
    <?php if (!$tarjeta): ?>
        <p>Se entrega cuando venga a su primera cita. Marca su asistencia en Reservas.</p>
    <?php else: ?>
        <div class="sellos pequenos" role="img" aria-label="<?= e($tarjeta['sellos']) ?> de <?= e($meta) ?> sellos">
            <?php for ($i = 1; $i <= $meta; $i++): ?>
                <span class="sello<?= $i <= (int) $tarjeta['sellos'] ? ' lleno' : '' ?>"><?= $i <= (int) $tarjeta['sellos'] ? e(App\Apariencia::ICONOS[$negocio['tarjeta_icono']] ?? '★') : e($i) ?></span>
            <?php endfor; ?>
        </div>
        <p><?= e($tarjeta['sellos']) ?> de <?= e($meta) ?> sellos · premios entregados: <?= e($tarjeta['canjes']) ?></p>
        <p>Enlace de su tarjeta para enviárselo:</p>
        <div class="copiar"><input class="copiable" readonly id="enlace-tarjeta" value="<?= e($base . '/tarjeta/' . $tarjeta['codigo']) ?>"><button class="boton secundario pequeno" type="button" data-copiar="enlace-tarjeta">Copiar</button></div>
        <?php if ((int) $tarjeta['sellos'] >= $meta): ?>
            <form method="post" action="/panel/clientes/<?= e($cliente['id']) ?>">
                <?= Csrf::campo() ?>
                <input type="hidden" name="accion" value="canjear">
                <button class="boton" type="submit">Entregar premio: <?= e($negocio['premio']) ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($extras && $campos): ?>
<section class="tarjeta">
    <h2>Sus respuestas guardadas</h2>
    <dl class="resumen-filas">
        <?php foreach ($campos as $c): ?>
            <?php $v = $extras[$c['id']] ?? ''; if ($v === '' || $v === []) continue; ?>
            <div><dt><?= e($c['etiqueta']) ?></dt><dd><?= e(is_array($v) ? implode(', ', $v) : ($c['tipo'] === 'si_no' ? 'Sí' : $v)) ?></dd></div>
        <?php endforeach; ?>
    </dl>
</section>
<?php endif; ?>
</div>
</div>

