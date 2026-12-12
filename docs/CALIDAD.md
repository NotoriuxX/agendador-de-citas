# Calidad: definición de "listo" y matriz de riesgo

## 🧪 "Listo" en PROTOTIPO (checklist corto)
- [ ] Estructura respetada: dominio en los 3 lugares, capas, `index.ts`
- [ ] Todo endpoint está en el contrato con su ID, y no hay URLs escritas a mano
- [ ] Se puede usar en el navegador (el flujo principal funciona con datos reales o realistas)
- [ ] APIs externas solo vía `backend/src/integraciones/`, sin claves en el código
- [ ] Variantes de UI anotadas en el `MODULE.md` ("Variantes en prueba")
- [ ] Pantallas con los 4 estados (cargando, vacío, error, datos) y formatos chilenos
- [ ] Integraciones nuevas con ficha `INTEGRACION.md` y registradas con su campo `entrega`
- [ ] "Deuda de prototipo" anotada en ambos `MODULE.md`
- [ ] registry y CONEXIONES actualizados (en lote, con la skill `cierre`)
- [ ] Mini-plan con impacto aprobado antes de empezar, y un commit al terminar

En prototipo **no** se exigen tests, seguridad, BD real ni UI pulida. Lo que sigue aplica a 🚀 producción.

## 🚀 Definición de "listo" en PRODUCCIÓN (checklist de toda tarea)
- [ ] Solo se tocaron los archivos permitidos en la tarea
- [ ] Se respetan las capas (`ESTRUCTURA-FRONTEND.md` / `ESTRUCTURA-BACKEND.md`)
- [ ] Sin `any` nuevos, sin `console.log` y sin URLs escritas a mano
- [ ] Todo endpoint nuevo está en el contrato, con su ID
- [ ] Lo nuevo de la API pública de cada módulo está en su `index.ts`
- [ ] Tests: backend (el endpoint cumple el contrato), frontend (comportamiento) e integración (por ID de conexión)
- [ ] `npm run build` compila en las áreas tocadas (o queda anotado que falta)
- [ ] El revisor aprobó
- [ ] El cartógrafo actualizó registry, CONEXIONES, MODULE.md, CHANGELOG y TABLERO
- [ ] El plan tuvo análisis de impacto, y los especialistas que marcó (datos, seguridad, UX) aprobaron
- [ ] Las pruebas quedaron en el catálogo (reutilizadas, actualizadas o nuevas) con su corrida en el historial
- [ ] La ficha funcional está al día, si la tarea cambió qué se puede hacer, quién puede o qué datos se piden
- [ ] Las acciones que guardan, cambian permisos, exportan o consultan datos personales quedan registradas (skill `monitoreo`) y los formularios no pierden lo escrito
- [ ] Datos personales: con fila en el RAT, aviso donde se recolectan y sin envío a la IA (skill `privacidad`)
- [ ] Un commit con toda la solicitud (sin push salvo aprobación)

## Matriz de riesgo
| Nivel | Frontend | Backend | Contratos | Aprobación |
|---|---|---|---|---|
| 🟢 Bajo | Cambio interno de un módulo | Cambio interno (service/repository) sin cambiar la respuesta | — | Solo el plan |
| 🟡 Medio | Nuevo export en `index.ts`, nueva ruta, nuevo componente en `shared/ui` | Endpoint nuevo ya definido en el contrato | Endpoint nuevo o campo opcional nuevo | Plan + revisión de la entrega |
| 🔴 Alto | Cambiar o quitar un export · `providers.tsx` | `schema.prisma` / migraciones · middlewares de auth · dependencias | Cambio que rompe (renombrar, quitar, volver obligatorio) | Plan + antes de cada paso crítico + entrega |
| ⛔ Solo humano | Borrar módulos | Borrar tablas o datos · tocar `.env` · desplegar | Cambiar 2+ contratos en una tarea | — |

## Tamaño máximo de una tarea
- 1 dominio (2 como máximo, si el segundo solo consume algo nuevo).
- CONEXIÓN: idealmente 1 endpoint (máximo 3 del mismo dominio).
- Más de 8 pasos o más de 12 archivos → el planner la divide.
