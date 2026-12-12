---
description: Muestra qué está probado y qué no en uno o todos los dominios, cruzando el catálogo de pruebas con contratos, permisos y requerimientos. No escribe pruebas.
argument-hint: [dominio]
---

Usa el agente `tester` en modo solo lectura para **$ARGUMENTS** (o todos los dominios si viene vacío). Lee por Grep, no archivos completos.

Cruza `docs/pruebas/CATALOGO.md` con:
- los endpoints de `packages/contracts/src/api/<dominio>.ts` y sus códigos de error,
- los permisos por rol (`docs/funcional/<dominio>.md`, matriz de permisos),
- los requerimientos `RF-xx` de `docs/REQUERIMIENTOS.md`, si existe.

Muestra una tabla por dominio: ✅ cubierto · ⚠️ prueba desactualizada (el código cambió desde su última corrida) · ❌ sin prueba. Deja la lista de huecos en la sección "Huecos" del catálogo. Propón tareas para cubrirlos, sin crearlas.
