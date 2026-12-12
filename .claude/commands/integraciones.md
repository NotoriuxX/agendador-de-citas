---
description: Muestra el catálogo de APIs externas y detecta problemas (sin uso, fichas desactualizadas, variables faltantes, duplicados).
---

1. Lee `registry.yaml → integraciones` y lista las carpetas de `backend/src/integraciones/`.
2. Por cada integración, verifica con Grep (sin leer archivos completos):
   - ¿Tiene `INTEGRACION.md`? ¿Sus "Endpoints que usamos" coinciden con las funciones exportadas en `cliente.ts`?
   - ¿Sus variables (`*_URL`, `*_API_KEY`) están declaradas en `backend/src/shared/env.ts`?
   - ¿Algún service la importa? (si no → sin uso)
   - ¿Hay otra integración con valores de `entrega` repetidos? (posible duplicado)
   - ¿Existe la carpeta pero no está en el registry, o al revés?
3. Actualiza `docs/INTEGRACIONES.md` (tabla y alertas).
4. Muestra al usuario la tabla y los problemas, y sugiere qué hacer con cada uno.
