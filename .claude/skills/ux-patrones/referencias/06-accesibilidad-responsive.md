# 06 · Accesibilidad y responsive

## Accesibilidad (mínimos obligatorios en producción; recomendados en prototipo)
- **Contraste:** texto normal 4,5:1 como mínimo y texto grande 3:1. Los tokens de `tokens.css` ya lo cumplen; no inventes colores.
- **El color nunca es la única señal:** un estado "error" lleva ícono o texto, no solo color rojo. Las series de un gráfico llevan etiqueta.
- **Teclado:** todo se puede usar con Tab, Enter y Esc. Orden lógico de foco. **Foco visible** (nunca `outline: none` sin reemplazo).
- **Etiquetas:** cada campo tiene un `<label>` asociado. Los botones que son solo íconos llevan `aria-label`.
- **Semántica:** `<button>` para acciones y `<a>` para navegar (nunca `<div onClick>`). Un `<h1>` por página y títulos en orden.
- **Imágenes:** `alt` descriptivo, o `alt=""` si son decorativas.
- **Mensajes dinámicos** (toasts, errores) anunciados con `aria-live`.
- **Modales:** el foco entra al modal, no se escapa, y vuelve al botón que lo abrió al cerrarse.

## Responsive
| Ancho | Ajustes |
|---|---|
| Móvil (< 640px) | Una columna. Menú en hamburguesa o barra inferior. Tablas → tarjetas apiladas o scroll horizontal con la primera columna fija. Botones a lo ancho |
| Tablet (640 a 1024px) | Dos columnas cuando tenga sentido. Menú lateral colapsado |
| Escritorio (> 1024px) | Layout completo |

- Zonas táctiles de **44×44 px** como mínimo.
- Nada depende del *hover* para funcionar (en móvil no existe).
- Texto base de 16 px como mínimo (evita el zoom automático en móviles).
- Las herramientas internas pueden priorizar escritorio, pero **nunca romperse** en móvil.
