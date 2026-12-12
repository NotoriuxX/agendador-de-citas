# Git: un commit por solicitud

Git es nuestro punto de retorno: cada solicitud queda guardada y se puede volver a ella sin perder lo que se hizo.

## Ramas
- `main`: siempre funciona. Nadie trabaja directo aquí.
- Una rama por tarea: `T-012-inventario-paginado` (el agente la crea al aprobar el plan).

## Commits: uno por solicitud
No se hace un commit por cada archivo ni por cada paso. Al terminar **cada solicitud** (una vuelta de `/proto`, una `/tarea`, un `/probar` que cambió pruebas o un cierre) se hace **un** commit con todo lo de esa solicitud:
```
tipo(area/dominio): qué se pidió, en una línea [T-XXX] [IDs]
```
- **tipo:** `feat`, `fix`, `proto`, `test`, `docs`, `refactor`, `chore`, `cierre`
- Ejemplos: `proto(inventario): listado paginado de 50 en 50 [T-012] [INV-02]` · `cierre: adjuntos de patentes a medias, falta validar tamaño`
- Si la solicitud queda a medias, el commit va igual y la tarea (o `CONTINUAR.md`) dice qué falta.

## Permisos (en `.claude/settings.json`)
| Acción | Permiso |
|---|---|
| `status`, `diff`, `log`, `show` | ✅ Libre |
| `add` y `commit` al terminar la solicitud | ✅ Libre |
| Crear rama (`switch -c`), `stash` | ✅ Libre |
| `push`, `merge`, `rebase`, `revert`, `reset` | ✋ Pide aprobación |
| `push --force`, `reset --hard`, `branch -D`, `clean` | ⛔ Bloqueado |

**Push solo cuando hace falta** (para verlo en el entorno de pruebas, al cerrar el día o antes de unir a `main`): cada push publica una versión en Vercel, así que no se sube cada commit.

## Lo que git NO deshace
Mientras trabaja, el agente puede editar y ejecutar libremente dentro del proyecto, porque git lo recupera. Pero git no recupera:
- **la base de datos** (migraciones, datos borrados o cambiados): por eso las migraciones piden aprobación y se prueban en la base de pruebas;
- **archivos sin seguimiento** (`.env`, archivos nuevos sin commit, lo que está en `.gitignore`): por eso `rm -rf` y `git clean` están bloqueados;
- **acciones hacia afuera** (correos enviados, registros creados en otro servicio, cobros).
Todo lo que toca esas tres cosas sigue pidiendo permiso.

## Volver atrás
- Ver el historial: `git log --oneline`.
- Deshacer una solicitud ya guardada: `git revert <commit>` (pide aprobación; crea un commit nuevo que la anula, sin borrar historia).
- Dentro de una misma sesión, Claude Code también tiene `/rewind` para deshacer ediciones de archivos (no deshace comandos ni la base de datos).

## Reglas
- `.env` siempre en `.gitignore`. Nunca se hace commit de claves.
- Se integra a `main` solo con la tarea `cerrada`, y con aprobación.
