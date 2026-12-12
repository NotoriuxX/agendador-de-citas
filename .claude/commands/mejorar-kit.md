---
description: Convierte las propuestas aprobadas (lecciones de todos los proyectos) en una versión nueva del kit maestro. Es el único camino para cambiar el kit. Ningún proyecto se ve afectado hasta que ejecute /actualizar-kit.
---

Kit maestro: `biblioteca-agentes/kit-maestro/` (fuente oficial).

1. Lee todas las propuestas en `biblioteca-agentes/lecciones/propuestas/`.
2. Agrúpalas por tema y prioriza: cuántos proyectos distintos reportaron lo mismo, si fue error o mejora, y qué tan grave.
3. Para cada propuesta, muestra: el problema, la regla nueva o el cambio, **qué archivo del kit maestro cambiaría** (agente, comando, skill o documento) y si obliga a migrar los proyectos.
4. Propón el número de versión:
   - **parche** (1.0.0 → 1.0.1): aclaraciones de texto, sin cambiar el comportamiento
   - **menor** (→ 1.1.0): reglas, comandos o skills nuevas compatibles
   - **mayor** (→ 2.0.0): cambios que obligan a migrar los proyectos (por ejemplo, campos nuevos obligatorios en registry)
5. **✋ Espera la aprobación de cada cambio.**
6. Con la aprobación:
   - Guarda una copia de la versión actual en `biblioteca-agentes/kit-maestro/_versiones/<versión>/`.
   - Aplica los cambios en `kit-maestro/`.
   - Actualiza `kit-maestro/KIT_VERSION` y `kit-maestro/docs/CHANGELOG-KIT.md` (qué cambió, por qué, de qué lecciones vino y la migración).
   - Mueve las propuestas aplicadas a `lecciones/aplicadas/` y suma un resumen en `lecciones/LECCIONES-GLOBALES.md`.
7. Informa: "Kit 1.1.0 listo. Los proyectos se actualizan con `/actualizar-kit ../biblioteca-agentes/kit-maestro`. Para actualizar también la skill instalable, hay que volver a empaquetarla desde kit-maestro."
