# Changelog del kit

Cada versión indica qué archivos del kit cambian y si un proyecto necesita migrar algo. `/actualizar-kit` lee este archivo.

**Archivos del kit (se reemplazan al actualizar):** `.claude/agents/`, `.claude/commands/`, `.claude/skills/`, `CLAUDE.md` (sección del kit), `docs/` base (FASES, CALIDAD, ESTRUCTURA-*, FORMA-DE-TRABAJO, AHORRO-TOKENS, AISLAMIENTO, MAPA-AGENTES, plantillas).

**Archivos del proyecto (nunca se tocan al actualizar):** `CONTINUAR.md`, `docs/privacidad/`, `docs/monitoreo/`, `docs/pruebas/`, `docs/funcional/`, `docs/sesiones/`, `docs/REQUERIMIENTOS.md`, `docs/PERSONALIZACION.md`, `docs/LECCIONES.md`, `docs/PIEZAS.md`, `docs/ux/`, `docs/tareas/`, `docs/decisiones/`, `docs/CONEXIONES.md`, `docs/INTEGRACIONES.md`, `registry.yaml`, `CHANGELOG.md`, `ideas/`, `frontend/`, `backend/`, `packages/`, `.env`.

## 1.3.2 · 2026-12-11
- Privacidad: al confirmar "sí" ya no se pide indicar el documento de respaldo; se confía en el equipo (el respaldo queda en la organización, nunca se comparte con la IA). Solo se registra la confirmación y la fecha.

## 1.3.1 · 2026-12-11
- Privacidad: **avisar, no restringir.** Contratos de encargado, autorizaciones de titulares, datos a la IA, sensibles o masivos se advierten con un formato fijo y se confirman; si está firmado se continúa (queda registrado quién confirmó y con qué respaldo); si no, se ofrecen alternativas con la misma funcionalidad (seudonimizar, agregados, procesar en servidor propio, dato mínimo o función apagada hasta firmar). Referencia `04-alternativas.md` con receta de seudonimización. El guardián ya no bloquea por privacidad, solo por seguridad.

## 1.3.0 · 2026-12-11
- **Skill `privacidad` (Ley 21.719):** la ley regula todo tratamiento, no solo guardar. Regla: datos de terceros no se guardan (consulta por API registrada); de usuarios, solo los mínimos con finalidad y base de licitud en el RAT; nada a la IA. Checklist de 10 preguntas por solicitud, matriz por artículo, módulo de privacidad (política, solicitudes de derechos con 30 días corridos + prórroga y bloqueo en 2 días hábiles, incidentes, consentimientos), evaluación de impacto y encargados.
- `docs/privacidad/RAT.md` y `ENCARGADOS.md`; comando `/privacidad`. Planner, guardián, arquitecto de datos y diagramador la aplican.
- Vigencia de la ley: 15 de octubre de 2027 (Ley 21.855). Esto no es asesoría legal.

## 1.2.2 · 2026-12-11
- Revisión de inconsistencias: `/proto` siempre pide aprobar el mini-plan; FASES dice qué nunca se relaja en prototipo; el promotor audita pruebas, monitoreo, datos, seguridad y ficha; el guardián tiene salida para el bloqueo (2 vueltas y avisa); el hook avisa si CONTINUAR.md quedó desactualizado; plantilla de requerimientos.

## 1.2.1 · 2026-12-11
- La skill `caveman` queda habilitada siempre (se apaga solo si el usuario pide "modo normal").
- Migración: `/actualizar-kit`.

## 1.2.0 · 2026-12-11
- **Skill `monitoreo`:** bitácora de auditoría con antes y después, errores con código de rastreo, envíos repetidos, salió sin guardar, embudo, intentos de ingreso y bloqueos, cambios de permisos, exportaciones, consultas a datos personales (Ley 21.719), APIs externas, salud, rendimiento, despliegues, consumo frente a límites, revisión nocturna de datos, accesos inusuales, alertas, panel y resumen semanal. Tablas SQL con permisos por fila y retención.
- **`ux-patrones` 07 · No perder trabajo:** aviso al salir, borrador automático, recuperar, sesión por vencer y guardar una sola vez.
- Comando `/monitoreo`. El plan pregunta por monitoreo, el guardián lo exige en acciones sensibles, el revisor UX en formularios y la ficha funcional dice qué queda registrado.
- Migración: `/actualizar-kit`, copiar `docs/monitoreo/CONFIG.md` y ajustarlo; las tablas de `monitoreo` se crean con una tarea propia (riesgo 🔴).
- Origen: pedido del usuario.

## 1.1.0 · 2026-12-11
- **Modo plan con análisis de impacto:** el plan (planner en 🚀, mini-plan del prototipador en 🧪) siempre responde si la solicitud toca datos, seguridad, UX, contrato, pruebas, requerimientos o la ficha funcional, y suma los agentes que hacen falta. Nada se ejecuta sin aprobación.
- **Agentes nuevos:** `guardian-seguridad`, `arquitecto-datos` y `diagramador` (16 en total).
- **Pruebas con memoria:** `docs/pruebas/CATALOGO.md` e `HISTORIAL.md`; el tester reutiliza, actualiza solo lo afectado y detecta huecos. Comandos `/probar` y `/cobertura`.
- **Git:** un commit por solicitud; push, merge, rebase, revert y reset piden aprobación; push forzado, reset duro, borrar ramas y git clean bloqueados. `docs/GIT.md` reescrito.
- **Contexto:** 40% por skill o flujo, 50% por sesión, ~25% por subagente, lectura solo de los tramos que se modifican; lectura de node_modules, compilados y archivos de bloqueo bloqueada.
- **Skill `cierre`** (reemplaza `/cerrar-sesion`): CONTINUAR.md, documentación en lote y commit. Hook SessionStart que carga CONTINUAR.md al abrir, tras `/clear` y tras compactar. Comando `/retomar`.
- **Ficha funcional:** `docs/funcional/` con plantilla Mermaid; comandos `/diagramar` y `/exponer`.
- Migración: `/actualizar-kit` y después crear `docs/pruebas/`, `docs/funcional/` y `docs/sesiones/` desde las plantillas del kit si no existen. Revisar que `.env` esté en `.gitignore`. Si el proyecto tenía comandos propios llamados `cerrar-sesion`, reemplazarlos por `/cierre`.
- Origen de los cambios: pedidos directos del usuario (sesión del 10 y 11 de diciembre de 2026).

## 1.0.0 · 2026-12-10
Versión inicial: fases idea/prototipo/producción, contratos con ID, UX, integraciones, biblioteca, aislamiento y ciclo de aprendizaje (/aprender, /mejorar-kit).
- Origen de los cambios: —
- Migración: no aplica.
