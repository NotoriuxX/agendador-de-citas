# Alternativas cuando falta un contrato o una autorización

Objetivo: lograr la misma funcionalidad sin exponer datos personales mientras no esté firmado. Se ofrecen en este orden:

1. **Seudonimizar (la primera opción para IA y proveedores):** antes de enviar, reemplazar cada dato identificador por un código (`RUT 12.345.678-9` → `Titular-0042`, nombre → `Chofer-07`). La tabla de equivalencias queda solo en nuestro servidor, nunca sale. Al recibir la respuesta, se reemplazan los códigos por los datos reales antes de mostrar. La IA o el proveedor trabaja igual y nunca ve a la persona.
   - Implementación: `shared/privacidad/seudonimizar.ts` con `seudonimizar(texto, campos) → {texto, mapa}` y `restaurar(texto, mapa)`; el mapa vive solo en memoria de la petición o en una tabla con vencimiento corto.
   - Ojo: un texto libre puede traer datos escondidos (un correo dentro de un comentario). Se aplican patrones para RUT, correos, teléfonos y patentes antes de enviar.
2. **Datos agregados o anónimos:** enviar conteos, promedios o categorías en vez de registros individuales (por ejemplo, «12 choferes con licencia por vencer este mes» en vez de la lista).
3. **Procesar sin el proveedor:** hacer ese paso en nuestro servidor (regla, cálculo o búsqueda) y enviar a la IA solo el resultado sin identidad.
4. **Pedir solo el dato mínimo:** si la función necesita saber si la licencia está vigente, no hace falta enviar el nombre ni el RUT.
5. **Construir y dejar apagado:** la función se programa completa detrás de un interruptor (`privacidad.<funcion>.habilitada = false`) y se enciende cuando el contrato o la autorización esté firmado.

En la tarea se anota la alternativa elegida. Si después se firma, se puede volver a la versión con datos reales con una nueva solicitud.
