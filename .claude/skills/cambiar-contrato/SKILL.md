---
name: cambiar-contrato
description: Procedimiento obligatorio para cambiar un modelo o endpoint en packages/contracts, o quitar algo del index.ts de un módulo, sin romper frontend ni backend.
---

# Cómo cambiar un contrato sin romper nada

## Cambio compatible (agregar un campo opcional, un endpoint nuevo o un código de error nuevo)
1. Agrégalo en `packages/contracts/src/...`. Ej: `telefono: z.string().optional()`.
2. Sube la versión menor (1.0.0 → 1.1.0) en el comentario del archivo y en `CONTRATOS.md`.
3. El backend puede empezar a enviar el campo y el frontend a usarlo, cada uno en su propia tarea.

## Cambio que rompe (renombrar, quitar, volver obligatorio, cambiar un tipo o un path)
Nunca se hace en un solo paso. Se divide en **4 tareas**:

**A · Convivencia (CONTRATO):** agrega lo nuevo sin quitar lo viejo y marca lo viejo con
`/** @deprecated usar X — se elimina en T-YYY */`. Si es un endpoint, crea uno nuevo con un **ID nuevo** y marca el viejo como ⚠️ en `CONEXIONES.md`.

**B · Backend (BACK):** el backend soporta lo nuevo y lo viejo al mismo tiempo.

**C · Frontend (FRONT):** todos los consumidores del frontend pasan a lo nuevo (según `registry.yaml` y `CONEXIONES.md`).

**D · Limpieza (CONTRATO + BACK):** confirma con Grep que nadie usa lo viejo, elimínalo del contrato y del backend y sube la versión mayor (1.x → 2.0.0).

## Siempre
- Riesgo 🔴, con aprobación humana.
- Un solo contrato por tarea.
- Los IDs eliminados no se reutilizan.
- Se actualizan `CONTRATOS.md`, `CONEXIONES.md` y `registry.yaml`.
