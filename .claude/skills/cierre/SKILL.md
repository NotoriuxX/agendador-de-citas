---
name: cierre
description: Cierra una sesión de trabajo sin perder el hilo. Úsala al terminar el día, al cambiar de tema, cuando el contexto llega al 45% (sugerida) o al 50% (obligatoria). Deja CONTINUAR.md con las solicitudes, su estado, los cambios, lo que falta y el siguiente paso, hace la revisión y documentación en lote y un commit. Después el usuario ejecuta /clear y la sesión nueva lo carga sola.
---

# Cierre de sesión

Objetivo: que una sesión nueva, sin la conversación anterior, pueda seguir exactamente donde quedamos.

## Pasos
1. **Reúne lo importante leyendo fuentes cortas, no la conversación completa:**
   - las tareas de la sesión: líneas nuevas del TABLERO y los `docs/tareas/T-XXX.md` abiertos o cerrados hoy (sus encabezados y la sección de estado);
   - `git log --oneline` desde el último cierre y `git status` (lo que no tiene commit);
   - `docs/pruebas/HISTORIAL.md` de hoy;
   - acuerdos y reglas nuevas que el usuario dio en la conversación (solo esos, en una línea cada uno).
2. **Por cada solicitud decide su estado:** ✅ lista · 🟡 en curso (qué falta exactamente) · ❌ bloqueada (por qué).
3. **Revisión y documentación en lote** (lo que antes hacía `/cerrar-sesion`): `revisor` en modo ligero sobre los dominios tocados en 🧪, y `cartografo` una sola vez para todos (registry, CONEXIONES, MODULE.md, CHANGELOG). Si algo tocó pantallas, permisos o flujos y su ficha no se actualizó, `diagramador`.
4. **Escribe `CONTINUAR.md`** en la raíz con la plantilla `docs/plantillas/CONTINUAR.md`. Máximo 60 líneas: es lo único que leerá la sesión siguiente. Antes, mueve el `CONTINUAR.md` anterior a `docs/sesiones/AAAA-MM-DD-HHMM.md` (queda el historial de sesiones).
5. **Commit:** `git add -A` de lo trabajado (nunca `.env`) y `git commit -m "cierre: <resumen en una línea>"`. Si hay trabajo a medias, el commit va igual y `CONTINUAR.md` lo marca 🟡. Sin push.
6. **Responde en 3 líneas:** qué quedó listo, qué falta y «Ejecuta `/clear`: la sesión nueva carga CONTINUAR.md sola». Si algo debería subirse (push), dilo; no lo hagas.

## Reglas
- Nada de lo que está en `CONTINUAR.md` se inventa: sale de tareas, git, pruebas o lo que el usuario dijo.
- Sin datos personales ni claves en `CONTINUAR.md`.
- `/compact` no reemplaza a esta skill: úsalo solo a mitad de un paso, diciendo qué conservar.
