# Instrumentar una acción

## Backend (una vez por proyecto: `shared/monitoreo`)
1. **Middleware de rastreo:** toma `x-rastreo-id` si llega desde la pantalla o crea uno nuevo; lo deja en el contexto de la petición y lo devuelve en la cabecera de la respuesta.
2. **`registrarAuditoria({accion, entidad, entidadId, antes, despues})`:** calcula la diferencia campo a campo, enmascara los campos marcados como sensibles en el contrato y escribe en `monitoreo.bitacora` **dentro de la misma transacción** que el cambio en acciones sensibles.
3. **Manejador de errores:** todo error no controlado se registra en `monitoreo.eventos` (`tipo: error`) con un `codigo` corto y se responde `{ error: "No se pudo guardar", codigo: "PAT-7F3A" }`. El detalle técnico queda solo en el registro y en la herramienta de errores.
4. **Idempotencia:** las acciones que crean o envían aceptan una cabecera `idempotency-key`; si la misma clave llega dos veces en 10 minutos, se devuelve la primera respuesta y se registra `envio_repetido`.
5. **Cliente de APIs externas** (`backend/src/integraciones/`): cada llamada registra `api_externa` con servicio, duración y resultado; sobre el umbral de lentitud, `severidad: aviso`.
6. **Consultas a datos personales:** el cliente de esa API escribe en `monitoreo.consultas_personales` antes de devolver el dato.
7. **Permisos y exportaciones:** cambiar un rol o exportar escribe en la bitácora con `accion: cambiar_permiso` o `exportar` y el conteo de registros.

En el servicio de cada acción, la receta es:
```ts
const antes = await repo.obtener(id)
const despues = await repo.actualizar(id, datos)
await registrarAuditoria({ accion: 'enviar', entidad: 'patentes', entidadId: id, antes, despues })
```

## Frontend (una vez por proyecto: `shared/monitoreo`)
1. **`apiClient`** genera el `rastreo_id` y la `idempotency-key` por envío, y muestra el código de error al usuario.
2. **`useEnvio()`:** bloquea el botón mientras guarda; si el usuario insiste, cuenta los clics y registra `envio_repetido`.
3. **`useNoPerderTrabajo(formulario)`:** aviso al salir, borrador automático cada 10 segundos con cambios, recuperar al volver, aviso de sesión por vencer y evento `salio_sin_guardar` (campos cambiados y tiempo, nunca los valores).
4. **Embudo:** al abandonar, registra el último campo tocado (`embudo_abandono`).
5. **Botón «Reportar problema»** en el menú: texto libre del usuario más el último `rastreo_id` y la pantalla; crea `reporte_usuario`.
6. **Rendimiento:** tiempo de carga de cada pantalla; sobre el umbral, evento `lento`.

## Qué no se registra nunca
Valores de formularios, contraseñas, tokens, datos personales (RUT, nombres, correos, teléfonos, direcciones) ni el contenido de archivos.
