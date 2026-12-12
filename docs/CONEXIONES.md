# Mapa de conexiones pantalla ⇄ lógica (PHP)

Levantado por el agente **inventario** el 2026-12-12 sobre la rama `version-2-agenda`. Describe la realidad, no lo ideal.
Lo mantiene el cartógrafo de ahora en adelante.

## Qué es una "conexión" aquí
No hay API JSON ni `packages/contracts`. Según `docs/PERSONALIZACION.md`, una conexión es:

```
ruta HTTP (método + path, y el valor de "accion" si el mismo path atiende varias cosas)
  + campos que recibe (formulario POST o query GET)
  + clase/método de src/ que la atiende (llamado desde public/index.php)
  + vista de views/ que la muestra o que tiene el formulario/enlace
```

Cambiar la ruta o los campos que recibe = **cambio de contrato** → pedir confirmación.

### Reglas globales que aplican a todas
- **CSRF:** `public/index.php:81-84` valida `_csrf` en **todo** POST antes de enrutar (responde 419). Todos los formularios POST de `views/` incluyen `Csrf::campo()` (verificado con grep: 31 formularios `method="post"`, 31 `Csrf::campo()`, en 16 archivos). El `fetch` de `public/js/panel.js:130` envía el `FormData` del formulario, que trae `_csrf`.
- **Sesión:** todo `/panel` y `/panel/*` exige sesión (`index.php:138-141`, redirige a `/login`). `$uid` sale siempre de la sesión.
- Rutas que se atienden **antes** de iniciar sesión/CSRF (`index.php:46-77`): `/calendario.ics`, `/tema/{slug}.css`, `/imagen/…`. Ninguna escribe datos.
- Línea = línea de `public/index.php` donde empieza el bloque.

## Leyenda de estado
🔌 conectada (existe la ruta y alguna vista/JS la usa) · ❌ rota (la vista apunta a algo que no existe) · 🔧 sin uso (ruta sin consumidor)

No se encontraron conexiones ❌ ni 🔧 (ver "Alertas" al final).

---

## Dominio: perfil-publico
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| PUBL-01 | GET | `/` | — | `Usuarios::porSlug(EJEMPLO_SLUG)` | `publico/landing` | no | no | 104 | 🔌 |
| PUBL-02 | GET | `/{slug}` | — | `Usuarios::porSlug`, `Servicios::activos`, `Disponibilidad::horario`, `Ajustes::todos` | `publico/perfil` (+ `_hero`, `_servicio`) | no | no | 710 | 🔌 |

## Dominio: auth
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| AUTH-01 | GET | `/login` | — | — (redirige a `/panel` si hay sesión) | `login` | no | no | 115 | 🔌 |
| AUTH-02 | POST | `/login` | `correo`, `clave` | `Auth::intentar`, `Auth::bloqueado` | `login` | sí | no | 120 | 🔌 |
| AUTH-03 | POST | `/salir` | — | `Auth::salir` | `layout` (botón salir) | sí | no* | 131 | 🔌 |
| AUTH-04 | POST | `/panel/perfil` accion=`clave` | `actual`, `nueva` | `Auth::cambiarClave` | `admin/perfil` | sí | sí | 318 | 🔌 |

\* `/salir` no exige sesión; sin sesión simplemente la destruye y redirige.

