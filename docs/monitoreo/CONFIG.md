# Monitoreo · configuración de este proyecto

Manda sobre los valores por defecto de la skill `monitoreo`.

## Retención
| Registro | Tiempo |
|---|---|
| Bitácora de auditoría | 1 año |
| Consultas a datos personales | 1 año |
| Seguridad (logins, bloqueos, accesos inusuales) | 1 año |
| Errores | 90 días |
| Eventos de uso (reintentos, abandonos, embudo, rendimiento) | 30 días |
| Borradores | 7 días |

## Alertas
| Qué | Umbral | A quién |
|---|---|---|
| Errores al guardar | 10 en 1 hora | correo del equipo |
| Cuentas bloqueadas | 5 en 1 día | correo del equipo |
| Login fallido desde una misma conexión | 20 en 15 minutos | correo del equipo |
| API externa caída o lenta | 3 fallos seguidos | correo del equipo |
| Salud del sistema | 2 fallos seguidos | correo del equipo |
| Consumo del plan | 80% | correo del equipo |
| Exportación grande | más de 1.000 registros | correo del equipo |

## Horario normal de uso (para accesos inusuales)
Lunes a viernes de 08:00 a 20:00, hora de Chile.

## Códigos de dominio para errores
| Dominio | Código |
|---|---|
| ejemplo | EJE |

## Campos sensibles que se enmascaran en la bitácora
- (lista por dominio)
