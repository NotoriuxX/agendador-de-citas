# Inventario del proyecto (estado real)

Levantado por el agente **inventario** el 2026-12-12, rama `version-2-agenda`. No se modificó código.
Fuentes: lectura de `public/index.php` completo, `src/*.php` (grep de SQL y firmas + lectura parcial), `views/` (grep de enlaces, formularios y llamadas), ambos esquemas completos, `tests/pruebas.php` (títulos y llamadas). Se ejecutó `php tests/pruebas.php`: **41 de 41 pruebas pasaron**.

Mapa de dominios: `registry.yaml`. Detalle de cada ruta: `docs/CONEXIONES.md`.

---

## 1. Tamaño
| Parte | Archivos | Líneas |
|---|---|---|
| `public/index.php` (rutas) | 1 | 820 |
| `src/` (lógica) | 26 | 3.065 (la mayor: `TarjetaSvg.php` 554) |
| `views/` (layout, login, error + 13 admin + 13 público) | 29 | 1.565 |
| `public/css/app.css` / `public/js/panel.js` | 2 | 650 / 165 |
| `database/` (2 esquemas + demo) | 3 | 129 + 147 + 247 |
| `bin/` | 2 | 68 |
| `tests/pruebas.php` | 1 | 584 (41 pruebas) |

- **15 dominios**, **56 conexiones** (42 pares método+path), **12 tablas**, 1 integración pendiente (Mailer, driver `log`).
- Sin dependencias externas (no hay Composer). No existen `src/Integraciones/` ni archivos `MODULE.md` (no se crearon: fuera del alcance pedido).

## 2. Tablas de BD y quién las consulta
| Tabla | Dueño (escribe) | Otros que la leen | Filtra por `usuario_id` |
|---|---|---|---|
| `usuarios` | `Usuarios` (crear, cambiarSlug), `Auth` (clave_hash) | `Slug::unico/libre`, JOIN en `Reservas::CONSULTA`, `Tarjetas::porCodigo`, `Solicitudes::todas`; `bin/instalar.php:32` | n/a (es la tabla de profesionales) |
| `ajustes` | `Ajustes::guardar` (solo claves de `POR_DEFECTO`) | `Ajustes::todos` (casi todos los dominios), `Usuarios::porTokenCalendario` | sí (salvo búsqueda por token, intencional) |
| `servicios` | `Servicios` | JOIN en `Reservas`, `Clientes::historial`, `Descuentos::todos`, `Reservas::resumen` | sí |
| `horario_semanal` | `Disponibilidad::guardarHorario` | `Disponibilidad::horario/horasLibres` | sí |
| `dias_bloqueados` | `Disponibilidad::bloquear/desbloquear` | `Disponibilidad::bloqueados/horasLibres` | sí |
| `clientes` | `Clientes::guardar/guardarExtras` | `Reservas::CONSULTA`, `Descuentos::esPrimeraVisita`, `Tarjetas::porCodigo`, `Reservas::resumen` | sí, salvo `UPDATE` por id (ver §4.5) |
| `reservas` | `Reservas` (crear, reprogramar, cancelar, asistencia), `Avisos::enviarRecordatorios` (marca enviado), `database/demo.php` | `Disponibilidad::horasLibres`, `Clientes::listar/historial`, `Descuentos::esPrimeraVisita` | sí en panel; público por `codigo`; cron global |
| `campos_reserva` | `Campos` | — | sí |
| `tarjetas` | `Tarjetas` | `Clientes::listar` (LEFT JOIN), `Reservas::resumen` | sí |
| `intentos_login` | `Auth` | — | n/a (por IP) |
| `descuentos` | `Descuentos` | — | sí |
| `solicitudes` | `Solicitudes::crear/marcar` | `Solicitudes::todas/pendientes` (admin, globales) | `deUsuario` sí; `todas/pendientes/marcar` no (solo admin) |

