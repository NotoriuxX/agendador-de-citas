---
description: Evalúa la experiencia de usuario de un dominio o pantalla (patrones UX, heurísticas, variantes) y propone decisiones UX.
argument-hint: <dominio o pantalla> [puedes adjuntar capturas]
---

Evaluar: **$ARGUMENTS**

1. Usa el agente `revisor-ux` sobre ese dominio o pantalla. Si el usuario adjuntó capturas en este mensaje, pásale que hay capturas disponibles y descríbeselas.
2. Muestra su resumen corto y el link a `docs/ux/UX-<dominio>.md`.
3. Si propuso decisiones UX nuevas o una variante ganadora, pregunta: "¿Apruebas estas decisiones UX?". Con el sí:
   - Agrégalas a `docs/ux/DECISIONES-UX.md`.
   - Si se eligió una variante, anota en la deuda de prototipo del `MODULE.md`: "dejar solo la variante X y quitar el selector ?v=".
4. Si hay hallazgos 🔴, sugiere el `/proto` (o `/tarea` en producción) ya redactado para corregirlos.
