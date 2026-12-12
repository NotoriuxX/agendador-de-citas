# Fases: 💡 idea → 🧪 prototipo → 🚀 producción

## Fase 0 · 💡 Idea (desechable)
**Pregunta:** ¿sirve? ¿cómo se vería?
- Bocetos en `ideas/<nombre>/` con `/idea` (agente explorador, Haiku) o en **v0 de Vercel** (navegador, con link para compartir).
- Sin contratos, sin registry y sin estructura. **Nada de esto llega a producción.**
- **Estás en idea si:** cambias de enfoque en cada iteración, estás comparando ideas distintas (no variantes de la misma) o no sabes qué datos necesitas.

**Pasa a prototipo con `/graduar <idea>`** cuando las 4 preguntas son ✅:
1. ¿Se sabe qué problema resuelve y para quién?
2. ¿Se eligió UN enfoque?
3. ¿Se sabe qué datos necesita y de dónde salen?
4. ¿Se sabe a qué dominio pertenece?

Al graduar, el prototipo se arma **desde cero dentro de la estructura**: el boceto queda solo como referencia visual. Desde aquí, el prototipo **sí llega a producción**.

---

## La idea
Primero se **prototipa rápido** para validar la idea con pantallas y flujos reales. Después, dominio por dominio, se **promueve a producción**.

**Lo que NUNCA se relaja (ni en prototipo):**
- Dominios espejo y módulos con `index.ts`
- Contratos con ID en `packages/contracts/`
- Capas (`pages → components → hooks → services` / `routes → controller → service → repository`)
- Archivo de tarea y registry al día

**El prototipo es REALISTA:** se conecta a APIs reales (propias y externas), usa datos reales y permite comparar variantes de pantallas para ver cómo conviene captar y mostrar la información.

**Lo que SÍ se relaja en prototipo:** tests, seguridad, manejo fino de errores, optimización y, sobre todo, el **gasto de tokens** (un solo agente y documentación en lote; ver `docs/AHORRO-TOKENS.md`).

**Lo que NUNCA se relaja, ni en prototipo:** plan aprobado antes de tocar nada, claves solo en `.env`, login real, datos ficticios en pruebas, Ley 21.719 (datos personales mínimos, consultas registradas y aviso antes de enviar datos a la IA o a un proveedor), un commit por solicitud y no perder lo que escribe el usuario.

> Gracias a eso, pasar a producción es **completar capas** (cambiar un repository en memoria por Prisma, agregar tests y seguridad) y no reescribir el código.

## Comparación
| Aspecto | 🧪 Prototipo | 🚀 Producción |
|---|---|---|
| Objetivo | Validar la idea y el flujo | Que funcione bien, seguro y mantenible |
| Contratos | ✅ obligatorios (pueden cambiar libremente) | ✅ obligatorios y versionados (skill `cambiar-contrato`) |
| Backend | ✅ Real (Express), con las capas | ✅ Real |
| APIs externas | ✅ Reales, vía `integraciones/` (skill `integrar-api-externa`) | ✅ Reales + reintentos, timeouts y límites |
| Base de datos | SQLite + Prisma, o memoria/JSON si basta | PostgreSQL + Prisma + migraciones |
| Variantes de UI | ✅ 2-3 por pantalla para comparar (skill `variantes-ui`) | Solo la ganadora |
| Gasto de tokens | Mínimo: 1 agente, contexto mínimo, documentación en lote | Normal: flujo completo |
| Tests | Solo un test de humo por pantalla (opcional) | Back + front + integración por ID |
| Seguridad | Login simulado permitido | Auth real, validación, rate limit, sin secretos |
| Errores | Mensaje genérico | Un código por error y su mensaje traducido |
| UI | `shared/ui` + tokens (sin pulir) | Pulida, responsive y accesible |
| Flujo de agentes | `/proto` → `prototipador` · al final, `/cierre` (revisor ligero + cartógrafo en lote) | Flujo completo (`FORMA-DE-TRABAJO.md`) |
| Aprobación humana | Solo si toca 2+ dominios o una integración nueva | Plan + pasos 🔴 + entrega |
| Cambios de contrato | Directos (sin las 4 tareas) | Con migración en 4 tareas |

## Fase por dominio (no por proyecto)
Cada dominio tiene su fase en `registry.yaml` (`fase: prototipo | produccion`). Puedes tener `auth` en producción y `reportes` todavía en prototipo.

**Regla de convivencia:** un dominio en producción **no puede depender** de uno en prototipo. Si lo necesita, primero se promueve el otro.

## Prototipo: cómo se trabaja
1. `/proto <lo que quieres probar>` → trabaja solo el prototipador, con contexto mínimo.
2. El contrato se define igual (con ID); puede cambiar sin ceremonia.
3. Datos realistas: API externa (vía `integraciones/`), SQLite, o memoria si solo se prueba el flujo.
4. Para comparar formas de mostrar o captar información: variantes `?v=a|b|c` sobre el mismo hook.
5. Lo que queda "a medias" va a la **Deuda de prototipo** del `MODULE.md`. Esa lista es el plan de la promoción.
6. Al terminar el día: `/cierre` (revisión ligera + documentación en lote, una sola vez).

## Promoción a producción: `/promover <dominio>`
Una tarea especial (tipo PROMOCION) que hace el agente `promotor`, en este orden:

```
1. Auditoría       → lista la deuda de prototipo del dominio (MODULE.md + Grep)
2. Contrato        → congela la versión 1.0.0; desde aquí, cambios solo con cambiar-contrato
   ✋ APROBACIÓN del plan de promoción
3. Base de datos   → SQLite/memoria → PostgreSQL: schema.prisma + migración (🔴 con aprobación)
4. Repository e integraciones → repository Prisma con la misma firma; integraciones con reintentos, timeouts y límites
4b. Variantes      → deja la ganadora y borra las demás junto con el selector ?v=
5. Seguridad       → auth real, validación en todas las rutas, sin datos sensibles en las respuestas
6. Errores         → códigos del contrato en el back y mensajes traducidos en el front
7. Frontend        → elimina los mocks, agrega estados de carga/error/vacío y pule la UI
8. Tests           → back + front + integración por cada ID
9. Revisión        → revisor con el checklist de producción
10. Cierre         → cartógrafo: fase: produccion, conexiones ✅, deuda vacía
```
Si el dominio es grande, el promotor lo divide en varias tareas (por ejemplo: BD + repository / seguridad + errores / front + tests).

## Checklist "listo para producción" (por dominio)
- [ ] Deuda de prototipo vacía en ambos `MODULE.md`
- [ ] No quedan `*.repository.memoria.ts` ni archivos en `shared/mocks/<dominio>`
- [ ] Todas las conexiones del dominio en ✅ verificada
- [ ] Contrato en v1.0.0 o superior, registrado en `CONTRATOS.md`
- [ ] Tablas en `schema.prisma` con su dueño, y migración aplicada
- [ ] Todas las rutas con `validar()`; las protegidas con auth real
- [ ] No depende de ningún dominio en prototipo
- [ ] `/ux <dominio>` sin hallazgos 🔴, con la variante ganadora registrada en `DECISIONES-UX.md`
- [ ] Integraciones con fichas al día (`/integraciones` sin alertas para este dominio)
- [ ] Revisor aprobó con el checklist de producción de `CALIDAD.md`
