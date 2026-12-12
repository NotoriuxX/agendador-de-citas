---
name: privacidad
description: Cumplimiento de la Ley 21.719 (protección de datos personales, Chile) en el diseño y el código. Úsala cuando una solicitud crea, guarda, muestra, consulta, exporta o envía datos de personas (usuarios del sistema o terceros), usa decisiones automatizadas o IA sobre personas, o agrega un proveedor que trata datos. Vigencia de la ley 21.719 - 15 de octubre de 2027 (Ley 21.855); se diseña desde ya.
---

# Privacidad · Ley 21.719

La ley regula todo **tratamiento**: recolectar, guardar, consultar, mostrar, enviar o borrar datos de una persona. No basta con "no guardar": consultar por API y mostrar también es tratamiento.

## Regla del proyecto
- **Datos personales de terceros** (no usuarios del sistema, ej. dueños de vehículos): **no se guardan**. Se consultan por API en el momento, se muestran y se registra la consulta (skill `monitoreo`).
- **Datos de los usuarios del sistema** (cuenta, rol, registros de seguridad): **solo los mínimos** para la finalidad declarada en `docs/privacidad/RAT.md`.
- **La IA no recibe datos personales por defecto.** Si una función lo necesita, se aplica el aviso de abajo: con contrato de encargado firmado y confirmación, se puede; si no, se usan las alternativas (primero, seudonimizar).

## Avisar, no restringir
La privacidad **se advierte y se confirma; no se bloquea**. Quien programa puede saber cosas que el agente no ve (por ejemplo, que los choferes ya firmaron su consentimiento o que el contrato con el proveedor existe). Cuando el checklist detecta algo, el agente se detiene **solo para preguntar**, con este formato:

```
⚠️ Privacidad · <qué detectó, en una línea>
Esta función <envía / guarda / muestra> <datos> de <titulares> <a quién / dónde>.
Para hacerlo se necesita: <contrato de encargado firmado con X | consentimiento o base legal de los titulares | aviso en la política | evaluación de impacto>.
¿Está resuelto y quieres continuar?
  1. Sí, continuar
  2. No o no sé → ver opciones para lograr lo mismo
```
- **Si responde sí:** se confía en el equipo y se continúa sin cambios ni preguntas extra. **No se piden documentos**: el respaldo lo guarda la organización, fuera del alcance de la IA. Solo se anota en la tarea `Privacidad confirmada por el equipo · <fecha>` y en `docs/privacidad/RAT.md` o `ENCARGADOS.md` con estado `confirmado por el equipo`.
- **Si responde no:** se ofrecen alternativas que mantienen la misma funcionalidad (referencia `04-alternativas.md`): seudonimizar, usar datos agregados, procesar sin enviar al proveedor, pedir solo el dato mínimo, o dejar la función construida y apagada hasta que se firme. La persona elige y se sigue.
- Nunca se pregunta dos veces lo mismo en la misma tarea: si ya se confirmó, se respeta.

## Checklist por solicitud (lo usa el planner y lo verifica `guardian-seguridad`)
| # | Pregunta | Artículo | Si es sí |
|---|---|---|---|
| 1 | ¿Aparece un dato personal nuevo (campo, consulta, archivo, registro)? | 3 b-c (finalidad, proporcionalidad) | Anotarlo en el RAT con finalidad, base de licitud, quién accede y plazo de conservación. Sin finalidad, no se agrega. |
| 2 | ¿Se recolecta directo de la persona? | 14 ter (información) | Aviso breve en el formulario con enlace a la política de privacidad. |
| 3 | ¿Necesita consentimiento? | 12, 13 | Consentimiento específico, revocable y registrado (quién, cuándo, a qué versión del aviso). Si la base es otra (contrato, obligación legal, interés legítimo), dejarla escrita en el RAT. |
| 4 | ¿Es dato sensible (salud, biométrico, menores de 14, etc.)? | 16 y siguientes | Aviso: requiere consentimiento expreso u otra habilitación y evaluación de impacto. Confirmar o elegir alternativa. |
| 5 | ¿Decisiones automatizadas o perfiles sobre personas (incluida IA)? | 8 bis, 15 ter a | Revisión humana disponible y evaluación de impacto. |
| 6 | ¿Tratamiento masivo o a gran escala? | 15 ter b | Aviso: corresponde evaluación de impacto antes de producción (plantilla en referencias). |
| 7 | ¿Un proveedor nuevo trata los datos (hosting, API, IA)? | 15 bis, 27-28 | Aviso: necesita contrato de encargado firmado y revisar transferencia internacional. Si está firmado, se continúa y se anota en `docs/privacidad/ENCARGADOS.md`; si no, alternativas. |
| 8 | ¿Se muestra o exporta información de personas? | 14 bis (secreto), 14 quinquies (seguridad) | Solo a roles con permiso; exportaciones registradas. |
| 9 | ¿El diseño minimiza por defecto? | 14 quáter (desde el diseño y por defecto) | Campos personales opcionales salvo que la finalidad los exija; nada visible por defecto a quien no lo necesita. |
| 10 | ¿Cuánto tiempo se guarda? | 3 c, 7 (supresión) | Plazo en el RAT y borrado automático al vencer. |

## Funciones que todo proyecto debe tener (una vez, como módulo `privacidad`)
Detalle en `referencias/02-funciones.md`:
1. **Política de privacidad** pública y enlazada en el login y en los formularios (14 ter).
2. **Solicitudes de derechos** (acceso, rectificación, supresión, oposición, portabilidad y bloqueo): registro con plazo de **30 días corridos** (prórroga única de 30), aviso de vencimiento y respuesta que informe el plazo de **30 días hábiles** para reclamar ante la Agencia; **bloqueo temporal en 2 días hábiles** (arts. 4 a 11, 8 ter).
3. **Registro de incidentes** y procedimiento de aviso a la Agencia "sin dilaciones indebidas", y a los titulares si hay datos sensibles, de menores de 14 o financieros (14 sexies).
4. **Registro de consentimientos**, si se usan.
5. **RAT** (registro de actividades de tratamiento) al día: lo alimenta el diagramador desde las fichas funcionales.

## Lo que no es código (lo hace la organización)
Designar responsable o delegado de protección de datos y, si se quiere, un modelo de prevención de infracciones certificado (arts. 49 a 51); firmar contratos con los encargados; aprobar la política; capacitar al equipo. El sistema lo recuerda en `/privacidad`, no lo reemplaza.

Esta skill no es asesoría legal: ante dudas de interpretación, consultar con un abogado.
