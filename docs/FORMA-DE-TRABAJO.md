# Forma de trabajo

> **Primero mira la fase del dominio** (`registry.yaml → fase`).
> 🧪 **Prototipo** → `/proto` (solo el prototipador) y, al final del día, `/cierre` (ver `docs/FASES.md` y `docs/AHORRO-TOKENS.md`).
> 🚀 **Producción** → los flujos de este documento.

## 1. Tipos de tarea
| Tipo | Qué toca | Ejemplo |
|---|---|---|
| **FRONT** | Solo `frontend/`, sin endpoints nuevos | Cambiar el diseño del login |
| **BACK** | Solo `backend/`, sin cambiar contratos | Optimizar una consulta |
| **CONEXIÓN** | Contrato + backend + frontend | "Recuperar contraseña" de punta a punta |
| **CONTRATO** | Solo `packages/contracts/` (con su migración) | Agregar `telefono` a `Usuario` |
| **INFRA** | Config, dependencias, base de datos, despliegue | Agregar una tabla, instalar una librería |
| **PROMOCION** | Un dominio completo de 🧪 a 🚀 | `/promover reserva` |

El planner decide el tipo. **La mayoría de las funcionalidades nuevas son CONEXIÓN.**

## 2. Flujo según tipo

### CONEXIÓN (el más completo)
```
1. planner            → modo plan: qué se entendió, archivos por área, análisis de impacto, agentes, riesgo y rama
   (+ arquitecto-datos / guardian-seguridad si el impacto los marca)
2. arquitecto-api     → diseña el contrato (endpoints con ID, request, response, errores)
   ✋ APROBACIÓN HUMANA (plan + contrato)
3. implementador-back → implementa el endpoint según el contrato
4. tester             → tests del backend (el endpoint cumple el contrato)
   → conexión pasa a 🔧 back-listo
5. implementador-front→ service + hook + pantalla que consumen el contrato
6. tester             → tests del frontend + test de integración del ID
   → conexión pasa a 🔌 conectada
7. revisor            → revisa todo junto: contrato, back y front
8. cartografo         → registry, CONEXIONES.md, MODULE.md, CHANGELOG, TABLERO
   → conexión pasa a ✅ verificada
9. diagramador        → ficha funcional (si el impacto la marcó)
10. commit de la solicitud (uno solo, sin push)
```

### FRONT o BACK
`planner → ✋ → implementador-(front|back) → tester → revisor → cartografo`

### CONTRATO
`planner → arquitecto-api → ✋ → (sigue la skill cambiar-contrato) → revisor → cartografo`

## 3. Estados

**De una tarea:**
`pendiente → planificada → aprobada → en-back → en-front → en-pruebas → en-revision → cerrada` (o `bloqueada`)
(una tarea FRONT se salta `en-back`, y una BACK se salta `en-front`)

**De una conexión (endpoint):**
| Estado | Significa |
|---|---|
| 📝 definida | Está en el contrato, no implementada |
| 🔧 back-listo | El backend la implementa y sus tests pasan |
| 🔌 conectada | El frontend la consume |
| ✅ verificada | Hay test de integración y el revisor aprobó |
| ⚠️ deprecada | Se va a eliminar; no usarla en código nuevo |

## 4. Trabajar en paralelo (opcional)
Cuando la conexión está 📝 definida, el frontend puede avanzar usando un **mock** generado desde el contrato (`frontend/src/shared/mocks/<dominio>.ts`), mientras el backend la implementa. El mock se elimina cuando la conexión llega a 🔌.

## 4b. Especialistas que entran según el impacto
El plan siempre responde: ¿toca datos?, ¿seguridad?, ¿UX?, ¿contrato?, ¿pruebas existentes?, ¿requerimientos?, ¿ficha funcional? Cada "sí" suma su agente (`arquitecto-datos`, `guardian-seguridad`, `revisor-ux`, `arquitecto-api`, `tester`, `diagramador`). Así una tarea simple no gasta en revisiones que no necesita, y una delicada no se las salta.

## 5. Puntos de aprobación humana
- Siempre: después del plan (y del contrato, si lo hay).
- 🔴 Riesgo alto: también antes de cada paso crítico (migración de base de datos, cambio de contrato, dependencia nueva).
- Nunca automático: borrar módulos, tocar `.env`, push o merge a `main`.

## 6. Ritmo sugerido
- Al empezar el día: `/tablero`.
- Una tarea a la vez por dominio. Tareas chicas: idealmente, una conexión por tarea.
- Al cerrar la semana: `/conexiones`, para ver qué quedó a medias (📝 o 🔧 sin conectar).
