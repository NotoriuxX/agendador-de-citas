---
description: Crea una tarea nueva y la lleva por el flujo completo de agentes según su tipo, con parada para aprobación humana.
argument-hint: <descripción de lo que quieres hacer>
---

Eres el orquestador del flujo de agentes. Pedido del usuario: **$ARGUMENTS**

Sigue `docs/FORMA-DE-TRABAJO.md`. Pasos EN ORDEN. Tú no lees código: solo el TABLERO, la tarea y los resúmenes de los agentes, para mantener la sesión bajo el 50% de contexto.

1. **Crear la tarea:** el siguiente número libre en `docs/tareas/`; copia `_PLANTILLA.md` como `T-XXX.md`, llena el "Pedido" y agrégala al TABLERO como `pendiente`.

1b. **Fase:** revisa `fase:` de los dominios en `registry.yaml` (un dominio nuevo empieza en `prototipo`) y anótala en la tarea.
   - 🧪 **Si es prototipo**, sigue las instrucciones de `.claude/commands/proto.md` (un solo agente, mínimo de tokens). Termina aquí.
   - 🚀 **Si es producción**, sigue los pasos 2 a 8.

2. **Planificar en modo plan:** agente `planner` (incluye el análisis de impacto y la lista de agentes que participan).
   - Si responde BLOQUEADA → marca la tarea como `bloqueada` y detente.
   - Si propone dividirla → crea las subtareas y detente.

3. **Especialistas según el impacto** (solo los que el plan marcó):
   - datos → `arquitecto-datos` · seguridad → `guardian-seguridad` (requisitos) · contrato (CONEXION o CONTRATO) → `arquitecto-api`.

4. **✋ DETENTE.** Muestra el plan: qué se entendió, tipo, dominios, archivos por área, análisis de impacto, agentes que participan, cambios en la base de datos, contrato (tabla de endpoints), riesgo, criterio de aceptación y rama. Pregunta "¿Apruebas?". **No sigas sin un sí explícito.**
   - Cuando apruebe: marca la casilla, `estado: aprobada`, bloquea los módulos en el TABLERO y crea la rama `T-XXX-<slug>` (`git switch -c`).

5. **Ejecutar según el tipo:**
   - **CONEXION:** `implementador-back` → `tester` (back) → `implementador-front` → `tester` (front + integración)
   - **BACK:** `implementador-back` → `tester`
   - **FRONT:** `implementador-front` → `tester`
   - **CONTRATO:** sigue la skill `cambiar-contrato`
   - **INFRA:** el implementador del área → `tester`
   - Con riesgo 🔴: detente antes de cada paso crítico (migración, dependencia, cambio de contrato) y pide confirmación.
   - Si el tester falla: vuelve al implementador correspondiente (máximo 2 veces; después marca la tarea como `bloqueada` y avisa).

6. **Revisar:** agente `revisor`, y `guardian-seguridad` (veredicto) si el plan marcó seguridad; `revisor-ux` si marcó UX. Si piden cambios, vuelve al implementador indicado (máximo 2 veces). Un "bloquea" del guardián detiene el cierre.

7. **Cerrar:** agente `cartografo`; después `diagramador` si el plan marcó diagramas.

7b. **Guardar:** un solo commit de la solicitud (formato en `docs/GIT.md`). Sin push: si conviene subir (para verlo en pruebas), pregunta.

8. **Resumen final** con el formato de la skill `entregar-cambio`, incluido el commit.

**Contexto:** si la sesión pasa del 45%, termina el paso en curso y sugiere la skill `cierre`; sobre el 50%, aplícala antes de seguir. Si un agente no alcanza a terminar su parte, que devuelva un resumen parcial y lanza otro con lo que falta.
