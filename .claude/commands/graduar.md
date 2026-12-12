---
description: Pasa una idea (💡) a prototipo (🧪) si cumple el checklist. Crea el dominio y deja listo el primer /proto.
argument-hint: <nombre de la idea>
---

Idea: **$ARGUMENTS** (carpeta `ideas/$ARGUMENTS/`)

1. Lee `ideas/$ARGUMENTS/IDEA.md` y revisa el **checklist de graduación**. Muestra cada punto con ✅ o ❌:
   - [ ] ¿Se sabe qué problema resuelve y para quién?
   - [ ] ¿Se eligió UN enfoque (ya no se duda entre varios)?
   - [ ] ¿Se sabe qué datos necesita y de dónde salen (qué API, qué BD)?
   - [ ] ¿Se sabe a qué dominio pertenece (existente o nuevo)?
2. Si hay algún ❌: **detente**, explica qué falta y sugiere el siguiente `/idea`.
3. Si todo está ✅: pregunta "¿Graduamos?" y espera un sí.
4. Con el sí:
   - Si el dominio no existe: skill `crear-dominio` con `fase: prototipo`.
   - En el `MODULE.md` del dominio, agrega "Origen: ideas/$ARGUMENTS" con un resumen de 3 líneas del enfoque elegido.
   - Mueve la carpeta a `ideas/_graduadas/$ARGUMENTS/` (queda como referencia visual; **su código no se copia**).
   - Propón el primer `/proto` ya redactado, listo para ejecutar.
