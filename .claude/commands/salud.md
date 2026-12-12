---
description: Verifica que el proyecto esté sano y funcionando (estructura, conexiones, compatibilidad de piezas y kit, build y tests). Úsalo después de reutilizar o actualizar piezas o el kit.
---

Revisa, sin modificar nada (solo búsquedas puntuales, sin leer archivos completos):

1. **Kit:** `KIT_VERSION` existe; `docs/PERSONALIZACION.md` existe y tiene alias.
2. **Piezas:** cada pieza de `docs/PIEZAS.md` es compatible con `KIT_VERSION` (campo `kit` en su `PIEZA.md` de la biblioteca). Revisa también que el código del proyecto **no importe nada** desde `biblioteca-agentes/` (Grep `biblioteca-agentes` en `frontend/`, `backend/` y `packages/`).
3. **Conexiones:** cada ID del contrato aparece en el back y el front (o está marcado 📝/🔧).
4. **Capas:** no hay imports internos entre módulos, ni `fetch` fuera de `apiClient`/`integraciones`, ni URLs `/api/` escritas a mano.
5. **Aislamiento:** no hay rutas absolutas hacia otros proyectos ni puertos repetidos con los de `PERSONALIZACION.md`.
6. **Build y tests:** si se pueden ejecutar comandos, corre `npm run build` y `npm run test` en cada área. Si no, márcalo como ⏳.

Resultado: un semáforo por punto (✅ / ⚠️ / ❌) y, por cada ❌, qué hacer.
