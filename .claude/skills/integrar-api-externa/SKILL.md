---
name: integrar-api-externa
description: Conectar el backend a una API externa (servicio de terceros, API pública, API interna de la empresa) mediante un adaptador, para usar datos reales desde el prototipo.
---

# Integrar una API externa

## Regla principal
El **frontend nunca llama directo a una API externa.** El camino es siempre:
```
Front service → backend (endpoint del contrato, con ID) → módulo.service → integraciones/<servicio> → API externa
```
Así las claves no quedan expuestas, el contrato es el mismo en prototipo y en producción, y cambiar de proveedor no rompe el frontend.

## Estructura
```
backend/src/integraciones/<servicio>/
├── INTEGRACION.md        # qué API es, documentación, límites, qué datos entrega
├── cliente.ts            # ÚNICO archivo que hace HTTP a esa API
├── tipos.ts              # schemas Zod de LO QUE DEVUELVE la API externa
├── mapear.ts             # convierte la respuesta externa → modelos de packages/contracts
└── fixtures/             # respuestas reales de ejemplo (.json) para tests y mocks
```

## Pasos
0. **¿Ya existe?** Busca en `registry.yaml → integraciones` (campo `entrega`) si alguna API ya trae esos datos. Si existe, **úsala o amplíala**; no crees otra.
1. **Ficha:** crea `INTEGRACION.md` copiando `docs/plantillas/INTEGRACION.md` (todas las fichas tienen las mismas secciones).
2. **Clave:** agrega el **nombre** de la variable a `backend/src/shared/env.ts` (ej. `CLIMA_API_KEY`). El valor lo pone el humano en `.env`; el agente nunca lee `.env`.
3. **Cliente:**
   ```ts
   // integraciones/clima/cliente.ts
   import { env } from '@/shared/env';
   import { RespuestaClimaSchema } from './tipos';
   export async function obtenerClima(ciudad: string) {
     const res = await fetch(`${env.CLIMA_URL}/actual?q=${encodeURIComponent(ciudad)}`, {
       headers: { Authorization: env.CLIMA_API_KEY },
     });
     if (!res.ok) throw new ErrorApi('ERROR_INTERNO', 'Servicio de clima no disponible');
     return RespuestaClimaSchema.parse(await res.json());
   }
   ```
4. **Mapeo:** `mapear.ts` traduce los campos externos a los modelos del contrato. El resto del sistema nunca ve el formato externo.
5. **Uso:** el `service` del módulo llama a `integraciones/<servicio>/cliente.ts` (igual que llamaría a un repository).
6. **Fixture:** guarda una respuesta real anonimizada en `fixtures/` (sirve para tests y para trabajar sin conexión).
7. **Registro:** agrega la integración en `registry.yaml → integraciones` con `entrega` (las mismas palabras de la ficha), `acciones`, `ficha`, `usada_por` y `fase`.

## En prototipo vs producción
| | 🧪 Prototipo | 🚀 Producción |
|---|---|---|
| Llamadas reales | ✅ sí | ✅ sí |
| Manejo de errores | Mensaje genérico | Reintentos, timeouts y errores específicos |
| Límites de uso | Caché simple opcional | Caché + control de límites |
| Validación de la respuesta | `parse` con Zod (igual) | igual + alertas si cambia el formato |
