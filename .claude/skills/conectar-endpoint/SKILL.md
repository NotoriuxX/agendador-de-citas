---
name: conectar-endpoint
description: Receta paso a paso para conectar un endpoint de punta a punta (contrato → backend → frontend) con su ID. La usan el prototipador, el arquitecto-api y los implementadores.
---

# Conectar un endpoint (ejemplo: RESE-01 · listar reservas)

## 1 · Contrato · `packages/contracts/src/api/reserva.ts`
```ts
/** RESE-01 · Listar reservas */
listar: definirEndpoint({
  id: 'RESE-01', method: 'GET', path: '/api/reservas',
  request: z.object({}),
  response: z.object({ reservas: z.array(ReservaSchema) }),
  errores: ['NO_AUTORIZADO'], protegido: true,
}),
```

## 2 · Backend
```ts
// reserva.routes.ts
// RESE-01
reservaRouter.get(reservaApi.listar.path, validar(reservaApi.listar), controller.listar);

// reserva.controller.ts → llama al service y responde res.json(...)
// reserva.service.ts    → lógica; llama al repository
// reserva.repository(.memoria).ts → datos
```

## 3 · Frontend
```ts
// services/reservaService.ts
// RESE-01
export const listar = () => llamar(reservaApi.listar, {});

// hooks/useReservas.ts  → { reservas, cargando, error }
// pages/ReservasPage.tsx → usa useReservas()
```

## 4 · Registro
- `docs/CONEXIONES.md` → fila RESE-01 con su estado
- `registry.yaml` → `conexiones` + `dominios.reserva.conexiones`

## Chequeo rápido
Busca el ID (`RESE-01`): debe aparecer en el contrato, la ruta, el service del front y CONEXIONES.md. Si falta en alguno, la conexión está incompleta.
