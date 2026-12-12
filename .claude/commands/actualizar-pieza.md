---
description: Actualiza en este proyecto una pieza de la biblioteca a su última versión, conservando las modificaciones locales.
argument-hint: <pieza>
---

Actualizar: **$ARGUMENTS**

1. Usa el agente `bibliotecario` en MODO ACTUALIZAR.
2. Muestra qué cambia (CHANGELOG de la pieza), qué modificaciones locales se conservan y los conflictos, si los hay. Espera un "ok".
3. Si la pieza es parte de un dominio en 🚀 producción, ejecuta la actualización con el flujo de `/tarea` (con tester y revisor).
