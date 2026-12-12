# 03 · Visualización de datos

## Elegir el formato según la pregunta del usuario
| El usuario quiere… | Patrón | Evitar |
|---|---|---|
| **Buscar y comparar registros** uno a uno (muchas columnas) | **Tabla** | Tarjetas (obligan a leer tarjeta por tarjeta) |
| **Recorrer pocos elementos ricos en contenido** (imagen, estado, acciones) | **Tarjetas** | Tabla con 15 columnas |
| **Ver la evolución en el tiempo** | **Gráfico de líneas** | Torta, barras 3D |
| **Comparar cantidades entre categorías** | **Barras** (horizontales si los nombres son largos), ordenadas de mayor a menor | Torta con más de 4 o 5 partes |
| **Ver la proporción de un total** (2 a 4 partes) | Barra apilada al 100% o torta simple | Torta con muchas partes |
| **Ver un embudo** (etapas que se van reduciendo) | Embudo o barras con % de conversión entre etapas | Líneas |
| **Saber "cómo vamos" de un vistazo** | **KPI**: número grande + comparación ("+12% vs mes anterior") + mini tendencia | Solo el número, sin referencia |
| **Ver dónde ocurre algo** | Mapa (solo si la ubicación importa) | Mapa decorativo |

## Tablas
- Columnas numéricas **alineadas a la derecha**, texto a la izquierda.
- Encabezados ordenables (clic → orden ascendente/descendente, con flecha visible).
- Más de 25 filas: paginación (25/50/100) o scroll virtual si son miles.
- Las acciones por fila van al final o en un menú "⋯". La selección múltiple usa una barra de acciones que aparece al seleccionar.
- Primera columna fija si hay scroll horizontal.
- Totales al pie si sumarlos tiene sentido.

## Gráficos
- Título que diga **la conclusión**, no solo el tema: "Las postulaciones subieron 18% en noviembre", no "Postulaciones por mes".
- Eje Y desde cero en barras. Máximo 5 a 7 colores; el resto se agrupa como "Otros".
- Etiqueta directa en las series cuando son pocas (en vez de leyenda lejana).
- Tooltip con el valor exacto y su formato (`1.234`, `45,2%`).
- Siempre con alternativa de tabla o "ver datos" para accesibilidad y exportación.

## Dashboards
- Arriba, de 3 a 5 KPIs. Al medio, la tendencia principal. Abajo, el detalle (tabla).
- Filtros globales (fecha, programa) arriba y en la URL.
- Cada número debe responder "¿y esto es bueno o malo?" (comparación, meta o semáforo).

## Variantes típicas para comparar (skill `variantes-ui`)
- Tabla vs tarjetas (para listados)
- Gráfico vs tabla resumen (para análisis)
- KPIs arriba vs panel lateral (para dashboards)
