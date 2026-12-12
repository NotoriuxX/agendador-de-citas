# Lecciones de este proyecto (errores y mejoras)

Cada vez que algo sale mal o se descubre una forma mejor, se anota aquí **en una línea**. Es la materia prima para que el sistema aprenda: `/aprender` decide qué queda solo en este proyecto y qué sube a la biblioteca para mejorar el kit para todos.

## Cuándo se registra una lección (lo hacen los agentes, solos)
| Evento | Quién la anota |
|---|---|
| Un test falla por algo que una regla pudo evitar | tester |
| El revisor o el revisor-ux rechaza algo por un error repetible | revisor / revisor-ux |
| `/salud` encuentra un ❌ | orquestador |
| Tú corriges a un agente ("no, así no se hace") | orquestador |
| Un agente se bloquea o pide algo que el kit no explica | el agente afectado |
| Se descubre un atajo o una forma mejor que funcionó | quien lo descubrió |

## Formato
`fecha · tipo · qué pasó · causa · cómo se resolvió · regla propuesta · alcance`

- **tipo:** ❌ error · 💡 mejora · ⚠️ casi-error
- **alcance:** `local` (solo este proyecto) · `pieza:<nombre>` (afecta una pieza de la biblioteca) · `kit` (le serviría a todos los proyectos)

## Pendientes de procesar
| Fecha | Tipo | Qué pasó | Causa | Resolución | Regla propuesta | Alcance |
|---|---|---|---|---|---|---|

## Procesadas (por /aprender)
| Fecha | Lección | Destino |
|---|---|---|
