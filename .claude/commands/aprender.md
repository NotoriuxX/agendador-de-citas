---
description: Procesa las lecciones de este proyecto (errores y mejoras). Las locales van a la personalización del proyecto; las generales se envían a la biblioteca como propuesta de mejora del kit. No modifica la skill ni el kit maestro.
---

1. Lee "Pendientes de procesar" en `docs/LECCIONES.md`.
2. Agrupa las lecciones repetidas: si el mismo error ocurrió 2 o más veces, la regla es más urgente.
3. Clasifica cada una y muestra la propuesta:

| Alcance | Destino | Efecto |
|---|---|---|
| `local` | Nueva fila en `docs/PERSONALIZACION.md` → "Reglas del kit que cambian aquí", o en `DECISIONES-UX.md` | Solo este proyecto |
| `pieza:<nombre>` | Propuesta en `biblioteca-agentes/lecciones/propuestas/` → se aplica en la próxima versión de la pieza (`/cosechar`) | Proyectos que actualicen esa pieza |
| `kit` | Propuesta en `biblioteca-agentes/lecciones/propuestas/` → la incorpora `/mejorar-kit` | Todos los proyectos que hagan `/actualizar-kit` |

4. **✋ Espera un "ok"** (puedes aprobar algunas y descartar otras).
5. Con el ok:
   - Aplica las `local` en este proyecto.
   - Escribe las de `pieza` y `kit` como archivos en `biblioteca-agentes/lecciones/propuestas/AAAA-MM-DD-<alias>-<tema>.md`, **generalizadas**: sin nombres internos, datos ni detalles del negocio. Usa el formato de `lecciones/PLANTILLA-PROPUESTA.md`.
   - Mueve las lecciones a "Procesadas", indicando su destino.
6. Este comando **nunca** modifica el kit maestro ni la skill. Solo propone.
