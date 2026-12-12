# Kit de agentes full-stack (React + Node)

## La idea en una imagen
```
              packages/contracts  (el idioma común: endpoints con ID)
                 ▲                         ▲
     implementa  │                         │  consume
                 │                         │
backend/src/modules/<dominio>   ⇄   frontend/src/modules/<dominio>
 routes→controller→service→repo      pages→components→hooks→services
```
- Cada funcionalidad es un **dominio** con el mismo nombre en los 3 lugares.
- Cada endpoint tiene un **ID** (ej. `AUTH-03`) que lo sigue por todo el código y los documentos.
- **`registry.yaml`** dice qué hace cada módulo y **`docs/CONEXIONES.md`** qué está conectado con qué.

## Qué hay en el kit
| Carpeta / archivo | Para qué |
|---|---|
| `CLAUDE.md` (+ `frontend/CLAUDE.md`, `backend/CLAUDE.md`) | Reglas que Claude lee solo |
| `registry.yaml` | Mapa por dominio: módulos front y back, tablas, exports, dependencias y conexiones |
| `docs/FORMA-DE-TRABAJO.md` | Tipos de tarea, flujos, estados y aprobaciones |
| `docs/ESTRUCTURA-FRONTEND.md` / `ESTRUCTURA-BACKEND.md` | Carpetas, capas y dónde va cada cosa |
| `docs/CONEXIONES.md` | Tabla de endpoints: contrato ⇄ back ⇄ front y su estado |
| `docs/CALIDAD.md` | Definición de "listo" y matriz de riesgo |
| `docs/tareas/` | Una tarea = un archivo; TABLERO + plantilla + ejemplo T-001 |
| `docs/decisiones/` | ADRs (por qué se decidió algo) |
| `docs/MAPA-AGENTES.md` | **Empieza aquí:** boceto de agentes, skills, comandos y forma de trabajo |
| `docs/FASES.md` | 🧪 Prototipo vs 🚀 producción y cómo se promueve un dominio |
| `.claude/agents/` | 16 agentes: explorador, revisor-ux, bibliotecario, planner, prototipador, arquitecto-api, implementador-back, implementador-front, tester, revisor, cartografo, promotor, inventario, guardian-seguridad, arquitecto-datos, diagramador |
| `docs/AHORRO-TOKENS.md` | Reglas de contexto mínimo, flujo liviano y modelo por agente |
| `docs/PERSONALIZACION.md` | **Lo que este proyecto hace distinto del kit** (gana sobre todo lo demás) |
| `docs/AISLAMIENTO.md` · `KIT_VERSION` · `docs/CHANGELOG-KIT.md` | Cómo se aíslan los proyectos y cómo se versiona el kit |
| `docs/LECCIONES.md` | Errores y mejoras de este proyecto (materia prima del aprendizaje) |
| `docs/PIEZAS.md` | Piezas de la biblioteca usadas, su versión y las modificaciones locales |
| `docs/ux/DECISIONES-UX.md` | Decisiones UX del proyecto (mandan sobre el catálogo general) |
| `docs/INTEGRACIONES.md` | Catálogo legible de APIs externas |
| `ideas/` | Bocetos desechables de la fase 💡 (nunca se importan desde el código) |
| `.claude/commands/` | `/idea`, `/graduar`, `/proto`, `/cierre`, `/tarea`, `/promover`, `/tablero`, `/conexiones`, `/integraciones`, `/ux`, `/biblioteca`, `/reutilizar`, `/cosechar`, `/actualizar-pieza`, `/salud`, `/actualizar-kit`, `/aprender`, `/mejorar-kit`, `/inventario`, `/probar`, `/cobertura`, `/diagramar`, `/exponer`, `/retomar`, `/monitoreo`, `/privacidad` |
| `.claude/skills/` | `crear-dominio`, `conectar-endpoint`, `integrar-api-externa`, `variantes-ui`, `ux-patrones`, `cambiar-contrato`, `entregar-cambio` |
| `.claude/settings.json` | Pide permiso antes de tocar contratos, base de datos y config; bloquea `.env` y las migraciones |
| `packages/contracts/`, `backend/`, `frontend/` | Código de ejemplo del dominio `auth` conectado de punta a punta |

## Cómo usarlo
1. Copia el contenido del kit en la raíz de tu proyecto.
2. **Proyecto existente:** ejecuta `/inventario` y revisa `docs/INVENTARIO.md`.
   **Proyecto nuevo:** borra los ejemplos que no uses y ajusta `registry.yaml`.
2b. **Idea:** `/idea <idea>` (o bocetos en v0 de Vercel) y `/graduar <idea>` cuando esté clara.
3. **Prototipo:** `/proto <lo que quieres probar>` todas las veces que necesites, y `/cierre` al final del día.
4. **Producción:** `/promover <dominio>` y, desde ahí, `/tarea <lo que quieres>` (con aprobación del plan).
5. Al empezar el día: `/tablero`. Al cerrar la semana: `/conexiones`.

Funciona igual en **VS Code con la extensión de Claude Code** y en **Orca** (cada sesión de Claude Code lee estos archivos).
Con **solo la app de Claude**: crea un Proyecto por agente, usa como instrucciones el texto de cada `.claude/agents/*.md` y sube `CLAUDE.md`, `registry.yaml`, `docs/CONEXIONES.md` y la tarea como conocimiento.

## Configuración necesaria (una vez)
Alias de imports en ambos `tsconfig.json`:
```json
"paths": { "@/*": ["src/*"], "@contracts": ["../packages/contracts/src"] }
```
En el frontend, replica los mismos alias en `vite.config.ts` → `resolve.alias`.