## 3. Diferencias entre `schema.sqlite.sql` y `schema.mysql.sql`
Ambos tienen las mismas 12 tablas y las mismas columnas (comparados línea a línea). Diferencias:

| # | Diferencia | SQLite | MySQL | Riesgo |
|---|---|---|---|---|
| 1 | `CHECK` de valores permitidos | `reservas.estado IN (...)`, `reservas.asistencia IN (...)`, `descuentos.tipo IN (...)`, `descuentos.valor > 0`, `solicitudes.estado IN (...)` | **no existen** (solo hay CHECK en servicios y horario_semanal) | Medio: en producción la BD acepta estados inválidos; hoy lo frena solo el código (`Reservas::marcarAsistencia`, `Solicitudes::marcar`, `Descuentos::validar`) |
| 2 | Índices | solo `idx_reservas_inicio` | además `idx_campos_usuario (usuario_id, orden)`, `idx_intentos (ip, momento)`, `idx_descuentos_usuario` | Bajo (rendimiento en pruebas) |
| 3 | `DEFAULT ''` en TEXT | `servicios.descripcion`, `reservas.comentario`, `campos_reserva.opciones` tienen `DEFAULT ''` | `TEXT NOT NULL` **sin default** | Bajo hoy (todos los INSERT de `src/` y `demo.php` pasan el valor; verificado), pero un INSERT nuevo que lo omita falla solo en MySQL |
| 4 | Largo máximo | TEXT sin límite | `VARCHAR`/`CHAR` (nombre 150, correo 190, slug 80, telefono 30, codigo 16/40, motivo 255, tipo 20/30, ip 45…) | Bajo: el código valida casi todo. Excepción: `Usuarios::crear` no limita el correo a 190 (`src/Usuarios.php:9-21`), solo se usa desde `bin/instalar.php` |
| 5 | Llaves foráneas | `REFERENCES` en columna (activas por `PRAGMA foreign_keys = ON`, `src/Database.php:37`) | `FOREIGN KEY` explícitas | Ninguno. En **ninguno** de los dos `descuentos.servicio_id` tiene FK a `servicios` |
| 6 | Tipos de fecha | `creado_en TEXT` | `creado_en DATETIME` | Ninguno (inicio/fin son texto `CHAR(19)` en ambos) |
| 7 | Motor/charset | — | `InnoDB utf8mb4` | — |

Además, `src/Database.php:57-77` (`instalar`) agrega columnas faltantes con `ALTER TABLE` en ambas bases (migración implícita); no existe `database/migraciones/` como pide `PERSONALIZACION.md`.

## 4. Violaciones de capas y hallazgos

### 4.1 SQL fuera de `src/`
- `public/index.php`: **sin SQL** (verificado).
- `views/`: **sin SQL** directo (verificado).
- Scripts (aceptable, pero fuera de `src/`): `bin/instalar.php:32` (`SELECT COUNT(*) FROM usuarios`), `database/demo.php:199-200, 226-227, 234-237` (INSERT/SELECT/UPDATE en `reservas`).

### 4.2 Vistas que consultan la BD (a través de clases de `src/`)
| Archivo:línea | Llamada | Qué consulta |
|---|---|---|
| `views/layout.php:48` | `Solicitudes::pendientes()` | `COUNT(*)` global de `solicitudes` (solo se muestra a admin) |
| `views/admin/cliente.php:15` | `Campos::todos($uid)` | `campos_reserva` del profesional |
| `views/publico/perfil.php:26` | `Descuentos::visibles(...)` | `descuentos` (vía `Descuentos::todos`) por cada servicio |