## Dominio: reservas
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| RESV-01 | GET | `/panel` | `canceladas` (query) | `Reservas::desde`, `Reservas::porMarcar`, `Reservas::resumen` | `admin/reservas` (+ `_cita`, `_asistencia`) | no | sí | 145 | 🔌 |
| RESV-02 | POST | `/panel/reservas/{id}/cancelar` | — | `Reservas::porId`, `Reservas::cancelar`, `Avisos::cancelacion` | `admin/_cita` | sí | sí | 158 | 🔌 |
| RESV-03 | POST | `/panel/reservas/{id}/asistencia` | `valor` (asistio/no_asistio/pendiente), `volver` | `Reservas::marcarAsistencia` (→ `Tarjetas::sumarSello/quitarSello`) | `admin/_asistencia` | sí | sí | 169 | 🔌 |
| RESV-04 | GET | `/{slug}/reservar` | `servicio`, `fecha` (query) | `Servicios::buscar`, `Disponibilidad::proximosDias/horasLibres`, `Descuentos::visibles` (closure `$precioPublico`) | `publico/reservar` (+ `_calendario`, `_resumen`, `_pasos`) | no | no | 727 | 🔌 |
| RESV-05 | GET | `/{slug}/reservar/datos` | `servicio`, `fecha`, `hora` (query) | `Disponibilidad::horasLibres`, `Clientes::porToken` (cookie), `Campos::activos`, `Descuentos::hayCodigos` | `publico/datos` (+ `_campo`) | no | no | 748 | 🔌 |
| RESV-06 | POST | `/{slug}/reservar` | `servicio`, `fecha`, `hora`, `nombre`, `correo`, `telefono`, `comentario`, `codigo`, `recordar`, campos propios | `Clientes::validar`, `Campos::validarPredeterminados/validarRespuestas`, `Descuentos::esPrimeraVisita/elegir`, `Clientes::guardar`, `Reservas::crear`, `Clientes::guardarExtras`, `Avisos::confirmacion` | `publico/datos` | sí | no | 766 | 🔌 |
| RESV-07 | GET | `/reserva/{codigo}` | — | `Reservas::porCodigo`, `Tarjetas::deCliente` | `publico/reserva` | no | no (token) | 665 | 🔌 |
| RESV-08 | POST | `/reserva/{codigo}` | — (cancela) | `Reservas::modificable`, `Reservas::cancelar`, `Avisos::cancelacion` | `publico/reserva` | sí | no (token) | 655 | 🔌 |
| RESV-09 | GET | `/reserva/{codigo}/cambiar` | `fecha` (query) | `Reservas::puedeCambiarHora`, `Disponibilidad::proximosDias/horasLibres` | `publico/cambiar` (+ `_calendario`) | no | no (token) | 623 | 🔌 |
| RESV-10 | POST | `/reserva/{codigo}/cambiar` | `fecha`, `hora` | `Reservas::reprogramar`, `Avisos::cambio` | `publico/_calendario` (form `formHora`) | sí | no (token) | 629 | 🔌 |

## Dominio: disponibilidad (horario)
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| HORA-01 | GET | `/panel/horario` | — | `Disponibilidad::horario`, `Disponibilidad::bloqueados` | `admin/horario` | no | sí | 275 | 🔌 |
| HORA-02 | POST | `/panel/horario` accion=`horario` | `tramos[dia][n][inicio,fin]`, `paso_min`, `aviso_min_horas`, `dias_max_adelante` | validación en `index.php:233-254` + `Disponibilidad::guardarHorario`, `Ajustes::guardar` | `admin/horario` | sí | sí | 233 | 🔌 |
| HORA-03 | POST | `/panel/horario` accion=`bloquear` | `fecha`, `motivo` | `Disponibilidad::fechaValida`, `Disponibilidad::bloquear` | `admin/horario` | sí | sí | 261 | 🔌 |
| HORA-04 | POST | `/panel/horario` accion=`desbloquear` | `fecha` | `Disponibilidad::desbloquear` | `admin/horario` | sí | sí | 269 | 🔌 |

## Dominio: servicios
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| SERV-01 | GET | `/panel/servicios` | `editar` (query) | `Servicios::todos`, `Servicios::buscar` | `admin/servicios` | no | sí | 209 | 🔌 |
| SERV-02 | POST | `/panel/servicios` | `id`, `nombre`, `descripcion`, `duracion_min`, `precio`, `activo`, `orden` | `Servicios::validar`, `Servicios::crear/actualizar` | `admin/servicios` | sí | sí | 212 | 🔌 |

## Dominio: clientes
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| CLIE-01 | GET | `/panel/clientes` | `q` (query) | `Clientes::listar` | `admin/clientes` | no | sí | 186 | 🔌 |
| CLIE-02 | GET | `/panel/clientes/{id}` | — | `Clientes::porId`, `Tarjetas::deCliente`, `Clientes::historial` | `admin/cliente` | no | sí | 192 | 🔌 |
| CLIE-03 | POST | `/{slug}/olvidar` | `volver` | — (`setcookie` directo en `index.php:721`) | `publico/datos` | sí | no | 720 | 🔌 |

