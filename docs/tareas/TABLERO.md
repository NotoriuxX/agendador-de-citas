# Tablero de tareas

Lo actualizan `/tarea` (al crear), cada agente (columna Estado) y el cartógrafo (al cerrar).

## Módulos tomados
| Dominio | Frontend | Backend | Contrato | Tarea |
|---|---|---|---|---|

## En curso
| ID | Tipo | Título | Dominios | Conexiones | Riesgo | Estado | Próximo paso |
|---|---|---|---|---|---|---|---|

## Bloqueadas
| ID | Título | Motivo |
|---|---|---|

## Ideas / pendientes detectados (sin tarea aún)
- Pasar a contrato las 56 conexiones de `CONEXIONES.md`, dominio por dominio (riesgo bajo)
- Pruebas de aislamiento entre profesionales en Descuentos, Campos, Servicios, `Auth::cambiarClave`, `Disponibilidad::desbloquear` (riesgo bajo)
- Igualar esquemas SQLite/MySQL (CHECK, índices) y crear `database/migraciones/` (riesgo medio, pide confirmación)
- Sacar validación/precios de `index.php` a `src/` y que las vistas no consulten la BD (ver INVENTARIO)
- `/calendario.ics` responde para profesionales desactivados; límite de intentos en `POST /{slug}/reservar`

## Cerradas (últimas 10)
| ID | Título | Cerrada |
|---|---|---|
| T-000 | Estructura inicial de agentes | 2026-12-09 |
