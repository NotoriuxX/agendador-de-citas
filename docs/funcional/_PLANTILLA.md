# <Dominio> · ficha funcional

## Mapa de funcionalidades
```mermaid
mindmap
  root((<dominio>))
    Crear
    Editar
    Enviar
    Aprobar
```

## Permisos
| Acción | Rol A | Rol B | Administrador |
|---|---|---|---|
| Crear | ✅ Sí | ✅ Sí | ✅ Sí |

## Estados
```mermaid
stateDiagram-v2
  [*] --> Borrador
  Borrador --> Enviada: Enviar (Rol A)
```

## Acción: <Enviar> · <Rol A>
```mermaid
flowchart LR
  F[Formulario] --> V[Validar] --> G[Guardar]
  G --> T[(Tabla)]
  A[Adjuntos] --> V
  G --> R[(Archivos R2)]
  API[API externa: dato personal] -.solo lectura.-> P[Pantalla]
```
| Dato | Tipo | Obligatorio | Validación | De dónde sale | Adónde va / dónde se guarda | Requerimiento |
|---|---|---|---|---|---|---|
| … | Texto | Sí | … | Formulario | Tabla `<tabla>` | RF-01 |

## Qué falta y qué está de más
- Falta: …
- ¿De más?: …

## Historial
- AAAA-MM-DD · T-XXX · qué cambió en la ficha
