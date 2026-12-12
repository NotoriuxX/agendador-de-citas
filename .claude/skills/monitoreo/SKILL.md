---
name: monitoreo
description: Receta para dejar cada acción de la app registrada y vigilada - bitácora de auditoría (antes y después), errores con código de rastreo, comportamiento del usuario (doble envío, reintentos, salió sin guardar), seguridad (intentos de ingreso, bloqueos, permisos, exportaciones, consultas a datos personales), salud, rendimiento y consumo. Úsala al crear o cambiar cualquier acción que guarda datos, cambia permisos, exporta o consulta datos de personas, y cuando el plan marque "monitoreo".
---

# Monitoreo: que todo quede registrado y que se sepa cuando algo falla

## Cómo usarla sin gastar tokens
Lee solo la referencia que necesitas:
| Si vas a… | Lee |
|---|---|
| Crear las tablas de registro (una vez por proyecto) o tocar su esquema | `referencias/01-registros.md` |
| Instrumentar una acción en el backend o una pantalla en el frontend | `referencias/02-instrumentar.md` |
| Montar salud, rendimiento, alertas, consumo y resumen semanal | `referencias/03-salud-alertas.md` |
La configuración propia del proyecto (umbrales, retención, correos de alerta, códigos) está en `docs/monitoreo/CONFIG.md` y manda sobre esta skill.

## Checklist por acción que guarda o cambia algo (obligatoria)
1. **Código de rastreo:** la petición lleva su `rastreo_id` (lo pone el middleware) y viaja a la bitácora, a los errores y a la respuesta.
2. **Bitácora:** una fila con quién (ID de usuario, nunca nombre ni RUT), acción, entidad, ID, **antes y después solo de los campos que cambiaron**, con los campos sensibles enmascarados.
3. **Errores:** todo error se registra con un código legible (`<DOM>-<4 letras>`, ej. `PAT-7F3A`) y se le muestra al usuario ese código, nunca detalles internos.
4. **Sin duplicados:** el botón se bloquea mientras guarda y el servidor ignora un envío repetido (clave de idempotencia). Si llegan envíos repetidos, se registra el evento `envio_repetido`.
5. **No perder trabajo** (formularios): aviso al salir con cambios, borrador automático, recuperar borrador y aviso de sesión por vencer (skill `ux-patrones`, referencia 07). Se registra `salio_sin_guardar` (sin los valores escritos).
6. **Seguridad**, si aplica: cambios de permisos y roles, exportaciones (cuántos registros), consultas a datos personales por API (quién, cuándo, para qué; nunca el dato) e intentos de ingreso y bloqueos.
7. **APIs externas:** cada llamada registra duración y resultado.
8. La **ficha funcional** de la acción dice qué deja en la bitácora.

## Reglas que nunca se rompen
- **Nada de datos personales en los registros:** solo IDs, códigos y conteos. Los campos sensibles del antes y después se enmascaran (`***`).
- **La bitácora no se edita ni se borra:** solo se agregan filas (permisos por fila: insertar sí; actualizar y borrar, nadie).
- **Todo registro tiene tiempo de vida** (ver `docs/monitoreo/CONFIG.md`): por defecto auditoría y seguridad 1 año, errores 90 días, eventos de uso 30 días, borradores 7 días.
- **Registrar nunca rompe la acción:** si falla escribir un evento de uso, la acción sigue; si falla la bitácora de una acción sensible, la acción no se confirma.
- **Detectar no basta:** si el monitoreo muestra un problema repetido (muchos abandonos, muchos reintentos), se anota en `docs/LECCIONES.md` y se propone una tarea.
