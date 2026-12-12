---
description: Actualiza ESTE proyecto a una versión nueva del kit, sin tocar los archivos propios del proyecto ni afectar a otros proyectos.
argument-hint: <ruta del kit nuevo>   (ej: ../kit-agentes-fullstack o la carpeta de la skill)
---

Kit nuevo en: **$ARGUMENTS**

1. Lee `KIT_VERSION` del proyecto y del kit nuevo. Si son iguales, avisa y termina.
2. Lee `docs/CHANGELOG-KIT.md` **del kit nuevo** y muestra los cambios entre las dos versiones, destacando las **migraciones necesarias**.
3. **✋ Espera un "ok".**
4. Con el ok:
   - Reemplaza **solo** los archivos del kit (lista en CHANGELOG-KIT.md).
   - En `CLAUDE.md`: reemplaza solo la sección del kit y conserva las secciones agregadas por el proyecto.
   - **No toques** los archivos del proyecto (lista en CHANGELOG-KIT.md).
   - Si hay migraciones (por ejemplo, un campo nuevo en `registry.yaml`), aplícalas una por una, mostrando cada cambio.
   - Si `PERSONALIZACION.md` modifica una regla que cambió en el kit nuevo, **muéstralo y pregunta** cuál prevalece.
   - Actualiza `KIT_VERSION`.
5. Ejecuta `/salud`. Si falla, revierte (checkpoint o Git) y explica qué pasó.
