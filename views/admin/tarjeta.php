<?php
use App\Csrf;
use App\Solicitudes;
use App\TarjetaSvg;

$a = $ajustes;
$col = TarjetaSvg::colores($a);
$meta = max(2, (int) $a['sellos_meta']);
$estado = ['pendiente' => ['Pendiente', 'alerta'], 'atendida' => ['Atendida', 'ok']];
$marcar = fn (string $k, string $v) => $a[$k] === $v ? ' checked' : '';
$radios = function (string $nombre, array $lista) use ($marcar): string {
    $h = '';
    foreach ($lista as $k => $n) {
        $texto = is_array($n) ? $n[0] : $n;
        $h .= '<label class="opcion-caja"><input type="radio" name="' . e($nombre) . '" value="' . e($k) . '"' . $marcar($nombre, (string) $k) . '><span>' . e($texto) . '</span></label>';
    }
    return $h;
};
?>
<div class="encabezado">
    <div>
        <h1>Tarjeta de cliente</h1>
        <p class="detalle"><?php if ($ajeno): ?>Estás diseñando la tarjeta de <strong><?= e($ajeno['nombre']) ?></strong>.<?php else: ?>Tus clientes la reciben en su primera visita y suman un sello cada vez que vienen.<?php endif; ?></p>
    </div>
</div>
<?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>

