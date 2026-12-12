# 01 · Estados de una pantalla

Toda pantalla o bloque que depende de datos tiene **4 estados**. El hook del módulo los entrega (`{ datos, cargando, error }`) y la vista los muestra todos.

| Estado | Patrón | Anti-patrón |
|---|---|---|
| **Cargando** | *Skeleton* con la forma del contenido (filas grises si es tabla, tarjetas grises si son tarjetas). Si demora más de 10 s: "Esto está tardando más de lo normal…" | Pantalla en blanco · spinner gigante que tapa todo · el contenido "salta" al cargar |
| **Vacío** | Mensaje que explica **por qué** está vacío + **qué hacer**: "Aún no hay postulaciones para este programa. [Cambiar filtros]" o "[Crear la primera]" | "No hay datos" · tabla con solo encabezados |
| **Error** | Qué pasó en lenguaje simple + acción: "No pudimos cargar las postulaciones. [Reintentar]". Mantiene visible lo que ya se había cargado | "Error 500" · stack trace · borrar lo que ya se veía |
| **Con datos** | El contenido | — |

## Casos especiales
- **Vacío por filtros ≠ vacío real:** si hay filtros activos, el mensaje lo dice y ofrece "Limpiar filtros".
- **Carga parcial:** si una parte falla (por ejemplo, el gráfico), solo esa parte muestra el error; el resto de la pantalla funciona.
- **Recarga en segundo plano:** al refrescar datos ya visibles, no vuelvas al skeleton: usa un indicador pequeño ("Actualizando…").
- **Datos desactualizados:** si vienen de una API externa con caché, muestra "Actualizado hace 5 min".

## Checklist
- [ ] Los 4 estados existen y se pueden ver (probar cortando la API)
- [ ] El skeleton tiene la forma del contenido final
- [ ] Vacío y error tienen una acción clara
- [ ] Un error en una parte no rompe toda la pantalla