## Dominio: tarjetas
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| TARJ-01 | GET | `/panel/tarjeta` | `usuario` (query, solo rol admin) | `Ajustes::todos`, `Solicitudes::deUsuario`, `TarjetaSvg::render` | `admin/tarjeta` | no | sí | 492 | 🔌 |
| TARJ-02 | POST | `/panel/tarjeta/vista` | campos `tarjeta_*`, `sellos_meta`, `muestra` | `TarjetaSvg::desdeFormulario`, `TarjetaSvg::render` (devuelve HTML) | `public/js/panel.js:130` (fetch a `data-vista`) | sí | sí | 506 | 🔌 |
| TARJ-03 | POST | `/panel/tarjeta` accion=`guardar` | `tarjeta_activa`, `sellos_meta`, `tarjeta_titulo`, `tarjeta_mensaje`, `tarjeta_premios`, `tarjeta_color`, `tarjeta_fondo`, `tarjeta_texto`, `tarjeta_icono`, `tarjeta_marco`, `tarjeta_cabecera`, `tarjeta_capa`, `tarjeta_numeros`, `tarjeta_etiqueta`, `tarjeta_premio_color`… | `TarjetaSvg::desdeFormulario`, `Ajustes::guardar` | `admin/tarjeta` | sí | sí | 523 | 🔌 |
| TARJ-04 | POST | `/panel/tarjeta` accion=`subir` | `imagen` (archivo) | `Imagenes::subir`, `Imagenes::borrar`, `Ajustes::guardar` | `admin/tarjeta` | sí | sí | 530 | 🔌 |
| TARJ-05 | POST | `/panel/tarjeta` accion=`quitar` | — | `Imagenes::borrar`, `Ajustes::guardar` | `admin/tarjeta` | sí | sí | 543 | 🔌 |
| TARJ-06 | POST | `/panel/clientes/{id}` accion=`canjear` | — | `Tarjetas::canjear` | `admin/cliente` | sí | sí | 195 | 🔌 |
| TARJ-07 | GET | `/tarjeta/{codigo}` | — | `Tarjetas::porCodigo`, `Ajustes::todos` | `publico/tarjeta` | no | no (token) | 594 | 🔌 |

Nota: TARJ-01/03/04/05 aceptan `?usuario={id}` y, si quien entra es `rol=admin`, operan sobre la tarjeta de **otro** profesional (`index.php:494-499`). Intencional ("cuando se la piden").

## Dominio: descuentos
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| DESC-01 | GET | `/panel/descuentos` | `editar` (query) | `Descuentos::todos`, `Descuentos::buscar`, `Servicios::todos` | `admin/descuentos` | no | sí | 463 | 🔌 |
| DESC-02 | POST | `/panel/descuentos` accion=`guardar` | `id`, `nombre`, `tipo`, `valor`, `codigo`, `servicio_id`, `solo_primera`, `desde`, `hasta`, `activo` | `Descuentos::validar`, `Descuentos::crear/actualizar` | `admin/descuentos` | sí | sí | 477 | 🔌 |
| DESC-03 | POST | `/panel/descuentos` accion=`eliminar` | `id` | `Descuentos::buscar`, `Descuentos::eliminar` | `admin/descuentos` | sí | sí | 472 | 🔌 |

Nota: en DESC-02 cualquier `accion` distinta de `eliminar` se trata como guardar (`index.php:477`).

## Dominio: apariencia
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| APAR-01 | GET | `/panel/apariencia` | — | `Ajustes::todos`, `Servicios::activos` | `admin/apariencia` | no | sí | 347 | 🔌 |
| APAR-02 | POST | `/panel/apariencia` accion=`guardar` | `color_paleta`, `color_libre`, `fondo`, `fuente`, `esquinas`, `bienvenida`, `texto_boton`, `politicas`, `mensaje_confirmacion`, `mostrar_precios`, `mostrar_duracion`, `permitir_cambios` | validación en `index.php:375-392` + `Apariencia::colorValido`, `Apariencia::aviso`, `Ajustes::guardar` | `admin/apariencia` | sí | sí | 374 | 🔌 |
| APAR-03 | GET | `/tema/{slug}.css` | — | `Usuarios::porSlug`, `Apariencia::css` | `layout` (`<link>`) | no | no | 59 | 🔌 |

## Dominio: imagenes
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| IMAG-01 | POST | `/panel/apariencia` accion=`subir` | `tipo` (foto/logo/portada), `imagen` (archivo) | `Imagenes::subir`, `Imagenes::borrar`, `Ajustes::guardar` | `admin/apariencia` | sí | sí | 353 | 🔌 |
| IMAG-02 | POST | `/panel/apariencia` accion=`quitar` | `tipo` | `Imagenes::borrar`, `Ajustes::guardar` | `admin/apariencia` | sí | sí | 366 | 🔌 |
| IMAG-03 | GET | `/imagen/{uid}/{tipo}-{hex16}.webp` | — | `Imagenes::enviar` | `<img src>` vía `Imagenes::url` en `layout`, `_hero`, `_resumen`, `admin/apariencia`, `admin/cliente`, `publico/tarjeta` | no | no | 72 | 🔌 |