<div class="columnas-panel tarjeta-editor">
    <form method="post" action="/panel/tarjeta<?= e($sufijo) ?>" class="formulario" id="form-tarjeta" data-vista="/panel/tarjeta/vista<?= e($sufijo) ?>">
        <?= Csrf::campo() ?>
        <input type="hidden" name="accion" value="guardar">

        <section class="tarjeta">
            <label class="casilla"><input type="checkbox" name="tarjeta_activa" value="1"<?= $a['tarjeta_activa'] === '1' ? ' checked' : '' ?>> Usar tarjeta de cliente</label>
            <div class="en-fila">
                <label>Sellos para el premio <input type="number" name="sellos_meta" min="2" max="30" value="<?= e($a['sellos_meta']) ?>"></label>
                <label>Premio al completarla <input name="premio" maxlength="150" value="<?= e($a['premio']) ?>" required></label>
            </div>
            <label>Premios en el camino <span class="opcional">opcional</span>
                <textarea name="tarjeta_premios" rows="2" maxlength="400" placeholder="3 = 10% de descuento"><?= e($a['tarjeta_premios']) ?></textarea>
            </label>
            <p class="ayuda">Uno por línea: el número del sello y lo que gana. Esos sellos se destacan en la tarjeta.</p>
        </section>

        <details class="tarjeta seccion" open>
            <summary>Textos</summary>
            <div class="en-fila">
                <label>Título <input name="tarjeta_titulo" maxlength="40" value="<?= e($a['tarjeta_titulo']) ?>"></label>
                <label>Cómo llamas a tus clientes <input name="tarjeta_etiqueta" maxlength="20" value="<?= e($a['tarjeta_etiqueta']) ?>" placeholder="Clienta, Paciente…"></label>
            </div>
            <label>Mensaje al pie <input name="tarjeta_mensaje" maxlength="140" value="<?= e($a['tarjeta_mensaje']) ?>"></label>
            <label class="casilla"><input type="checkbox" name="tarjeta_cabecera" value="1"<?= $a['tarjeta_cabecera'] !== '0' ? ' checked' : '' ?>> Mostrar el nombre del negocio y el título</label>
        </details>

        <details class="tarjeta seccion" open>
            <summary>Sellos</summary>
            <div class="campo">
                <span>Ícono</span>
                <div class="iconos-sello">
                    <?php foreach (TarjetaSvg::ICONOS as $k => $n): ?>
                        <label class="opcion-icono" title="<?= e($n) ?>"><input type="radio" name="tarjeta_icono" value="<?= e($k) ?>"<?= $marcar('tarjeta_icono', $k) ?>>
                            <span><?php if ($k === 'logo' || $k === 'inicial'): ?><small><?= e($n) ?></small><?php else: ?><?= TarjetaSvg::icono($k) ?><span class="oculto-visual"><?= e($n) ?></span><?php endif; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="campo"><span>Forma</span><div class="opciones-caja"><?= $radios('tarjeta_forma', TarjetaSvg::FORMAS) ?></div></div>
            <label class="casilla"><input type="checkbox" name="tarjeta_numeros" value="1"<?= $a['tarjeta_numeros'] !== '0' ? ' checked' : '' ?>> Mostrar el número en los sellos vacíos</label>
        </details>

        <details class="tarjeta seccion">
            <summary>Diseño y colores</summary>
            <div class="campo"><span>Distribución</span><div class="opciones-caja"><?= $radios('tarjeta_diseno', TarjetaSvg::DISENOS) ?></div></div>
            <div class="campo">
                <span>Combinaciones listas</span>
                <div class="combinaciones">
                    <?php foreach (TarjetaSvg::COMBINACIONES as $k => [$n, $f, $t, $s, $p]): ?>
                        <button type="button" class="combinacion" data-colores="<?= e("$f,$t,$s,$p") ?>"><?= TarjetaSvg::muestraColores([$f, $s, $p]) ?><?= e($n) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="colores-tarjeta">
                <label>Fondo <input type="color" name="tarjeta_fondo" value="<?= e($col['fondo']) ?>"></label>
                <label>Texto <input type="color" name="tarjeta_texto" value="<?= e($col['texto']) ?>"></label>
                <label>Sellos <input type="color" name="tarjeta_color" value="<?= e($col['sello']) ?>"></label>
                <label>Premios <input type="color" name="tarjeta_premio_color" value="<?= e($col['premio']) ?>"></label>
            </div>
            <div class="campo"><span>Letra</span><div class="opciones-caja"><?= $radios('tarjeta_fuente', TarjetaSvg::FUENTES) ?></div></div>
            <div class="campo"><span>Adorno</span><div class="opciones-caja"><?= $radios('tarjeta_decoracion', TarjetaSvg::DECORACIONES) ?></div></div>
            <label class="casilla"><input type="checkbox" name="tarjeta_marco" value="1"<?= $a['tarjeta_marco'] !== '0' ? ' checked' : '' ?>> Marco fino alrededor</label>
            <?php if ($a['tarjeta_imagen'] !== ''): ?>
                <label>Velo de color sobre la foto de fondo
                    <input type="range" name="tarjeta_capa" min="0" max="90" step="5" value="<?= e($a['tarjeta_capa']) ?>">
                </label>
            <?php else: ?>
                <input type="hidden" name="tarjeta_capa" value="<?= e($a['tarjeta_capa']) ?>">
            <?php endif; ?>
        </details>

        <button class="boton grande" type="submit">Guardar tarjeta</button>
    </form>

    <div class="lado lado-fijo">
        <div id="vista-tarjeta" class="vista-tarjeta" aria-live="polite"><?= $vistaTarjeta ?></div>
        <label class="muestra-sellos">Ver con <output id="muestra-valor" for="muestra-sellos">3</output> sellos
            <input type="range" id="muestra-sellos" min="0" max="<?= e($meta) ?>" value="3">
        </label>

        <form method="post" action="/panel/tarjeta<?= e($sufijo) ?>" enctype="multipart/form-data" class="tarjeta formulario">
            <?= Csrf::campo() ?>
            <h3>¿Ya tienes una tarjeta impresa?</h3>
            <p class="detalle">Sube una foto de tu tarjeta y la usamos de fondo. Si el nombre y el título ya vienen en la foto, apágalos en Textos.</p>
            <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp">
            <div class="en-fila">
                <button class="boton secundario" type="submit" name="accion" value="subir">Subir foto</button>
                <?php if ($a['tarjeta_imagen'] !== ''): ?><button class="boton peligro-suave" type="submit" name="accion" value="quitar">Quitar foto</button><?php endif; ?>
            </div>
        </form>

        <?php if (!$ajeno): ?>
            <details class="tarjeta seccion">
                <summary>Prefiero que me la diseñen</summary>
                <form method="post" action="/panel/tarjeta" class="formulario">
                    <?= Csrf::campo() ?>
                    <input type="hidden" name="accion" value="solicitar">
                    <label>Qué quieres
                        <select name="tipo"><?php foreach (Solicitudes::TIPOS as $k => $n): ?><option value="<?= e($k) ?>"><?= e($n) ?></option><?php endforeach; ?></select>
                    </label>
                    <label>Tu idea <textarea name="mensaje" rows="3" maxlength="2000" required placeholder="Colores, estilo, o cómo es tu tarjeta impresa…"></textarea></label>
                    <button class="boton secundario" type="submit">Enviar solicitud</button>
                </form>
                <?php foreach ($solicitudes as $s): ?>
                    <div class="pregunta"><div class="pregunta-texto"><strong><?= e(Solicitudes::TIPOS[$s['tipo']] ?? $s['tipo']) ?></strong><span class="detalle"><?= e(date('d-m-Y', strtotime($s['creado_en']))) ?></span></div><span class="etiqueta <?= e($estado[$s['estado']][1] ?? '') ?>"><?= e($estado[$s['estado']][0] ?? $s['estado']) ?></span></div>
                <?php endforeach; ?>
            </details>
        <?php endif; ?>
    </div>
</div>
