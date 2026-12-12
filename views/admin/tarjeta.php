<?php
use App\Apariencia;
use App\Csrf;
use App\Solicitudes;

$a = $ajustes;
$meta = max(2, (int) $a['sellos_meta']);
$simbolo = Apariencia::ICONOS[$a['tarjeta_icono']] ?? '★';
$estado = ['pendiente' => ['Pendiente', 'alerta'], 'atendida' => ['Atendida', 'ok']];
?>
<div class="encabezado">
    <div><h1>Tarjeta de cliente</h1><p class="detalle">Cada cliente la recibe en su primera visita y suma un sello cada vez que viene. Diséñala tú o pide que te la personalicemos.</p></div>
</div>
<?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>
<div class="columnas-panel">
    <form method="post" action="/panel/tarjeta" class="tarjeta formulario">
        <?= Csrf::campo() ?>
        <input type="hidden" name="accion" value="guardar">
        <label class="casilla"><input type="checkbox" name="tarjeta_activa" value="1"<?= $a['tarjeta_activa'] === '1' ? ' checked' : '' ?>> Usar tarjeta de cliente</label>
        <p class="ayuda">Si la apagas, las tarjetas que ya entregaste se conservan, pero dejan de sumar sellos y no se muestran.</p>
        <div class="en-fila">
            <label>Nombre de la tarjeta <input name="tarjeta_titulo" maxlength="60" value="<?= e($a['tarjeta_titulo']) ?>"></label>
            <label>Sellos para el premio <input type="number" name="sellos_meta" min="2" max="30" value="<?= e($a['sellos_meta']) ?>"></label>
        </div>
        <label>Premio <input name="premio" maxlength="150" value="<?= e($a['premio']) ?>"></label>
        <label>Mensaje <input name="tarjeta_mensaje" maxlength="200" value="<?= e($a['tarjeta_mensaje']) ?>"></label>
        <div class="campo">
            <span>Estilo</span>
            <div class="opciones-caja">
                <?php foreach (Apariencia::ESTILOS_TARJETA as $k => $n): ?>
                    <label class="opcion-caja"><input type="radio" name="tarjeta_estilo" value="<?= e($k) ?>"<?= $a['tarjeta_estilo'] === $k ? ' checked' : '' ?>><span><?= e($n) ?></span></label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="campo">
            <span>Símbolo del sello</span>
            <div class="opciones-caja">
                <?php foreach (Apariencia::ICONOS as $k => $s): ?>
                    <label class="opcion-caja"><input type="radio" name="tarjeta_icono" value="<?= e($k) ?>"<?= $a['tarjeta_icono'] === $k ? ' checked' : '' ?>><span><?= e($s) ?></span></label>
                <?php endforeach; ?>
            </div>
        </div>
        <fieldset class="selector-colores">
            <legend>Color de la tarjeta</legend>
            <label class="muestra-libre"><input type="radio" name="tarjeta_color_modo" value="marca"<?= $a['tarjeta_color'] === '' ? ' checked' : '' ?>> El de mi marca</label>
            <label class="muestra-libre"><input type="radio" name="tarjeta_color_modo" value="propio"<?= $a['tarjeta_color'] !== '' ? ' checked' : '' ?>> Otro: <input type="color" name="tarjeta_color" value="<?= e($a['tarjeta_color'] ?: $a['color_marca']) ?>"></label>
        </fieldset>
        <button class="boton" type="submit">Guardar tarjeta</button>
    </form>

    <div class="lado">
        <p class="detalle">Así la ve tu cliente</p>
        <div class="tema-pro">
            <section class="tarjeta-cliente estilo-<?= e($a['tarjeta_estilo']) ?>">
                <div class="tc-cabeza"><p class="tc-negocio"><?= e($a['negocio_nombre']) ?></p></div>
                <span class="tc-titulo"><?= e($a['tarjeta_titulo']) ?></span>
                <h2>Valentina</h2>
                <div class="sellos" role="img" aria-label="Ejemplo con 3 sellos">
                    <?php for ($i = 1; $i <= $meta; $i++): ?><span class="sello<?= $i <= 3 ? ' lleno' : '' ?>"><?= $i <= 3 ? e($simbolo) : e($i) ?></span><?php endfor; ?>
                </div>
                <p class="tc-premio">Te faltan <?= e($meta - 3) ?> visitas para ganar: <strong><?= e($a['premio']) ?></strong>.</p>
                <p class="tc-pie"><?= e($a['tarjeta_mensaje']) ?></p>
            </section>
        </div>

        <form method="post" action="/panel/tarjeta" class="tarjeta formulario">
            <?= Csrf::campo() ?>
            <input type="hidden" name="accion" value="solicitar">
            <h3><?= icono('paleta') ?> ¿Prefieres que te la diseñemos?</h3>
            <p class="detalle">Cuéntanos qué te gustaría y te escribimos. Puedes pedir también el diseño de tu página.</p>
            <label>Qué quieres
                <select name="tipo"><?php foreach (Solicitudes::TIPOS as $k => $n): ?><option value="<?= e($k) ?>"><?= e($n) ?></option><?php endforeach; ?></select>
            </label>
            <label>Tu idea <textarea name="mensaje" rows="3" maxlength="2000" required placeholder="Colores, estilo, alguna referencia que te guste…"></textarea></label>
            <button class="boton secundario" type="submit">Enviar solicitud</button>
        </form>
        <?php if ($solicitudes): ?>
            <section class="tarjeta">
                <h3>Tus solicitudes</h3>
                <?php foreach ($solicitudes as $s): ?>
                    <div class="pregunta"><div class="pregunta-texto"><strong><?= e(Solicitudes::TIPOS[$s['tipo']] ?? $s['tipo']) ?></strong><span class="detalle"><?= e(date('d-m-Y', strtotime($s['creado_en']))) ?></span></div><span class="etiqueta <?= e($estado[$s['estado']][1] ?? '') ?>"><?= e($estado[$s['estado']][0] ?? $s['estado']) ?></span></div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>
</div>
