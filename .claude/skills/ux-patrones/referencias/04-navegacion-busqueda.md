# 04 · Navegación, búsqueda y filtros

## Navegación
| Cantidad de secciones | Patrón |
|---|---|
| 2 a 5 | Menú superior o pestañas |
| 6 o más, o una app de uso diario | Menú lateral (colapsable), agrupado por tema |
| Jerarquía de 3 o más niveles | Migas de pan (breadcrumbs): `Inicio › Programas › MBA › Postulaciones` |

- La sección actual está **siempre marcada** en el menú.
- Cada pantalla tiene **un título** que coincide con el nombre en el menú.
- Las rutas son legibles: `/postulaciones/123`, no `/p?id=123&x=1`.
- El botón "Atrás" del navegador siempre funciona, porque el estado vive en la URL.

## Búsqueda
- Campo visible arriba del listado, con un placeholder que diga qué se puede buscar ("Buscar por nombre, RUT o correo").
- Búsqueda **mientras se escribe**, con *debounce* de 300 ms (`shared/hooks/useDebounce`).
- Resalta el texto que coincide en los resultados.
- Sin resultados: "No encontramos «xyz». Revisa la ortografía o [limpia los filtros]".

## Filtros
- **Pocos filtros (1 a 4):** visibles arriba del listado, siempre.
- **Muchos filtros:** los 2 o 3 más usados visibles + "Más filtros" en un panel.
- Los filtros activos se muestran como **chips** removibles, más un "Limpiar todo".
- Se aplican **al instante** (no hace falta un botón "Aplicar"), salvo que la consulta sea costosa.
- Todo filtro va a la URL: `/postulaciones?programa=mba&estado=pendiente`.
- Muestra el conteo: "128 postulaciones · 3 filtros activos".

## Orden
- Orden por defecto: el más útil (normalmente lo más reciente primero), indicado visualmente.
- Se cambia en el encabezado de la tabla o con un selector "Ordenar por".
