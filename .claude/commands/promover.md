---
description: Promueve un dominio de prototipo a producción (audita la deuda, planifica y ejecuta con el flujo completo).
argument-hint: <dominio>
---

Dominio a promover: **$ARGUMENTS**

1. Usa el agente `promotor` para auditar la deuda y crear la tarea PROMOCION.
   - Si detecta dependencias en prototipo, detente y muéstraselas al usuario.
2. **✋ DETENTE.** Muestra la deuda encontrada, el plan (o las subtareas), los cambios en la base de datos y el riesgo. Pide aprobación explícita.
3. Con la aprobación, ejecuta cada tarea con el flujo de producción (igual que `/tarea` con tipo CONEXION), deteniéndote antes de la migración de base de datos.
4. Al final: el cartógrafo valida el checklist "listo para producción" de `docs/FASES.md` y cambia `fase: produccion` en `registry.yaml`.
5. Resumen: qué deuda se pagó, conexiones ✅, tablas creadas y lo que quedó pendiente (si quedó algo, el dominio sigue en prototipo).
