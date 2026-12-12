# Ahorro de tokens (aplica a todos los agentes, sobre todo en 🧪 prototipo)

El prototipo es **realista** (APIs reales, datos reales, pantallas que funcionan). Lo que se recorta es el **gasto de tokens**: menos agentes, menos lectura, menos documentación por tarea.

## Límites de contexto (la calidad baja cuando el contexto se llena)
| Límite | Qué controla |
|---|---|
| **40% por skill o flujo** | Ninguna tarea por sí sola carga demasiado. Si una skill o flujo lo pasaría, se divide en subagentes que se llaman solo cuando hacen falta. |
| **50% por sesión** | La conversación principal nunca pasa de la mitad, sume lo que sume. |
| **~25% por subagente** | Presupuesto de lectura de cada subagente (reglas ~3% + su parte del plan y contrato ~5% + los tramos que va a modificar ~15–25%). |
| **8% por documento** | Ningún documento que se carga entero (backlog, modelo de datos) pasa de ~7–8% del contexto: se divide por módulo con un índice. |

**Semáforo:** 🟢 hasta 40%: normal · 🟡 40–50%: termina el paso en curso, no empieza partes nuevas en esta sesión (las reparte a subagentes) y sugiere `/cierre` · 🔴 sobre 50%: aplica `/cierre` antes de seguir.
**Cómo se reparte:** la sesión principal (orquestador) no lee código, solo mapas, planes y resúmenes. Cada subagente tiene su propio contexto y devuelve un resumen de máximo 10 líneas, que es lo único que vuelve a la sesión principal. Un subagente que no alcanza a terminar devuelve un resumen parcial ("hice A y B, falta C") y se lanza otro con lo que falta.

## Reglas de lectura (contexto mínimo)
1. **No leas todo `docs/`.** Lee solo lo que la tarea necesita:
   - siempre: `CLAUDE.md`
   - del dominio: su `MODULE.md` (front y/o back) y su contrato `api/<dominio>.ts`
   - otros docs solo si la tarea lo exige (por ejemplo, `ESTRUCTURA-BACKEND.md` al crear una capa nueva)
2. **Busca antes de abrir:** primero el mapa (`MODULE.md`, `registry.yaml`), luego Grep o Glob para ubicar lo exacto, y lee solo ese tramo (Read con `offset` y `limit`). Un archivo de más de 300 líneas nunca se lee completo: solo el tramo de la función que vas a cambiar. Nunca recorras carpetas enteras "para entender". Nunca leas `node_modules`, carpetas de compilación, archivos de bloqueo de dependencias ni imágenes que no se pidan.
3. **No releas** un archivo que ya leíste en esta tarea, salvo que haya cambiado.
4. **Las skills son recetas:** si existe una skill para lo que vas a hacer (`crear-dominio`, `conectar-endpoint`, `integrar-api-externa`, `variantes-ui`), cópiala en vez de razonar desde cero.

## Reglas de escritura
4b. **Skill `caveman`:** todo resumen, mini-plan, reporte entre agentes y respuesta de estado se escribe en modo caveman (ultra-corto). No aplica a código, contratos ni docs para personas.
5. **Respuestas cortas:** al terminar, entrega el resumen breve (skill `entregar-cambio`, versión corta). Nada de explicar el código línea por línea.
6. **Ediciones puntuales:** usa Edit sobre lo justo; no reescribas archivos completos si cambian pocas líneas.
7. **Sin código "por si acaso":** nada de helpers, abstracciones ni opciones que la tarea no pide.

## Reglas de flujo
8. **Siempre se parte en modo plan, con dos tamaños:** en 🧪 prototipo trabaja un solo agente (`/proto`), que hace un mini-plan de hasta 8 líneas con el análisis de impacto en una línea y pide "ok"; en 🚀 producción, el `planner` hace el plan completo. Nada se ejecuta sin aprobación.
9. **Documentación en lote:** en prototipo, el cartógrafo no corre en cada tarea, sino una vez al final de la sesión (`/cierre`).
10. **Tarea mínima en prototipo:** una línea en el TABLERO + la "Deuda de prototipo" en el `MODULE.md`. No se crea un archivo `T-XXX.md` completo.

## Modelos por agente (ya configurados en cada `.claude/agents/*.md`)
| Agente | Modelo | Por qué |
|---|---|---|
| cartografo, diagramador | haiku | Tarea mecánica: actualizar tablas, listas y diagramas |
| guardian-seguridad, arquitecto-datos | sonnet | Revisión especializada, solo cuando el plan la pide |
| prototipador, implementadores, tester, arquitecto-api, promotor | sonnet | Buen equilibrio entre calidad y costo |
| planner, revisor | sonnet (subir a opus solo en producción 🔴) | Decisiones de diseño |

## Ahorro en llamadas a APIs externas (también ahorra tiempo)
- Las integraciones guardan **respuestas de ejemplo** en `backend/src/integraciones/<servicio>/fixtures/`, que sirven para tests y mocks sin volver a llamar a la API.
- En prototipo se puede activar una **caché simple** (`INTEGRACIONES_CACHE=true`) para no repetir llamadas iguales.
