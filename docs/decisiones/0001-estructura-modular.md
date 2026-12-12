# ADR-0001 · Monorepo con dominios espejo, contract-first y agentes

- **Fecha:** 2026-12-09
- **Estado:** aceptada

## Contexto
El proyecto (frontend + backend) se desarrolla con agentes de IA. Sin reglas claras, un agente puede cambiar una respuesta del backend y romper el frontend sin que nadie lo note. No se puede instalar software por terminal, así que el control se hace con archivos de texto.

## Decisión
- Un solo repositorio con `frontend/`, `backend/` y `packages/contracts/`.
- Cada funcionalidad es un **dominio** con el mismo nombre en los 3 lugares.
- **Contract-first:** todo endpoint se define primero en `packages/contracts/` (con Zod) y tiene un ID único.
- Frontend y backend solo se comunican a través del contrato; nunca se importan entre sí.
- Toda tarea vive en `docs/tareas/` y pasa por agentes con aprobación humana después del plan.

## Alternativas consideradas
- Repositorios separados para front y back: más difícil mantener los contratos sincronizados.
- Documentar la API solo en texto (sin Zod): el contrato no se puede verificar en el código.

## Consecuencias
- Un cambio en la API se detecta en ambos lados, porque el tipo cambia.
- Cada conexión es trazable por su ID en el código, los tests y los documentos.
- Hay más pasos por tarea, porque se privilegia el control sobre la velocidad.
