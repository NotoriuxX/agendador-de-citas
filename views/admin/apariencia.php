<?php
use App\Apariencia;
use App\Csrf;
use App\Imagenes;

$a = $ajustes;
$uid = (int) $usuario['id'];
$colorLibre = !isset(Apariencia::PALETA[strtolower($a['color_marca'])]);
$imagenes = [
    'foto' => ['Foto de perfil', 'Cuadrada, se ve redonda. Tu cara o la de tu local.', 'redonda'],
    'logo' => ['Logo', 'Se muestra arriba de tu página y en la tarjeta de cliente. Mejor con fondo transparente.', 'logo'],
    'portada' => ['Portada', 'Imagen ancha de fondo arriba de tu página, como tu local o tu trabajo.', ''],
];
$fondosVista = [
    'claro' => ['#f6f5f3', '#ffffff', '#1f1d1b', '#6b6560', '#e6e1db'],
    'crema' => ['#f5efe6', '#fffdf9', '#2a231c', '#73685c', '#e7ddd0'],
    'oscuro' => ['#141316', '#1e1d21', '#f1eef2', '#a9a3ad', '#34323a'],
];
?>
<div class="encabezado">
    <div><h1>Apariencia</h1><p class="detalle">Cómo se ve tu página de reservas: tus imágenes, tus colores y tus textos.</p></div>
    <a class="boton secundario" href="/<?= e($usuario['slug']) ?>" target="_blank" rel="noopener"><?= icono('externo') ?> Ver mi página</a>
</div>
<?php foreach ($errores as $err): ?><p class="aviso aviso-error"><?= e($err) ?></p><?php endforeach; ?>

