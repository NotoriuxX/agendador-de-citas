# Personalización de ESTE proyecto

Los agentes leen este archivo **antes** que cualquier otra regla. Si contradice al kit, **gana este archivo**.

## Orden de prioridad (de mayor a menor)
```
1. docs/PERSONALIZACION.md + docs/ux/DECISIONES-UX.md   ← este proyecto
2. Biblioteca (piezas reutilizadas, en docs/PIEZAS.md)  ← lo aprendido en otros proyectos
3. Kit base (CLAUDE.md del kit, docs/, skills)          ← reglas generales
```

## Proyecto
- Nombre corto (alias): `agenda`
- Para quién es: profesionales independientes que trabajan con hora (estética, barbería, salud, clases…). Cada uno paga y tiene su página pública personalizable, su panel y su tarjeta de fidelidad. El administrador (Manuel) atiende solicitudes de personalización.
- Ubicación de la biblioteca: `../biblioteca-agentes`
- Versión del kit: ver `KIT_VERSION`
- Rama de trabajo: `version-2-agenda`

## Aislamiento
| Recurso | Valor en este proyecto |
|---|---|
| Servidor local | `php -S localhost:8000 -t public public/index.php` |
| BD prototipo | `storage/agenda.sqlite` (no se sube) |
| BD producción | MySQL `agenda_db` en hosting (cPanel) |
| Correos | `MAIL_DRIVER=log` → `storage/correos.log` |
| Entorno de pruebas en la nube | GitHub Codespaces con `.devcontainer/` (PHP 8.3 + GD + Node para hooks (Dockerfile propio, sin "features") + extensión Claude Code). La demo queda en el puerto 8000. Detener el Codespace al terminar para no gastar la cuota gratuita |

## Stack (cambia respecto del kit)
| Área | Kit base | Este proyecto |
|---|---|---|
| Frontend | React + Vite + TS | Plantillas PHP en `views/` + `public/css/app.css` + `public/js/panel.js` (vanilla) |
| Backend | Node + Express + Prisma | PHP 8.1+ puro, clases `App\*` en `src/`, PDO |
| Rutas | `routes.ts` por módulo | `public/index.php` (front controller, `if ($ruta === …)`) |
| BD prototipo / producción | SQLite / PostgreSQL | SQLite / MySQL (`database/schema.*.sql`) |
| Dependencias | npm | Ninguna. No agregar Composer ni librerías sin aprobación |
| Pruebas | Vitest / Jest | `php tests/pruebas.php` (función `prueba()` propia) |

## Traducción de las reglas del kit
| Regla del kit | Cómo se aplica aquí |
|---|---|
| Dominios espejo front/back | Un dominio = su clase en `src/` + sus vistas en `views/` + sus rutas en `index.php`. Ej. `tarjetas` = `src/Tarjetas.php`, `src/TarjetaSvg.php`, `views/admin/tarjeta.php`, `views/publico/tarjeta.php`, rutas `/panel/tarjeta*` y `/tarjeta/…` |
| Contract-first (`packages/contracts`, Zod) | El "contrato" es la **ruta + campos del formulario + validación en `src/`**. Se documenta en `docs/CONEXIONES.md` con ID (`TARJ-01`…). Cambiar una ruta o los campos que recibe = cambio de contrato → pedir confirmación |
| Módulos solo por `index.ts` | Las vistas no consultan la BD: piden datos a clases de `src/` desde `index.php`. `src/` no imprime HTML salvo `Vista`, `CorreoHtml`, `TarjetaSvg` |
| APIs externas en `backend/src/integraciones/` | Cualquier API externa (SMTP, pagos, WhatsApp…) va en `src/Integraciones/<Servicio>.php` con su `INTEGRACION.md`; claves en `.env` |
| 4 estados de UI | Cargando no aplica (render en servidor); sí: vacío, error (con mensaje claro) y éxito (aviso tras POST) |
| `.claude/settings.json` (`package.json`, `prisma`, `contracts` en "ask") | Equivalentes que piden confirmación aquí: `database/schema.*.sql`, `src/Auth.php`, `src/Csrf.php`, `src/Database.php`, `public/index.php` (bloque de cabeceras/CSP) |
| Prisma migrate | Cambios de esquema a mano en ambos `.sql`; para MySQL en producción se escribe un script de migración aparte en `database/migraciones/` |
| `cambiar-contrato`, `conectar-endpoint`, `crear-dominio` | Úsalas con la traducción de esta tabla |

## Reglas propias
| Regla | Por qué |
|---|---|
| Nada de CSS/JS inline: los colores de cada profesional van en su hoja propia | La CSP del sitio lo bloquea |
| Toda consulta del panel lleva `usuario_id` de la sesión | Plataforma multi-cliente: aislamiento entre profesionales |
| Esquema SQLite y MySQL siempre en paralelo | Se prueba en SQLite y se publica en MySQL |
| Datos de demo siempre inventados | Ley 21.719 |

## Marca y UX
- Trato: tú. Idioma y formatos: es-CL (pesos con punto de miles, fechas "martes 15 de diciembre").
- La marca de cada profesional la define él en Apariencia; la del sistema (panel, portada) es la de `public/css/app.css`.

## Agentes
| Agente | Cambio |
|---|---|
| implementador-front | Trabaja en `views/`, `public/css`, `public/js` |
| implementador-back | Trabaja en `src/`, `public/index.php`, `database/`, `bin/` |
| arquitecto-api | Define rutas + campos + validación (no Zod) y los anota en `CONEXIONES.md` |
| arquitecto-datos | Edita ambos `schema.*.sql` |
| tester | Agrega pruebas en `tests/pruebas.php` y registra en `docs/pruebas/` |
