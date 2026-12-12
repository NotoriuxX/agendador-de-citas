// Pequeñas ayudas del panel: copiar enlaces, confirmar antes de borrar y vista previa de la apariencia.
(function () {
    'use strict';

    document.addEventListener('click', function (ev) {
        var copiar = ev.target.closest('[data-copiar]');
        if (copiar) {
            var campo = document.getElementById(copiar.getAttribute('data-copiar'));
            if (campo) {
                var texto = campo.value;
                var listo = function () {
                    var antes = copiar.textContent;
                    copiar.textContent = '¡Copiado!';
                    setTimeout(function () { copiar.textContent = antes; }, 1600);
                };
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(texto).then(listo, function () { campo.select(); });
                } else {
                    campo.select();
                    document.execCommand('copy');
                    listo();
                }
            }
        }
    });

    document.addEventListener('submit', function (ev) {
        var boton = ev.submitter;
        var mensaje = boton && boton.getAttribute('data-confirmar');
        if (mensaje && !window.confirm(mensaje)) {
            ev.preventDefault();
        }
    });

    // Vista previa en vivo de la página de Apariencia.
    var vista = document.getElementById('vista-previa');
    var form = document.getElementById('form-apariencia');
    if (!vista || !form) {
        return;
    }

    function rgb(hex) {
        return [1, 3, 5].map(function (i) { return parseInt(hex.substr(i, 2), 16); });
    }
    function luminancia(hex) {
        var c = rgb(hex).map(function (v) {
            v /= 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
    }
    function mezclar(a, b, peso) {
        var x = rgb(a), y = rgb(b);
        return '#' + x.map(function (v, i) {
            var n = Math.round(v + (y[i] - v) * peso);
            return ('0' + n.toString(16)).slice(-2);
        }).join('');
    }
    function colorElegido() {
        var marcado = form.querySelector('input[name="color_paleta"]:checked');
        if (!marcado) { return null; }
        if (marcado.value === 'libre') {
            return form.querySelector('[data-color-libre]').value;
        }
        return marcado.getAttribute('data-color');
    }
    function poner(nombre, valor) { vista.style.setProperty(nombre, valor); }

    function actualizar() {
        var color = colorElegido();
        var fondo = form.querySelector('input[name="fondo"]:checked');
        var oscuro = fondo && fondo.value === 'oscuro';
        var tarjeta = '#ffffff';
        if (fondo) {
            var f = fondo.getAttribute('data-fondo').split(',');
            tarjeta = f[1];
            poner('--fondo', f[0]); poner('--tarjeta', f[1]); poner('--texto', f[2]); poner('--suave', f[3]); poner('--borde', f[4]);
        }
        if (color && /^#[0-9a-f]{6}$/i.test(color)) {
            poner('--acento', color);
            poner('--sobre-acento', luminancia(color) > 0.45 ? '#1a1a1a' : '#ffffff');
            poner('--acento-claro', oscuro ? mezclar(color, tarjeta, 0.75) : mezclar(color, '#ffffff', 0.88));
            poner('--acento-oscuro', mezclar(color, '#000000', 0.45));
            poner('--acento-texto', oscuro ? mezclar(color, '#ffffff', 0.45) : mezclar(color, '#000000', 0.15));
        }
        var fuente = form.querySelector('input[name="fuente"]:checked');
        if (fuente) { poner('--fuente-titulos', fuente.getAttribute('data-fuente')); }
        var esquinas = form.querySelector('input[name="esquinas"]:checked');
        if (esquinas) {
            var r = parseInt(esquinas.getAttribute('data-radio'), 10);
            poner('--radio', r + 'px');
            poner('--radio-chico', Math.max(4, Math.floor(r * 2 / 3)) + 'px');
        }
        var texto = form.querySelector('[data-vista="boton"]');
        if (texto) {
            vista.querySelectorAll('.servicio .boton').forEach(function (b) { b.textContent = texto.value || 'Reservar'; });
        }
    }

    form.addEventListener('input', actualizar);
    form.addEventListener('change', actualizar);
    var libre = form.querySelector('[data-color-libre]');
    if (libre) {
        libre.addEventListener('input', function () {
            var opcion = form.querySelector('input[name="color_paleta"][value="libre"]');
            if (opcion) { opcion.checked = true; }
        });
    }
})();

// Editor de la tarjeta de cliente: la vista previa la dibuja el servidor con lo que está en el formulario.
(function () {
    'use strict';
    var form = document.getElementById('form-tarjeta');
    var vista = document.getElementById('vista-tarjeta');
    if (!form || !vista) {
        return;
    }
    var muestra = document.getElementById('muestra-sellos');
    var valor = document.getElementById('muestra-valor');
    var espera = null;
    var turno = 0;

    function pedir() {
        clearTimeout(espera);
        espera = setTimeout(function () {
            var datos = new FormData(form);
            datos.set('muestra', muestra ? muestra.value : '3');
            var mio = ++turno;
            fetch(form.getAttribute('data-vista'), { method: 'POST', body: datos, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.text() : null; })
                .then(function (html) { if (html && mio === turno) { vista.innerHTML = html; } })
                .catch(function () {});
        }, 220);
    }

    form.addEventListener('input', pedir);
    form.addEventListener('change', pedir);
    if (muestra) {
        muestra.addEventListener('input', function () {
            if (valor) { valor.textContent = muestra.value; }
            pedir();
        });
        var meta = form.querySelector('[name="sellos_meta"]');
        if (meta) {
            meta.addEventListener('input', function () {
                var n = parseInt(meta.value, 10);
                if (n >= 2 && n <= 30) {
                    muestra.max = n;
                    if (parseInt(muestra.value, 10) > n) { muestra.value = n; valor.textContent = n; }
                }
            });
        }
    }
    document.querySelectorAll('[data-colores]').forEach(function (b) {
        b.addEventListener('click', function () {
            var c = b.getAttribute('data-colores').split(',');
            ['tarjeta_fondo', 'tarjeta_texto', 'tarjeta_color', 'tarjeta_premio_color'].forEach(function (n, i) {
                var campo = form.querySelector('[name="' + n + '"]');
                if (campo && c[i]) { campo.value = c[i]; }
            });
            pedir();
        });
    });
})();
