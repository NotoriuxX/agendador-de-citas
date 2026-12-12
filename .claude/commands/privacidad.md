---
description: Revisa el cumplimiento de la Ley 21.719 en un dominio o en todo el proyecto - datos personales sin finalidad en el RAT, avisos y política, módulo de solicitudes, incidentes, encargados, evaluaciones de impacto pendientes y tareas de la organización. No escribe código.
argument-hint: [dominio]
---

Lee la skill `privacidad` (SKILL.md y `referencias/01-matriz-ley.md`) y revisa **$ARGUMENTS** (o todo el proyecto), por Grep y sin leer archivos completos:
1. Campos y consultas de datos personales en contratos y esquema que no estén en `docs/privacidad/RAT.md`.
2. Datos de terceros que se estén guardando (regla del proyecto: no se guardan).
3. Formularios que recolectan datos sin aviso ni enlace a la política.
4. Existencia y estado del módulo de privacidad: política, solicitudes de derechos (y si hay vencidas), incidentes, consentimientos.
5. Proveedores sin fila completa en `ENCARGADOS.md`.
6. Tratamientos que requieren evaluación de impacto y no la tienen.
7. Pendientes de la organización: delegado o responsable designado, política aprobada, contratos firmados.

Muestra una tabla: ✅ cumple · ⚠️ parcial · ❌ falta, con el artículo. Propón tareas, sin crearlas. Recuerda que no es asesoría legal.