## Dominio: formulario (campos)
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| CAMP-01 | GET | `/panel/formulario` | `editar` (query) | `Campos::todos`, `Campos::buscar`, `Ajustes::todos` | `admin/formulario` | no | sí | 409 | 🔌 |
| CAMP-02 | POST | `/panel/formulario` accion=`predeterminados` | `campo_telefono`, `etiqueta_telefono`, `campo_comentario`, `etiqueta_comentario` | validación en `index.php:416-420` + `Ajustes::guardar` | `admin/formulario` | sí | sí | 415 | 🔌 |
| CAMP-03 | POST | `/panel/formulario` accion=`guardar` | `id`, `etiqueta`, `tipo`, `opciones`, `ayuda`, `obligatorio`, `activo` | `Campos::validarDefinicion`, `Campos::crear/actualizar` | `admin/formulario` | sí | sí | 424 | 🔌 |
| CAMP-04 | POST | `/panel/formulario` accion=`sugerido` | `clave` | `Campos::crearSugerido` | `admin/formulario` | sí | sí | 439 | 🔌 |
| CAMP-05 | POST | `/panel/formulario` accion=`eliminar` | `id` | `Campos::eliminar` | `admin/formulario` | sí | sí | 447 | 🔌 |
| CAMP-06 | POST | `/panel/formulario` accion=`subir`/`bajar` | `id` | `Campos::mover` | `admin/formulario` | sí | sí | 451 | 🔌 |

## Dominio: avisos-correo
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| AVIS-01 | GET | `/panel/correo-ejemplo` | `tipo` (confirmacion/cambio/cancelacion/recordatorio) | `Avisos::html` → `CorreoHtml::render` | sin vista (enlace en `admin/apariencia:100`) | no | sí | 331 | 🔌 |

Fuera de HTTP: `bin/recordatorios.php` → `Avisos::enviarRecordatorios` (cron cada 15 min). Los avisos de confirmación/cambio/cancelación se disparan desde RESV-02, RESV-06, RESV-08 y RESV-10. Todo pasa por `Mailer` con driver `log` (no se envía nada real).

## Dominio: calendario
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| CALE-01 | GET | `/calendario.ics` | `token` (40 hex) | `Usuarios::porTokenCalendario`, `Reservas::desde`, `Calendario::ics` | sin vista (enlace mostrado en `admin/perfil`) | no | no (token) | 46 | 🔌 |
| CALE-02 | GET | `/reserva/{codigo}.ics` | — | `Reservas::porCodigo`, `Calendario::ics` | sin vista (enlace en `publico/reserva:43`) | no | no (token) | 615 | 🔌 |
| CALE-03 | POST | `/panel/perfil` accion=`token` | — | `Ajustes::guardar(token_calendario)` | `admin/perfil` | sí | sí | 314 | 🔌 |

## Dominio: solicitudes
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| SOLI-01 | POST | `/panel/tarjeta` accion=`solicitar` | `tipo`, `mensaje` | `Solicitudes::crear` (+ `Mailer` a `ADMIN_CORREO`) | `admin/tarjeta` | sí | sí | 551 | 🔌 |
| SOLI-02 | GET | `/panel/solicitudes` | — | `Solicitudes::todas` (solo `rol=admin`, si no 404) | `admin/solicitudes` | no | sí (admin) | 576 | 🔌 |
| SOLI-03 | POST | `/panel/solicitudes` | `id`, `estado` | `Solicitudes::marcar` (solo admin) | `admin/solicitudes` | sí | sí (admin) | 580 | 🔌 |

## Dominio: ajustes (datos y cuenta)
| ID | Método | Ruta | Campos | Atiende | Vista | CSRF | Sesión | Línea | Estado |
|---|---|---|---|---|---|---|---|---|---|
| AJUS-01 | GET | `/panel/perfil` | — | `Ajustes::todos` | `admin/perfil` | no | sí | 326 | 🔌 |
| AJUS-02 | POST | `/panel/perfil` accion=`perfil` | `negocio_nombre`, `profesional_nombre`, `profesion`, `descripcion`, `zona`, `direccion`, `telefono`, `whatsapp`, `instagram`, `recordatorio_horas`, `slug` | validación en `index.php:289-305` + `Slug::desde/libre`, `Ajustes::guardar`, `Usuarios::cambiarSlug` | `admin/perfil` | sí | sí | 288 | 🔌 |

---

## Totales
- 15 dominios, **56 conexiones** (42 pares método+path distintos; varios POST comparten path y se distinguen por `accion`).
- 🔌 56 · ❌ 0 · 🔧 0.

## Alertas
- Ninguna vista enlaza a una ruta inexistente (revisados todos los `href`, `action`, `src` y `data-vista` de `views/` y `public/js/panel.js`).
- `GET /panel/tarjeta/vista` responde 404 a propósito (solo POST).
- `POST /{slug}` (sin subruta) y cualquier `accion` desconocida en el panel no hacen nada y vuelven a mostrar la página o 404.
- Ninguna conexión tiene prueba HTTP: `tests/pruebas.php` prueba las clases de `src/`, no `public/index.php`. Ver cobertura en `docs/INVENTARIO.md`.
