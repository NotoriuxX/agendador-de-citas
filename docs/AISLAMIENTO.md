# Aislamiento entre proyectos

**Objetivo:** empezar un proyecto nuevo, o mejorar la biblioteca o el kit, **nunca rompe** un proyecto que ya funciona. Cada proyecto decide cuándo adopta un cambio.

## 1. Cada proyecto es autosuficiente (copia, no enlace)
| Qué | Cómo se aísla |
|---|---|
| Kit (`.claude/`, `docs/`, `CLAUDE.md`) | Se **copia** dentro de cada proyecto. Cambiar el kit en el proyecto A no toca al B |
| Piezas de la biblioteca | Se **copian** al reutilizar. El proyecto no importa nada desde `biblioteca-agentes/` en su código |
| Versión del kit | Archivo `KIT_VERSION` en la raíz de cada proyecto |
| Versión de cada pieza | Fijada en `docs/PIEZAS.md` |
| Reglas propias | `docs/PERSONALIZACION.md` (solo afecta a ese proyecto) |
| Claves y configuración | `.env` propio en `backend/` y `frontend/` |
| Base de datos | Propia: archivo SQLite dentro del proyecto o base PostgreSQL con nombre propio |
| Puertos | Propios, definidos en `PERSONALIZACION.md`, para correr varios proyectos a la vez |
| Dependencias | `node_modules` propio por proyecto; versiones fijadas en `package-lock.json` |
| Memoria de los agentes | `CLAUDE.md` del proyecto. **No** se ponen reglas de proyectos en la configuración global de Claude (`~/.claude/`), porque esa afecta a todos |

## 2. La biblioteca nunca cambia "por debajo"
- **Las versiones publicadas no se modifican.** Una mejora crea una versión nueva (`1.1.0`); la anterior queda guardada en `versiones/1.0.0/`.
- Un proyecto con `tabla@1.0.0` sigue funcionando igual aunque exista la `2.0.0`.
- Actualizar es **opcional y explícito**: `/actualizar-pieza <pieza>` en ESE proyecto, con revisión de cambios.
- Escribir en la biblioteca pide confirmación (`settings.json → ask`). Solo lo hace `/cosechar`.
- Cada pieza declara con qué versión del kit es compatible (`kit: ">=1.0 <2.0"`).

## 3. El kit también se versiona
- `KIT_VERSION` dice con qué versión del kit trabaja el proyecto.
- `docs/CHANGELOG-KIT.md` lista los cambios de cada versión y si requieren migración.
- `/actualizar-kit` lleva un proyecto a la versión nueva **conservando** su `PERSONALIZACION.md`, `DECISIONES-UX.md`, `registry.yaml`, tareas y documentación propia. Solo reemplaza las reglas generales (agentes, comandos, skills, docs base).

## 4. "Y que funcione": verificación
Después de reutilizar una pieza, actualizar una pieza o actualizar el kit, se ejecuta `/salud`:
- estructura y reglas (IDs en contrato/back/front, capas, `index.ts`)
- compatibilidad de las piezas con la versión del kit
- build y tests (si se pueden ejecutar)

Si algo falla, el cambio se revierte (checkpoint de Claude Code o Git) y el proyecto queda como estaba.

## 5. Nombres que no chocan
- Cada proyecto tiene un **alias** (`PERSONALIZACION.md`). Se usa en nombres de BD, puertos y carpetas temporales.
- Los IDs de conexión (`AUTH-01`) son por proyecto: dos proyectos pueden tener `AUTH-01` sin conflicto, porque nunca comparten contrato.
