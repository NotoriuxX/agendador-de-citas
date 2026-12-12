---
id: T-XXX
titulo: 
fase:                    # prototipo | produccion  (la del dominio en registry.yaml)
tipo:                    # FRONT | BACK | CONEXION | CONTRATO | INFRA | PROMOCION
estado: pendiente        # pendiente | planificada | aprobada | en-back | en-front | en-pruebas | en-revision | cerrada | bloqueada
riesgo:                  # 🟢 | 🟡 | 🔴  (ver docs/CALIDAD.md)
dominios: []
conexiones: []           # IDs: AUTH-03, ...
creada: AAAA-MM-DD
cerrada:
---

# T-XXX · <título>

## Pedido (humano)
Qué se quiere lograr, en lenguaje simple.

## 1 · Plan (planner)
- **Tipo:**
- **Dominios:**
- **Archivos permitidos:**
  - contracts:
  - backend (editar / crear):
  - frontend (editar / crear):
- **Base de datos:** sin cambios / qué cambia
- **Consumidores que podrían romperse:**
- **Riesgo y motivo:**
- **Pasos:**
  1.
- **Criterio de aceptación** (qué debe poder hacer el usuario):
  - [ ]

## 1b · Impacto (planner) · se llena siempre
| Área | ¿Toca? | Por qué | Agente |
|---|---|---|---|
| Datos (tablas, índices, migraciones) | sí / no | | arquitecto-datos |
| Seguridad (login, permisos, claves, APIs, datos de personas) | sí / no | | guardian-seguridad |
| UX (pantallas, formularios, flujos) | sí / no | | revisor-ux |
| Contrato | sí / no | | arquitecto-api |
| Pruebas del catálogo | sí / no | cuáles se actualizan / faltan | tester |
| Requerimientos | sí / no | RF-xx | — |
| Ficha funcional | sí / no | | diagramador |
| Monitoreo (bitácora, errores, no perder trabajo, seguridad) | sí / no | qué acciones | skill monitoreo |
| Privacidad (Ley 21.719: datos personales, avisos, derechos, proveedores) | sí / no | fila del RAT / ¿evaluación de impacto? | skill privacidad |
- **Agentes y orden:**
- **Contexto:** ¿algún agente pasaría del ~25%? → cómo se divide
- **Rama:** T-XXX-<slug> · **Commit:** uno al terminar

## Datos (arquitecto-datos) · si el impacto lo marca
- Tablas / columnas / relaciones:
- Índices:
- Permisos por fila:
- Migración (nueva, reversible, ¿borra datos?):

## Seguridad (guardian-seguridad) · si el impacto lo marca
- Requisitos (antes):
- Veredicto (después): aprobado / bloquea

## 2 · Contrato (arquitecto-api) · solo CONEXION / CONTRATO
| ID | Método | Path | Request | Response | Errores |
|---|---|---|---|---|---|

## ✋ Aprobación humana
- [ ] Plan y contrato aprobados por: ______ fecha: ______

## 🧪 Prototipo (prototipador) · solo si fase = prototipo; reemplaza las secciones 2 a 5
- Contrato (IDs agregados):
- Backend (archivos, repository en memoria o mock):
- Frontend (archivos, rutas):
- Deuda de prototipo anotada:

## 3 · Backend (implementador-back)
- Archivos:
- Conexiones implementadas → 🔧:
- Pendientes detectados:

## 4 · Frontend (implementador-front)
- Archivos:
- Conexiones consumidas → 🔌:
- Mocks eliminados:
- Pendientes detectados:

## 5 · Pruebas (tester)
- Backend:
- Frontend:
- Integración (por ID):
- Resultado: ✅ / ❌ / ⏳ falta ejecutar

## 6 · Revisión (revisor)
- Veredicto: aprobado / cambios pedidos
- Observaciones:

## 7 · Cierre (cartografo)
- [ ] registry.yaml
- [ ] CONEXIONES.md (estados actualizados)
- [ ] MODULE.md (front y back)
- [ ] CHANGELOG.md
- [ ] TABLERO.md (módulos liberados)
- [ ] Catálogo de pruebas actualizado (docs/pruebas/)
- [ ] Ficha funcional (docs/funcional/), si el impacto lo marcó
- [ ] Commit de la solicitud: `<hash>`
