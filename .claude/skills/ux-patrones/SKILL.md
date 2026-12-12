---
name: ux-patrones
description: Catálogo de patrones UX del proyecto (estados, formularios, visualización de datos, navegación, acciones, accesibilidad). Úsalo al crear o modificar cualquier pantalla, al armar variantes o al evaluar la experiencia.
---

# Patrones UX

## Cómo usar esta skill (sin gastar tokens de más)
1. **Primero lee `docs/ux/DECISIONES-UX.md`**: son las decisiones ya tomadas en ESTE proyecto y mandan sobre el catálogo general.
2. Luego abre **solo** la referencia que necesitas:

| Si vas a… | Lee |
|---|---|
| Hacer cualquier pantalla que carga datos | `referencias/01-estados.md` (siempre) |
| Pedir datos al usuario (formularios, filtros de ingreso) | `referencias/02-captura.md` |
| Mostrar datos (tablas, tarjetas, gráficos, KPIs) | `referencias/03-visualizacion.md` |
| Armar menús, búsqueda, filtros u orden | `referencias/04-navegacion-busqueda.md` |
| Botones, confirmaciones, mensajes de éxito/error | `referencias/05-acciones-feedback.md` |
| Revisar accesibilidad y móvil | `referencias/06-accesibilidad-responsive.md` |
| Hacer un formulario que guarda datos (aviso al salir, borrador, recuperar, sesión por vencer) | `referencias/07-no-perder-trabajo.md` |

3. Usa los componentes de `frontend/src/shared/ui/` (ver `frontend/src/shared/ui/CATALOGO.md`). Si un patrón necesita un componente que no existe, créalo en `shared/ui` (riesgo 🟡), no dentro del módulo.

## Reglas que aplican a TODAS las pantallas
1. **4 estados siempre:** cargando, vacío, error y con datos. Ninguna pantalla muestra una pantalla en blanco.
2. **Una acción principal por pantalla:** un solo botón primario. El resto son secundarios o enlaces.
3. **El estado vive en la URL** cuando el usuario lo querría compartir o recargar: filtros, orden, página, pestaña y variante (`?v=`).
4. **Lenguaje del usuario:** nada de "Error 500" o "null". Los mensajes dicen qué pasó y qué hacer.
5. **Formatos chilenos por defecto:** fechas `dd-mm-aaaa`, miles con punto (`1.234`), decimales con coma, RUT `12.345.678-9`, montos `$1.234.567`. Todo con `shared/lib/formato.ts`.
6. **Consistencia antes que creatividad:** si `DECISIONES-UX.md` ya define cómo se hace algo (por ejemplo, "filtros arriba de la tabla"), se hace igual en todas partes.

7. **Nadie pierde lo que escribió:** todo formulario que guarda datos sigue `referencias/07-no-perder-trabajo.md`.

## Registrar una decisión nueva
Cuando se elige un patrón que se va a repetir (por ejemplo, al decidir entre variantes), agrégalo a `docs/ux/DECISIONES-UX.md`:
```
| UX-07 | Listados de más de 20 filas | Tabla con paginación de 25, filtros arriba | 2026-12-10 · postulaciones (ganó ?v=a vs tarjetas) |
```
