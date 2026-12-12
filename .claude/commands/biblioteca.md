---
description: Muestra o busca en la biblioteca reutilizable (piezas, versiones, madurez) y detecta si este proyecto tiene piezas desactualizadas.
argument-hint: [palabra a buscar]
---

1. Lee `BIBLIOTECA.md` de la biblioteca (ruta en `docs/PERSONALIZACION.md`, por defecto `../biblioteca-agentes`).
2. Si hay una palabra (**$ARGUMENTS**), filtra por nombre, tipo o "qué resuelve".
3. Muestra la tabla: pieza, tipo, versión, madurez (🧪/✅) y qué resuelve.
4. Compara con `docs/PIEZAS.md` del proyecto: lista las piezas instaladas que tienen una versión nueva en la biblioteca y sugiere `/actualizar-pieza <pieza>`.
5. Muestra las "Candidatas a cosechar" de `docs/PIEZAS.md`.