Llamadas a `src/` desde vistas que **no** tocan BD (funciones puras): `Imagenes::url`, `TarjetaSvg::*`, `Descuentos::precioCon/etiqueta`, `Campos::leer`, `Clientes::extras`, `Reservas::modificable/puedeCambiarHora`, `Calendario::enlaceGoogle`, `Apariencia::version/aviso`, `Vista::render`. Además varias vistas leen `Config::get` (`layout.php:10`, `landing.php:4`, `admin/reservas.php:11`, `admin/perfil.php:5`, `admin/cliente.php:12`): no es BD, pero es lógica que podría venir del controlador.

### 4.3 Lógica de negocio en `public/index.php` (debería estar en `src/`)
`ESTRUCTURA-BACKEND.md` dice que `index.php` solo enruta y llama a `src/`. Hay validación y cálculo dentro:
- `index.php:233-254` validación de tramos del horario y reglas (`paso_min`, `aviso_min_horas`, `dias_max_adelante`).
- `index.php:289-305` validación del perfil (largos, `recordatorio_horas`, slug).
- `index.php:375-392` validación de apariencia.
- `index.php:416-420` validación de campos predeterminados.
- `index.php:682-704` closure `$precioPublico`: elige el descuento automático (duplica parte de `Descuentos::elegir`).
- `index.php:93-100, 721` manejo de la cookie "recordar cliente".
- `index.php:334-340` datos de ejemplo del correo de muestra.

### 4.4 HTML/CSS/JS inline
- `views/`: **ningún** `style=`, `<style>`, `<script>` inline ni `on*=` (verificado con grep). Solo `views/layout.php:28` carga `/js/panel.js` externo.
- `src/helpers.php:61-96` (`icono()`) devuelve SVG desde `src/`, que no está en la lista permitida (`Vista`, `CorreoHtml`, `TarjetaSvg`). Menor.
- `public/index.php:342`: `/panel/correo-ejemplo` reemplaza la CSP por una con `style-src 'unsafe-inline'` porque `CorreoHtml` usa estilos inline (requisito de los clientes de correo). Intencional y limitado a esa ruta del panel.

### 4.5 POST sin CSRF
**Ninguno.** El chequeo es global (`index.php:81`) y corre antes de cualquier ruta que escriba. Las tres rutas previas (`/calendario.ics`, `/tema/…`, `/imagen/…`) no escriben. Los 31 formularios POST de las vistas incluyen `Csrf::campo()` y el `fetch` de `panel.js:130` manda el token en el `FormData`.

### 4.6 Aislamiento entre profesionales (consultas del panel)
Todas las rutas `/panel*` toman `$uid` de la sesión y todas las consultas de los métodos que llaman filtran por `usuario_id` (revisadas las ~90 sentencias SQL de `src/`). **No se encontró ninguna fuga de datos entre profesionales.** Casos a anotar:

| Dónde | Qué pasa | Evaluación |
|---|---|---|
| `public/index.php:494-499` | Con `?usuario={id}` y `rol=admin`, `/panel/tarjeta` lee y **escribe** ajustes e imágenes de otro profesional | Intencional (comentario en código). Sin registro de quién cambió qué |
| `src/Solicitudes.php:50-68` (`todas`, `pendientes`, `marcar`) | Sin filtro por usuario | Intencional: protegido por `rol=admin` en `index.php:577` y `layout.php:46` |
| `src/Clientes.php:118` (`guardarExtras`) | `UPDATE clientes ... WHERE id = ?` sin `usuario_id` | Hoy seguro: solo se llama con el id que devuelve `Clientes::guardar($uid, …)`. Falta defensa en profundidad |
| `src/Reservas.php:206` | `UPDATE reservas SET asistencia ... WHERE id = ?` | Seguro: va después de un SELECT con `usuario_id` dentro de la misma transacción |
| `src/Clientes.php:87-91` (`listar`) | `LEFT JOIN tarjetas ON t.cliente_id = c.id` y subconsultas de `reservas` por `cliente_id`, sin `usuario_id` | Seguro: `clientes` ya está filtrado y `tarjetas.cliente_id` es UNIQUE |
| `src/Descuentos.php:20` (`todos`) | `LEFT JOIN servicios` sin `s.usuario_id` | Seguro: `Descuentos::validar` (l.67) exige que el servicio sea del profesional |
| `src/Avisos.php:113-117` | Recorre reservas de todos los profesionales | Intencional (cron `bin/recordatorios.php`) |

