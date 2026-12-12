---
description: Revisa y muestra el estado de todas las conexiones frontend ⇄ backend, detectando inconsistencias entre contrato, código y documentación.
---

1. Lee todos los `packages/contracts/src/api/*.ts` y extrae los endpoints con su ID.
2. Por cada ID, busca con Grep:
   - en `backend/src`: ¿hay una ruta que lo implemente?
   - en `frontend/src`: ¿hay un service que lo llame? ¿Quién usa ese service?
   - en los tests: ¿hay un test de integración?
3. Calcula el estado real de cada ID: 📝 / 🔧 / 🔌 / ✅ / ⚠️
4. Detecta problemas:
   - IDs en el código que no están en el contrato (huérfanos)
   - URLs `/api/...` escritas a mano en el front o el back
   - 🔧 sin consumidor durante mucho tiempo
   - ⚠️ deprecadas que todavía tienen consumidores
5. Actualiza `docs/CONEXIONES.md` si difiere de la realidad (el código manda).
6. Muestra al usuario una tabla resumen por dominio y la lista de problemas, y sugiere tareas para resolverlos.
