# Integración: <nombre>

> Fase: 🧪 prototipo | 🚀 producción · Usada por: <dominios> · Ficha actualizada: AAAA-MM-DD

## Qué es
Una o dos frases: qué sistema es, quién lo provee y para qué lo usamos.

## Qué entrega (palabras clave buscables)
`postulaciones`, `programas`, `estado-postulacion`
<!-- Estas mismas palabras van en registry.yaml → integraciones.entrega -->

## Acciones
leer | escribir | enviar

## Conexión
- URL base: variable `<NOMBRE>_URL`
- Autenticación: header / token / OAuth · variable `<NOMBRE>_API_KEY`
- Modo de pruebas/sandbox: sí/no · cómo se activa
- Límites: N llamadas por minuto · tamaño máximo de respuesta

## Endpoints que usamos
| Función nuestra (`cliente.ts`) | Endpoint externo | Devuelve → modelo del contrato |
|---|---|---|
| `listarPostulaciones(filtros)` | GET /v2/applications | `Postulacion[]` |

## Particularidades (lo que sorprende)
- Ej: las fechas vienen en UTC · el estado "PND" significa pendiente · pagina de a 50

## Fixtures
- `fixtures/<archivo>.json`: respuesta real anonimizada de <endpoint>

## Deuda (si está en prototipo)
- [ ] sin reintentos ni timeout
- [ ] sin control de límites