### 4.7 Otros hallazgos de seguridad (no son violaciones de capa)
- `Usuarios::porId` (`src/Usuarios.php:36`) no filtra `activo`: `/calendario.ics` (vía `porTokenCalendario`) sigue sirviendo el calendario de un profesional desactivado. Tampoco revisan `activo` `/reserva/{codigo}`, `/tarjeta/{codigo}` ni `/imagen/…`. No verifiqué si es intencional.
- `POST /{slug}/reservar` (`index.php:766`) no tiene límite de intentos: permite crear reservas/clientes en masa (el login sí tiene límite, `Auth::bloqueado`).
- Puntos fuertes verificados: consultas preparadas en todo `src/` (las interpolaciones son constantes o enteros: `Reservas.php:158`, `Database.php:73`), `session_regenerate_id` al entrar (`Auth.php:72`), cookie de sesión `httponly`+`samesite=Lax`, códigos privados de 16 hex validados con regex, token de calendario de 40 hex con `hash_equals`, imágenes re-dibujadas a WebP con nombre validado, CSP sin `unsafe-inline` en el resto del sitio.

### 4.8 Diferencias con `ESTRUCTURA-BACKEND.md` / `ESTRUCTURA-FRONTEND.md` / `PERSONALIZACION.md`
- `Mailer` vive en `src/Mailer.php`, no en `src/Integraciones/Mailer.php`, y no tiene `INTEGRACION.md`.
- No existe `database/migraciones/`; los cambios de columnas se hacen en `Database::instalar`.
- Lógica de validación en `index.php` (§4.3) y 3 vistas que consultan BD (§4.2).
- El resto coincide: una entrada, clases `App\*` con PDO, vistas con `e()`, estilos en `app.css` + hoja por profesional (`/tema/{slug}.css`), JS solo en `panel.js`.

## 5. Rutas sin pruebas
`tests/pruebas.php` solo prueba clases de `src/`; **ninguna ruta de `public/index.php` tiene prueba HTTP** (no se ejecuta el front controller en las pruebas). Por clase, los métodos que atienden rutas y **no** se llaman en ninguna prueba:

| Conexión | Método sin prueba |
|---|---|
| AUTH-03, AUTH-04 | `Auth::salir`, `Auth::cambiarClave` |
| RESV-01, RESV-02 | `Reservas::desde`, `porMarcar`, `resumen`, `porId` |
| RESV-04/05/09 | `Disponibilidad::proximosDias`; closure `$precioPublico` (en `index.php`) |
| RESV-06 | `Clientes::guardarExtras`, `Descuentos::esPrimeraVisita` (directo), `Descuentos::hayCodigos` |
| RESV-10 | `Avisos::cambio` |
| HORA-01/02/04 | `Disponibilidad::horario`, `bloqueados`, `desbloquear`; validación de tramos (en `index.php`) |
| SERV-02 | `Servicios::validar`, `Servicios::actualizar`, `Servicios::todos` |
| DESC-02/03 | `Descuentos::actualizar`, `eliminar`, `buscar`, `visibles` |
| CAMP-03/04/05 | `Campos::actualizar`, `eliminar`, `crearSugerido`, `buscar` |
| APAR-02/03 | `Apariencia::colorValido`; ruta `/tema` (sí se prueba `Apariencia::css`) |
| IMAG-01/03 | `Imagenes::subir` (sí `guardarDesde`), `Imagenes::enviar` |
| AJUS-02 | validación de perfil (en `index.php`); `Slug::libre` |
| TARJ-01..05 | override de administrador `?usuario=` |
| CLIE-03 | borrado de cookie (en `index.php`) |
| AVIS-01 | `Avisos::html` (indirecto en "los avisos llevan versión HTML") |

