# Salud, alertas y reportes

## Salud del sistema
- Endpoint `GET /api/salud` (sin datos): responde el estado de la app, la base de datos y cada API externa, con su tiempo de respuesta.
- Un monitor externo gratuito lo consulta cada 5 minutos y avisa por correo si falla dos veces seguidas (es parte del plan B).

## Rendimiento
- Pantallas lentas (evento `lento`) y consultas lentas de la base de datos (estadísticas de consultas de Supabase), revisadas una vez por semana.

## Despliegues
- Cada publicación registra un evento `despliegue` con el commit. El panel muestra los errores antes y después de cada uno: si suben, se vuelve a la versión anterior.

## Consumo frente a los límites del plan
- Tarea diaria que compara el uso (disco y transferencia de la base de datos, uso de Vercel, almacenamiento en R2) con los límites del plan y avisa al 80%.

## Revisión nocturna de datos
- Busca registros huérfanos, estados imposibles y duplicados, y verifica que el último respaldo exista y se pueda restaurar en la base de pruebas una vez al mes. Lo que encuentra queda como evento `datos` con su conteo.

## Accesos inusuales
- Ingresos fuera del horario definido, desde un país distinto, varias sesiones a la vez o muchas cuentas probadas desde la misma conexión: evento `acceso_inusual` y alerta.

## Alertas (umbrales por defecto; se ajustan en `docs/monitoreo/CONFIG.md`)
| Qué | Umbral | Severidad |
|---|---|---|
| Errores al guardar | 10 en 1 hora | error |
| Cuentas bloqueadas | 5 en 1 día | crítico |
| Login fallido desde una misma conexión | 20 en 15 minutos | crítico |
| API externa caída o lenta | 3 fallos seguidos | aviso |
| Salud del sistema | 2 fallos seguidos | crítico |
| Consumo del plan | 80% | aviso |
| Exportación grande | más de 1.000 registros | aviso |

## Panel y resumen semanal
- Un panel interno (solo admin) con: errores por código y dominio, acciones con más reintentos, formularios con más abandonos y borradores recuperados, bloqueos e intentos de ingreso, salud, rendimiento, consumo y despliegues.
- Un resumen por correo cada lunes con lo mismo en una página.
- Los problemas repetidos pasan a `docs/LECCIONES.md` y, si corresponde, a una tarea.
