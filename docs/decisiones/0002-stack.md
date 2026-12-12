# ADR-0002 · Stack tecnológico

- **Fecha:** 2026-12-09
- **Estado:** propuesta (confirmar con el equipo)

## Decisión
| Área | Tecnología | Por qué |
|---|---|---|
| Frontend | React + Vite + TypeScript + React Router | Estándar actual, rápido |
| Backend | Node + Express + TypeScript | Mismo lenguaje que el frontend: los contratos se comparten directamente |
| Contratos | Zod | Un solo schema sirve como tipo TypeScript y como validación en ambos lados |
| Base de datos | PostgreSQL + Prisma | Migraciones controladas, tipos generados |
| Tests | Vitest (+ React Testing Library en el front, Supertest en el back) | Mismo runner en ambos lados |

## Si el backend fuera otro lenguaje (Python, PHP, etc.)
La estructura y el flujo se mantienen. Solo cambia que el contrato se escribe como **OpenAPI** (`packages/contracts/openapi.yaml`) en lugar de Zod, y los tipos del frontend se generan desde ahí.
