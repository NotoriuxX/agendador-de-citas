# 02 · Captura de información (formularios)

## Elegir el formato
| Situación | Patrón |
|---|---|
| 1 a 3 campos | En línea, en la misma pantalla (o un modal pequeño) |
| 4 a 7 campos | Formulario de una columna en una página |
| Más de 7 campos o temas distintos | **Por pasos** (wizard) con indicador "Paso 2 de 4" y botón Atrás que no borra nada |
| Edición rápida de un dato en una tabla | Edición en línea (clic → campo → Enter guarda, Esc cancela) |
| Datos que el usuario va completando en el tiempo | Autoguardado + "Guardado hace un momento" |

## Reglas de campos
- **Etiqueta arriba del campo**, siempre visible. El placeholder solo sirve como ejemplo ("ej: 12.345.678-9"), nunca como etiqueta.
- **Una columna.** Dos columnas solo para pares naturales (Nombre | Apellido).
- **El tipo de control según el dato:**
  | Dato | Control |
  |---|---|
  | 2 a 5 opciones excluyentes | Radio buttons visibles |
  | 6 a 15 opciones | Select |
  | Más de 15 opciones | Autocompletar con búsqueda |
  | Sí/No que se aplica al instante | Switch |
  | Sí/No que se aplica al enviar | Checkbox |
  | Fecha | Selector de fecha + permitir escribir `dd-mm-aaaa` |
  | RUT, teléfono, montos | Campo con formato automático mientras se escribe |
- **Marca los opcionales**, no los obligatorios ("Teléfono (opcional)"), si la mayoría de los campos son obligatorios.
- **Valores por defecto inteligentes:** fecha de hoy, el último programa usado, la región más común.

## Validación
- Valida **al salir del campo** (on blur), no mientras se escribe. Excepción: los indicadores de fortaleza o de formato.
- El error aparece **debajo del campo**, en rojo, y dice cómo arreglarlo: "El RUT debe tener dígito verificador (ej: 12.345.678-9)".
- Al enviar con errores: lleva el foco al primer campo con error y muestra un resumen arriba si hay más de 3 errores.
- La validación del frontend usa **el mismo schema Zod del contrato** que el backend, para que nunca se contradigan.
- **No deshabilites el botón Enviar** para "obligar" a completar: déjalo activo y muestra los errores al presionarlo.

## Botones
- Primario a la derecha ("Guardar"), secundario a la izquierda ("Cancelar").
- El texto del botón dice la acción: "Crear postulación", no "Aceptar".
- Al enviar: el botón muestra "Guardando…" y se bloquea para evitar doble envío.

## Anti-patrones
- Borrar todo el formulario cuando hay un error del servidor
- Pedir el mismo dato dos veces (salvo contraseñas)
- Campos sin etiqueta o con la etiqueta solo dentro del campo
- Captcha o confirmaciones innecesarias en herramientas internas