<div class="columnas-panel">
    <div>
        <section class="tarjeta">
            <h2>Imágenes</h2>
            <p class="detalle">JPG, PNG o WebP de hasta 2 MB. Las ajustamos al tamaño justo y les quitamos datos ocultos, como la ubicación de la foto.</p>
            <?php foreach ($imagenes as $tipo => [$titulo, $ayuda, $clase]): ?>
                <?php $url = Imagenes::url($uid, (string) $a[$tipo]); ?>
                <div class="subir-imagen">
                    <div class="vista-imagen <?= e($clase) ?>"><?php if ($url): ?><img src="<?= e($url) ?>" alt=""><?php else: ?><?= icono('imagen') ?><?php endif; ?></div>
                    <div>
                        <strong><?= e($titulo) ?></strong>
                        <p class="ayuda"><?= e($ayuda) ?></p>
                        <form method="post" action="/panel/apariencia" enctype="multipart/form-data">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="accion" value="subir">
                            <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
                            <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" required>
                            <button class="boton pequeno" type="submit"><?= $url ? 'Cambiar' : 'Subir' ?></button>
                        </form>
                        <?php if ($url): ?>
                            <form method="post" action="/panel/apariencia">
                                <?= Csrf::campo() ?>
                                <input type="hidden" name="accion" value="quitar">
                                <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
                                <button class="enlace peligro" type="submit" data-confirmar="¿Quitar esta imagen?">Quitar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <form method="post" action="/panel/apariencia" class="tarjeta formulario" id="form-apariencia">
            <?= Csrf::campo() ?>
            <input type="hidden" name="accion" value="guardar">
            <h2>Colores y estilo</h2>
            <fieldset class="selector-colores">
                <legend>Color de tu marca</legend>
                <?php foreach (Apariencia::PALETA as $hex => $nombre): ?>
                    <label class="muestra" title="<?= e($nombre) ?>"><input type="radio" name="color_paleta" value="<?= e($hex) ?>" data-color="<?= e($hex) ?>"<?= strtolower($a['color_marca']) === $hex ? ' checked' : '' ?>><span class="color-<?= e(substr($hex, 1)) ?>"></span><span class="oculto-visual"><?= e($nombre) ?></span></label>
                <?php endforeach; ?>
                <label class="muestra-libre"><input type="radio" name="color_paleta" value="libre"<?= $colorLibre ? ' checked' : '' ?>> Otro: <input type="color" name="color_libre" value="<?= e($a['color_marca']) ?>" data-color-libre></label>
            </fieldset>
            <?php if ($aviso = Apariencia::aviso($a['color_marca'])): ?><p class="aviso aviso-alerta"><?= e($aviso) ?></p><?php endif; ?>
            <div class="campo">
                <span>Fondo</span>
                <div class="opciones-caja">
                    <?php foreach (Apariencia::FONDOS as $k => $n): ?>
                        <label class="opcion-caja"><input type="radio" name="fondo" value="<?= e($k) ?>" data-fondo="<?= e(implode(',', $fondosVista[$k])) ?>"<?= $a['fondo'] === $k ? ' checked' : '' ?>><span><?= e($n) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="campo">
                <span>Letra de los títulos</span>
                <div class="opciones-caja">
                    <?php foreach (Apariencia::FUENTES as $k => [$n, $pila]): ?>
                        <label class="opcion-caja"><input type="radio" name="fuente" value="<?= e($k) ?>" data-fuente="<?= e($pila) ?>"<?= $a['fuente'] === $k ? ' checked' : '' ?>><span class="fuente-<?= e($k) ?>"><?= e($n) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="campo">
                <span>Esquinas</span>
                <div class="opciones-caja">
                    <?php foreach (Apariencia::ESQUINAS as $k => [$n, $px]): ?>
                        <label class="opcion-caja"><input type="radio" name="esquinas" value="<?= e($k) ?>" data-radio="<?= e($px) ?>"<?= $a['esquinas'] === $k ? ' checked' : '' ?>><span><?= e($n) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>

            <h2>Textos de tu página</h2>
            <label>Frase de bienvenida <span class="opcional">(opcional)</span><input name="bienvenida" maxlength="200" value="<?= e($a['bienvenida']) ?>" placeholder="Uñas cuidadas, sin apuro." data-vista="bienvenida"></label>
            <label>Texto del botón de reservar <input name="texto_boton" maxlength="30" value="<?= e($a['texto_boton']) ?>" data-vista="boton"></label>
            <label>Políticas <span class="opcional">(cancelación, atrasos, abonos)</span><textarea name="politicas" rows="3" maxlength="1000"><?= e($a['politicas']) ?></textarea></label>
            <label>Mensaje al confirmar <span class="opcional">(lo ve el cliente al reservar y en su correo)</span><textarea name="mensaje_confirmacion" rows="2" maxlength="600" placeholder="Llega 5 minutos antes. Estacionamiento en la calle."><?= e($a['mensaje_confirmacion']) ?></textarea></label>
            <p class="ayuda">Tus clientes reciben un correo con tu color de marca. <a href="/panel/correo-ejemplo" target="_blank" rel="noopener">Ver cómo se ve</a></p>

            <h2>Qué se muestra</h2>
            <label class="casilla"><input type="checkbox" name="mostrar_precios" value="1"<?= $a['mostrar_precios'] === '1' ? ' checked' : '' ?>> Mostrar precios</label>
            <label class="casilla"><input type="checkbox" name="mostrar_duracion" value="1"<?= $a['mostrar_duracion'] === '1' ? ' checked' : '' ?>> Mostrar duración de cada servicio</label>
            <label class="casilla"><input type="checkbox" name="permitir_cambios" value="1"<?= $a['permitir_cambios'] === '1' ? ' checked' : '' ?>> El cliente puede cambiar o cancelar su hora desde su enlace</label>
            <button class="boton" type="submit">Guardar apariencia</button>
        </form>
    </div>

    <div class="lado lado-fijo">
        <p class="detalle">Vista previa</p>
        <div class="marco-vista tema-pro" id="vista-previa">
            <div class="marco-vista-barra"><i></i><i></i><i></i></div>
            <?= App\Vista::render('publico/_hero', ['negocio' => $a, 'pro' => ['id' => $uid], 'sinBotonHero' => false]) ?>
            <ul class="servicios">
                <?php foreach (array_slice($servicios, 0, 2) as $s): ?>
                    <?= App\Vista::render('publico/_servicio', ['s' => $s, 'a' => $a, 'descuentos' => [], 'urlReservar' => '#']) ?>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
