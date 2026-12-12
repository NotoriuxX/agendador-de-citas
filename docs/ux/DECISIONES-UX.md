# Decisiones UX del proyecto

Lo que se decide aquí **manda sobre el catálogo general** (skill `ux-patrones`). Es el registro de "cómo hacemos las cosas en esta app", para que todas las pantallas se sientan parte del mismo sistema.

Lo actualizan: el revisor-ux (propone), tú (apruebas) y el cartógrafo (registra en `/cierre`).

## Decisiones generales
| ID | Tema | Decisión | Origen |
|---|---|---|---|
| UX-01 | Trato al usuario | Tuteo ("Revisa tus datos") | Inicial |
| UX-02 | Formatos | Fechas dd-mm-aaaa · miles con punto · RUT 12.345.678-9 · `shared/lib/formato.ts` | Inicial |
| UX-03 | Estados | Skeleton al cargar; vacío y error siempre con una acción | Inicial |
| UX-04 | Filtros | Arriba del listado, aplicados al instante, guardados en la URL, con chips | Inicial |
| UX-05 | Acciones reversibles | Hacer + "Deshacer"; confirmación solo si es irreversible | Inicial |
| UX-06 | Prioridad de dispositivo | Escritorio primero; móvil usable sin romperse | Inicial |

## Decisiones por variantes ganadoras
| ID | Pantalla / caso | Variante elegida | Por qué | Fecha · dominio |
|---|---|---|---|---|

## Patrones propios del proyecto
<!-- Componentes o flujos que inventamos nosotros y que se repiten -->
| ID | Patrón | Dónde se usa | Componente |
|---|---|---|---|
