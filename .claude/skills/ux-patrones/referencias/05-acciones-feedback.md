# 05 · Acciones y retroalimentación

## Jerarquía de botones
| Tipo | Uso | Cantidad |
|---|---|---|
| **Primario** (relleno, color principal) | La acción más importante de la pantalla | 1 por pantalla o modal |
| **Secundario** (borde) | Acciones alternativas (Cancelar, Exportar) | Los que hagan falta |
| **Peligro** (rojo) | Eliminar, anular | Solo en confirmaciones o menús |
| **Enlace** | Navegar, acciones menores | — |

## Confirmar vs deshacer
| La acción… | Patrón |
|---|---|
| Se puede revertir fácilmente (archivar, mover, cambiar estado) | **Hacerla al instante + "Deshacer"** en un aviso de 5 a 8 s |
| No se puede revertir (eliminar definitivo, enviar un correo masivo, pagar) | **Confirmación** que nombra el objeto y las consecuencias: "¿Eliminar la postulación de Ana Pérez? Esta acción no se puede deshacer." Botón rojo "Eliminar postulación" |
| Afecta a muchos registros | Confirmación con la cantidad: "Vas a enviar 1.240 correos" |

No confirmes acciones triviales: eso entrena al usuario a aceptar sin leer.

## Retroalimentación
| Situación | Patrón |
|---|---|
| Acción exitosa simple | Aviso breve (toast) abajo, de 3 a 5 s: "Postulación guardada" |
| Acción exitosa que cambia de pantalla | Mostrar el resultado (el registro creado) en vez de un toast |
| Error de una acción | Mensaje junto al lugar del problema, que no desaparece solo |
| Proceso largo (más de 3 s) | Barra de progreso o pasos; si pasa de 30 s, permitir seguir trabajando y avisar al terminar |
| Respuesta inmediata percibida | Actualización optimista (se ve el cambio al tiro y se revierte si falla) |

## Textos (microcopy)
- Los botones son verbos con objeto: "Descargar reporte", "Crear programa".
- Los mensajes de error dicen qué pasó y qué hacer, sin culpar al usuario.
- Sin jerga técnica: "No pudimos conectarnos con el sistema de postulaciones", no "Timeout en apiX".
- Tuteo o usted: lo que diga `DECISIONES-UX.md`, igual en toda la app.
