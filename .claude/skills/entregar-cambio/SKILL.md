---
name: entregar-cambio
description: Formato del resumen final que se le muestra al usuario al cerrar una tarea.
---

# Resumen de entrega

```
## ✅ T-XXX · <título>  (tipo: CONEXION)
**Qué cambió:** 1-2 frases, en lenguaje de usuario
**Riesgo:** 🟢 / 🟡 / 🔴 · motivo

**Conexiones:**
| ID | Endpoint | Estado antes → después |
| AUTH-03 | POST /api/auth/recuperar | — → ✅ verificada |

**Contrato:** api/auth.ts 1.0.0 → 1.1.0
**Base de datos:** + tabla tokens_recuperacion
**Backend:** archivos modificados / creados
**Frontend:** archivos modificados / creados · nueva ruta /recuperar
**API pública:** front auth + RecuperarPage · back sin cambios
**Pruebas:** back 3 · front 4 · integración 1 · ✅ pasan / ⏳ falta ejecutar
**Pendientes detectados:** …
**Detalle:** docs/tareas/T-XXX.md
```
