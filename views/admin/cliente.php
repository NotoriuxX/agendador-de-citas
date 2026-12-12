<?php
use App\Campos;
use App\Clientes;
use App\Config;
use App\Csrf;
use App\Imagenes;
use App\TarjetaSvg;
use App\Vista;

$uid = (int) $usuario['id'];
$meta = max(1, (int) $negocio['sellos_meta']);
$base = rtrim((string) Config::get('APP_URL', 'http://localhost:8000'), '/');
$ahoraTxt = $ahora->format('Y-m-d H:i:s');
$extras = Clientes::extras($cliente);
$campos = Campos::todos($uid);

$vino = count(array_filter($historial, fn ($r) => $r['asistencia'] === 'asistio'));
$falto = count(array_filter($historial, fn ($r) => $r['asistencia'] === 'no_asistio'));
$gastado = array_sum(array_map(fn ($r) => $r['asistencia'] === 'asistio' ? (int) ($r['precio_final'] ?? 0) : 0, $historial));
$proxima = null;
foreach ($historial as $r) {
    if ($r['estado'] === 'confirmada' && $r['inicio'] > $ahoraTxt) {
        $proxima = $r; // la lista viene de la más nueva a la más antigua: queda la más cercana
    }
}
$estados = ['asistio' => ['Vino', 'ok'], 'no_asistio' => ['No vino', 'alerta']];
?>
<a class="volver" href="/panel/clientes"><?= icono('atras') ?> Clientes</a>

<header class="ficha-cabeza">
    <span class="avatar grande" aria-hidden="true"><?= e(inicial($cliente['nombre'])) ?></span>
    <div>
        <h1><?= e($cliente['nombre']) ?></h1>
        <p class="ficha-contacto">
            <a href="mailto:<?= e($cliente['correo']) ?>"><?= e($cliente['correo']) ?></a>
            <?php if ($cliente['telefono']): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $cliente['telefono'])) ?>"><?= e($cliente['telefono']) ?></a><?php endif; ?>
            <span>Desde <?= e(mes_corto($cliente['creado_en']) . ' ' . substr($cliente['creado_en'], 0, 4)) ?></span>
        </p>
    </div>
</header>

<dl class="ficha-cifras">
    <div><dt>Visitas</dt><dd><?= e($vino) ?></dd></div>
    <div><dt>No vino</dt><dd><?= e($falto) ?></dd></div>
    <?php if ($gastado > 0): ?><div><dt>Total</dt><dd><?= e(pesos($gastado)) ?></dd></div><?php endif; ?>
    <div><dt>Próxima hora</dt><dd><?= $proxima ? e(dia_corto($proxima['inicio']) . ' ' . (int) substr($proxima['inicio'], 8, 2) . ' ' . mes_corto($proxima['inicio']) . ', ' . hora($proxima['inicio'])) : '<span class="detalle">Sin hora</span>' ?></dd></div>
</dl>

