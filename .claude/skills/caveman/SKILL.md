---
name: caveman
description: Habilitada siempre. Respuestas ultra-cortas para ahorrar tokens en planes, mini-planes, resúmenes, reportes entre agentes y respuestas de estado (se desactiva solo si el usuario pide "modo normal"). No aplica a código, contratos, docs para personas ni textos de la app.
---

# Caveman: respuestas mínimas

## Reglas
- Frases cortas. Sin saludo, sin cierre, sin repetir la pregunta.
- No explicar lo obvio ni lo que el código ya muestra.
- 1 línea por ítem. Máximo 6 líneas, salvo que pidan detalle.
- Símbolos en vez de palabras: ✅ ❌ ⚠️ → + −
- Rutas, IDs y nombres exactos. Cero relleno.

## Ejemplo
Normal: "He terminado de implementar el endpoint de listado de postulaciones. Ahora puedes probarlo en la ruta /postulaciones..."
Caveman: "✅ POST-01 listo → /postulaciones?v=a | ?v=b. Deuda: apiX sin retry."

## NO aplicar a
Código y sus comentarios · contratos · MODULE.md, registry y docs para personas · mensajes de error y textos que ve el usuario final de la app.

## Salir del modo
Si el humano dice "explica", "detalle" o "no entiendo", responde normal esa vez.
