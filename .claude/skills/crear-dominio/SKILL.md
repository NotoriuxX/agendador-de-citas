---
name: crear-dominio
description: Crea un dominio nuevo con la misma estructura en frontend, backend y contracts, y lo registra. Úsalo cuando una funcionalidad no encaja en ningún dominio existente.
---

# Crear un dominio nuevo

Nombre en minúscula, singular y sin espacios (ej: `reserva`, `reporte`, `pago`). Prefijo de ID: 4 letras en mayúscula (`RESE`, `REPO`, `PAGO`).

## 1 · Contrato
`packages/contracts/src/api/<dominio>.ts`
```ts
// CONTRATO API · dominio <dominio> · v0.1.0 (prototipo)
import { z } from 'zod';
import { definirEndpoint } from '../base';
export const <dominio>Api = {} as const;
```
Agrégalo a `packages/contracts/src/index.ts` y a `CONTRATOS.md`.

## 2 · Backend
```
backend/src/modules/<dominio>/
├── index.ts                       → export { <dominio>Router } from './<dominio>.routes'
├── MODULE.md                      → desde docs/MODULE_TEMPLATE.md
├── <dominio>.routes.ts
├── <dominio>.controller.ts
├── <dominio>.service.ts
└── <dominio>.repository.memoria.ts   (prototipo) | <dominio>.repository.ts (producción)
```
Monta el router en `backend/src/app/routes.ts`.

## 3 · Frontend
```
frontend/src/modules/<dominio>/
├── index.ts
├── MODULE.md
├── pages/
├── components/
├── hooks/
└── services/<dominio>Service.ts
```
Agrega las rutas en `frontend/src/app/routes.tsx`.

## 4 · Registro
- `registry.yaml` → nuevo dominio con `fase: prototipo`, sus dos lados y `conexiones: []`
- `docs/CONEXIONES.md` → sección nueva del dominio
- `CHANGELOG.md` → línea de creación