<div class="columnas-panel">
    <section>
        <h2 class="titulo-seccion">Historial</h2>
        <?php if (!$historial): ?>
            <p class="vacio">Todavía no tiene reservas.</p>
        <?php else: ?>
        <ol class="historial">
            <?php foreach ($historial as $r): ?>
                <?php
                $respuestas = Campos::leer($r['respuestas'] ?? null);
                $cancelada = $r['estado'] === 'cancelada';
                $porMarcar = !$cancelada && $r['inicio'] <= $ahoraTxt && $r['asistencia'] === 'pendiente';
                $estado = $cancelada ? ['Cancelada', 'neutra'] : ($estados[$r['asistencia']] ?? ($r['inicio'] > $ahoraTxt ? ['Próxima', 'acento'] : null));
                ?>
                <li class="historial-fila<?= $cancelada ? ' cancelada' : '' ?>">
                    <time datetime="<?= e(substr($r['inicio'], 0, 10)) ?>" class="historial-fecha"><strong><?= e((int) substr($r['inicio'], 8, 2)) ?></strong><?= e(mes_corto($r['inicio'])) ?> <?= e(substr($r['inicio'], 2, 2)) ?></time>
                    <div class="historial-cuerpo">
                        <div class="historial-linea">
                            <strong><?= e($r['servicio_nombre']) ?></strong>
                            <span class="detalle"><?= e(hora($r['inicio'])) ?><?= (int) ($r['precio_final'] ?? 0) > 0 ? ' · ' . e(pesos((int) $r['precio_final'])) : '' ?><?= !empty($r['descuento']) ? ' · ' . e($r['descuento']) : '' ?></span>
                        </div>
                        <?php if ($r['comentario'] || $respuestas): ?>
                            <details class="historial-respuestas">
                                <summary>Ver respuestas</summary>
                                <dl>
                                    <?php if ($r['comentario']): ?><div><dt>Comentario</dt><dd><?= e($r['comentario']) ?></dd></div><?php endif; ?>
                                    <?php foreach ($respuestas as $x): ?><div><dt><?= e($x['etiqueta']) ?></dt><dd><?= e($x['valor']) ?></dd></div><?php endforeach; ?>
                                </dl>
                            </details>
                        <?php endif; ?>
                    </div>
                    <div class="historial-estado">
                        <?php if ($porMarcar): ?>
                            <?= Vista::render('admin/_asistencia', ['r' => $r, 'volver' => '/panel/clientes/' . $cliente['id']]) ?>
                        <?php elseif ($estado): ?>
                            <span class="etiqueta <?= e($estado[1]) ?>"><?= e($estado[0]) ?></span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php endif; ?>
    </section>

    <aside class="lado">
        <?php if ($negocio['tarjeta_activa'] === '1'): ?>
            <section class="tarjeta">
                <h2 class="titulo-seccion">Tarjeta</h2>
                <?php if (!$tarjeta): ?>
                    <p class="detalle">La recibe cuando marques que vino a su primera hora.</p>
                <?php else: ?>
                    <div class="tarjeta-real chica"><?= TarjetaSvg::render($negocio, ['nombre' => $cliente['nombre'], 'sellos' => $tarjeta['sellos'], 'canjes' => $tarjeta['canjes']], [
                        'logo' => Imagenes::url($uid, (string) $negocio['logo']),
                        'imagen' => Imagenes::url($uid, (string) $negocio['tarjeta_imagen']),
                    ]) ?></div>
                    <p class="ficha-sellos"><strong><?= e(min($meta, (int) $tarjeta['sellos'])) ?> de <?= e($meta) ?> sellos</strong><?php if ((int) $tarjeta['canjes'] > 0): ?><span class="detalle"> · <?= e($tarjeta['canjes']) ?> <?= (int) $tarjeta['canjes'] === 1 ? 'premio entregado' : 'premios entregados' ?></span><?php endif; ?></p>
                    <?php if ((int) $tarjeta['sellos'] >= $meta): ?>
                        <form method="post" action="/panel/clientes/<?= e($cliente['id']) ?>">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="accion" value="canjear">
                            <button class="boton ancho" type="submit"><?= icono('regalo') ?> Entregar premio</button>
                        </form>
                    <?php endif; ?>
                    <div class="copiar">
                        <input class="copiable" readonly id="enlace-tarjeta" aria-label="Enlace de su tarjeta" value="<?= e($base . '/tarjeta/' . $tarjeta['codigo']) ?>">
                        <button class="boton secundario pequeno" type="button" data-copiar="enlace-tarjeta"><?= icono('copiar') ?> Copiar enlace</button>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php
        $filas = [];
        foreach ($campos as $c) {
            $v = $extras[$c['id']] ?? '';
            if ($v !== '' && $v !== []) {
                $filas[] = [$c['etiqueta'], is_array($v) ? implode(', ', $v) : ($c['tipo'] === 'si_no' ? 'Sí' : $v)];
            }
        }
        ?>
        <?php if ($filas): ?>
            <section class="tarjeta">
                <h2 class="titulo-seccion">Datos que dejó</h2>
                <dl class="datos-lista">
                    <?php foreach ($filas as [$k, $v]): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?>
                </dl>
            </section>
        <?php endif; ?>
    </aside>
</div>
