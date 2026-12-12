---
description: Revisa qué acciones de un dominio (o de todos) no están registradas ni vigiladas según la skill monitoreo, como /cobertura hace con las pruebas. No escribe código.
argument-hint: [dominio]
---

Lee la skill `monitoreo` (solo su SKILL.md) y revisa **$ARGUMENTS** (o todos los dominios si viene vacío), ubicando con Grep, sin leer archivos completos:
1. Cada endpoint del contrato que crea, cambia, borra, exporta o cambia permisos: ¿llama a `registrarAuditoria`? ¿acepta clave de idempotencia?
2. Cada formulario que guarda: ¿usa `useNoPerderTrabajo` y `useEnvio`?
3. Cada cliente de API externa: ¿registra duración y resultado? Si devuelve datos personales, ¿escribe en `consultas_personales`?
4. Errores: ¿se responden con código de rastreo y sin detalles internos?

Muestra una tabla por dominio: ✅ registrado · ⚠️ parcial · ❌ sin registro. Si existen las tablas de `monitoreo`, agrega el resumen de los últimos 7 días (errores por código, reintentos, salió sin guardar, bloqueos). Propón tareas para cubrir lo que falta, sin crearlas.
