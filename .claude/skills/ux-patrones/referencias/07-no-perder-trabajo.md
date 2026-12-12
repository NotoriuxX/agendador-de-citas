# No perder trabajo

Aplica a todo formulario que guarda datos. Nadie debe perder lo que escribió por cerrar la pestaña, cambiar de página o porque se le venció la sesión.

1. **Aviso al salir:** si hay cambios sin guardar, al cerrar la pestaña o navegar dentro de la app aparece «Tienes cambios sin guardar. ¿Salir igual?» con «Seguir editando» como opción principal.
2. **Borrador automático:** cada 10 segundos, si hubo cambios, se guarda un borrador en el servidor (visible solo para su dueño, vence en 7 días). Los campos de datos personales no se guardan en el borrador. Un texto discreto dice «Borrador guardado 10:32».
3. **Recuperar:** al volver al formulario con un borrador, aparece arriba «Tienes un borrador sin guardar del 11-12 a las 10:32» con «Recuperar» y «Descartar».
4. **Sesión por vencer:** 2 minutos antes, aviso «Tu sesión vence pronto» con «Seguir conectado»; si vence, se guarda el borrador y al volver a entrar se ofrece recuperarlo.
5. **Guardar una sola vez:** el botón muestra «Guardando…» y se bloquea hasta la respuesta; si falla, el mensaje dice qué hacer y el código del error, y lo escrito sigue ahí.
6. **Al guardar con éxito** se borra el borrador y se confirma con un mensaje breve.

Registro de eventos (`salio_sin_guardar`, `envio_repetido`, borrador recuperado o descartado): skill `monitoreo`.
