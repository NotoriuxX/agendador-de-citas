# Catálogo de integraciones (APIs externas)

Vista legible de `registry.yaml → integraciones`. La mantiene el cartógrafo (`/cierre`) y la revisa `/integraciones`.

## Cómo encuentra un agente la API correcta (3 niveles, mínimo de tokens)
1. **Índice:** Grep en `registry.yaml` por el dato que necesita (campo `entrega`). Ej: `estado-postulacion` → `apix`
2. **Ficha:** abre **solo** `backend/src/integraciones/apix/INTEGRACION.md`
3. **Código:** abre `cliente.ts` solo si va a modificar la integración

**Antes de crear una integración nueva**, siempre se busca en el índice si ya existe una que entregue esos datos.

## Integraciones
| Nombre | Entrega | Acciones | Usada por | Fase | Ficha |
|---|---|---|---|---|---|
| ejemplo-clima | temperatura, pronostico | leer | — | 🧪 | `backend/src/integraciones/clima/INTEGRACION.md` |

## Alertas
<!-- las completa /integraciones -->
- ejemplo-clima no la usa ningún dominio
