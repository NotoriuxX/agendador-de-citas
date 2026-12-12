# Reglas globales del proyecto (lo leen TODOS los agentes)

Este repo usa el sistema de agentes (kit 1.3.2, ver `KIT_VERSION`) **adaptado a PHP**. El kit fue escrito para React + Node + Prisma; aquí **gana `docs/PERSONALIZACION.md`**, que traduce cada regla del kit a este stack. Léelo antes que cualquier otro documento del kit.

## Qué es este repositorio
Agendador de citas multi-profesional en **PHP 8.1+ puro** (sin frameworks ni Composer), SQLite en pruebas y MySQL en hosting. Ver `README.md`.

```
public/index.php   → TODAS las rutas (front controller). Es la "frontera" entre pantalla y lógica
src/               → lógica por dominio (clases App\…). Equivale al backend del kit
views/publico/     → pantallas del cliente final   ┐ equivalen al frontend del kit
views/admin/       → panel del profesional         ┘
public/css, js     → estilos y JS del panel (sin estilos ni scripts inline: CSP)
database/          → schema.sqlite.sql, schema.mysql.sql (siempre los DOS a la vez) y demo.php
bin/               → instalar.php, recordatorios.php (cron)
tests/pruebas.php  → pruebas sin dependencias sobre SQLite en memoria
```

## Prioridad de reglas
`docs/PERSONALIZACION.md` + `docs/ux/DECISIONES-UX.md` > biblioteca (`docs/PIEZAS.md`) > kit (`docs/*`, `.claude/`).
Si un documento del kit habla de `packages/contracts`, `index.ts`, Prisma, Zod o React, aplica la **traducción** de `PERSONALIZACION.md`.

## Reglas que nunca se rompen
1. **Toda solicitud parte en modo plan**: qué se pide, qué archivos cambia, y análisis de impacto (datos/BD, seguridad, UX, rutas, pruebas, privacidad). Se ejecuta después de la aprobación.
2. **Un commit al terminar cada solicitud.** `git push` solo con aprobación explícita.
3. **Pruebas verdes antes del commit:** `php tests/pruebas.php`. Toda lógica nueva en `src/` suma su prueba ahí. Registra lo probado en `docs/pruebas/HISTORIAL.md`.
4. **Aislamiento por profesional:** toda consulta del panel filtra por el `usuario_id` de la sesión. Nunca un dato de un profesional visible para otro.
5. **Seguridad existente no se debilita:** consultas preparadas, `e()` al imprimir, `Csrf` en todo POST, sin estilos/scripts inline, imágenes re-dibujadas, enlaces privados con token aleatorio.
6. **Cambios de BD:** se actualizan `schema.sqlite.sql` **y** `schema.mysql.sql` juntos, más `database/demo.php` si aplica.
7. **Claves solo en `.env`** (nunca se lee ni se sube). Correos en modo `log` hasta que se conecte un servicio real.
8. **Ley 21.719:** datos de clientes mínimos y anotados en `docs/privacidad/RAT.md`; los agentes advierten y piden confirmación, no bloquean.
9. **Contexto:** máx. 40% por skill o flujo, 50% por sesión. Los subagentes leen solo los archivos que van a modificar. Caveman siempre activa.
10. Errores y mejoras → una línea en `docs/LECCIONES.md`. Al terminar → `/cierre`.

## Fase
Proyecto en 🧪 **prototipo realista** camino a 🚀 producción (ver `registry.yaml` → `fase` por dominio y `docs/FASES.md`).

## Cómo probar
```bash
cp .env.example .env && php bin/instalar.php --demo
php -S localhost:8000 -t public public/index.php
php tests/pruebas.php
```

## Mapa de documentos
| Necesito saber… | Archivo |
|---|---|
| Cómo se traduce el kit a PHP | `docs/PERSONALIZACION.md` |
| Dominios, rutas y quién usa qué | `registry.yaml`, `docs/CONEXIONES.md` |
| Estado real y deudas detectadas | `docs/INVENTARIO.md` |
| Agentes, comandos y skills | `docs/MAPA-AGENTES.md` |
| Forma de trabajo y "listo" | `docs/FORMA-DE-TRABAJO.md`, `docs/CALIDAD.md` |
| Tareas | `docs/tareas/TABLERO.md` |