## 6. Enlaces en vistas hacia rutas inexistentes
**Ninguno.** Revisados todos los `href`, `action`, `src` y `data-vista` de `views/` y el `fetch` de `public/js/panel.js`: todos apuntan a rutas de `index.php` o a archivos que existen (`/css/app.css`, `/js/panel.js`). Los íconos usados (`bandeja`, `externo`, etc.) existen en `helpers.php::icono`.

## 7. Lo que no pude verificar
- No levanté el servidor ni probé las rutas por HTTP; los estados 🔌 salen de leer código, no de ejecutarlo.
- No leí completo `TarjetaSvg.php`, `CorreoHtml.php`, `Campos.php` ni todas las vistas; la revisión de escapes (`e()`) en vistas fue por muestreo, no exhaustiva.
- No probé el esquema en un MySQL real (solo comparación de texto).
- No revisé `docs/privacidad/RAT.md` contra los datos que realmente se guardan (`clientes.datos_extra`, `reservas.respuestas`).

## 8. Propuesta de tareas (de menor a mayor riesgo)
| # | Tarea | Toca | Riesgo |
|---|---|---|---|
| 1 | Pasar a contrato las conexiones existentes, dominio por dominio: revisar y confirmar `docs/CONEXIONES.md` (campos + validación) y marcarlas ✅ verificada a medida que se prueban | docs | Muy bajo |
| 2 | Agregar pruebas para los métodos sin cobertura de §5 (empezar por aislamiento: `Descuentos::actualizar/eliminar`, `Campos::actualizar/eliminar`, `Servicios::actualizar` con `uid` ajeno; `Auth::cambiarClave`; `Disponibilidad::desbloquear`) | `tests/pruebas.php` | Bajo |
| 3 | Igualar esquemas: agregar a `schema.mysql.sql` los CHECK faltantes y a `schema.sqlite.sql` los 3 índices; decidir `DEFAULT ''` en TEXT (MySQL ≥ 8.0.13 lo permite con expresión); script en `database/migraciones/` para producción | `database/` (pide confirmación) | Bajo-medio |
| 4 | Defensa en profundidad: `Clientes::guardarExtras` con `usuario_id` | `src/Clientes.php` | Bajo |
| 5 | Sacar consultas de las vistas: pasar `pendientes`, `campos` y `descuentos` por servicio desde `index.php` (`layout.php:48`, `admin/cliente.php:15`, `publico/perfil.php:26`) | `views/`, `public/index.php` | Bajo |
| 6 | Mover validaciones de `index.php` (§4.3) a métodos `validar()` en `Disponibilidad`, `Ajustes`/`Perfil`, `Apariencia`, `Campos`, y `$precioPublico` a `Descuentos`; con pruebas | `src/`, `public/index.php` (pide confirmación) | Medio |
| 7 | Mover `Mailer` a `src/Integraciones/Mailer.php` con `INTEGRACION.md` (sin cambiar el driver `log`) | `src/` | Medio |
| 8 | Revisar `activo` en rutas públicas y `.ics` (§4.7) y decidir comportamiento | `src/Usuarios.php`, `public/index.php` | Medio |
| 9 | Límite de envíos en `POST /{slug}/reservar` (por IP, similar a `intentos_login`) | `src/`, BD, `index.php` | Medio-alto (cambio de esquema y de flujo público) |
| 10 | Registro de auditoría para el override de administrador en `/panel/tarjeta?usuario=` | BD, `src/`, `index.php` | Medio-alto |
| 11 | Pruebas HTTP del front controller (simular `$_SERVER`/`$_POST` e incluir `index.php`) para cubrir las 56 conexiones | `tests/` | Medio (requiere refactor menor por los `exit`) |
