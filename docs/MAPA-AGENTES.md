# Mapa de agentes, skills y forma de trabajo (boceto general)

## 1. El equipo de un vistazo
| # | Agente | Rol en una frase | Fase | Modelo | Skills que usa |
|---|---|---|---|---|---|
| 0 | **explorador** | Bocetos desechables para decidir qué construir | 💡 | haiku | — |
| 1 | **prototipador** | Arma un prototipo realista (APIs y datos reales, variantes) con mínimo gasto | 🧪 | sonnet | crear-dominio, conectar-endpoint, integrar-api-externa, variantes-ui |
| 2 | **planner** | Decide qué se hace, dónde y con qué riesgo | 🚀 | sonnet | — |
| 3 | **arquitecto-api** | Diseña los contratos (endpoints con ID) | 🚀 | sonnet | conectar-endpoint, cambiar-contrato |
| 4 | **implementador-back** | Endpoints con capas, BD real e integraciones robustas | 🚀 | sonnet | conectar-endpoint, integrar-api-externa |
| 5 | **implementador-front** | Pantallas y lógica que consumen el contrato | 🚀 | sonnet | conectar-endpoint |
| 6 | **tester** | Tests de back, front e integración por ID | 🚀 | sonnet | — |
| 7 | **revisor** | Revisa con ojos frescos | 🧪 ligero (en lote) · 🚀 completo | sonnet | — |
| 8 | **cartografo** | Mantiene el mapa al día | 🧪 en lote · 🚀 por tarea | haiku | entregar-cambio |
| 9 | **promotor** | Lleva un dominio de prototipo a producción | 🧪→🚀 | sonnet | cambiar-contrato |
| 9b | **revisor-ux** | Evalúa la experiencia: patrones, heurísticas y variantes | 🧪 🚀 | sonnet | ux-patrones |
| 9c | **bibliotecario** | Guarda piezas para otros proyectos y las reutiliza adaptándolas | todas | sonnet | — |
| 10 | **inventario** | Levanta el mapa real de un proyecto existente | una vez | sonnet | crear-dominio |
| 11 | **guardian-seguridad** | Revisa login, permisos, claves, APIs y datos personales (Ley 21.719) | 🧪 breve · 🚀 completo, si el plan lo marca | sonnet | — |
| 12 | **arquitecto-datos** | Diseña tablas, índices, permisos por fila y migraciones | 🧪 breve · 🚀 completo, si el plan lo marca | sonnet | — |
| 13 | **diagramador** | Ficha funcional: qué se hace, quién puede, qué datos, de dónde salen y dónde se guardan | al cerrar, si el plan lo marca | haiku | — |

## 2. Las skills (recetas que ahorran tokens: se copian en vez de razonar)
| Skill | Para qué |
|---|---|
| **crear-dominio** | Crear un dominio igual en contracts, back y front, y registrarlo |
| **conectar-endpoint** | Conectar un endpoint de punta a punta con su ID |
| **integrar-api-externa** | Conectar el backend a una API de terceros vía adaptador (cliente, tipos, mapeo, fixtures) |
| **variantes-ui** | 2-3 formas de mostrar o captar la misma información (`?v=a|b|c`) sobre un solo hook |
| **cambiar-contrato** | Cambiar un contrato en producción sin romper nada |
| **entregar-cambio** | Formato del resumen final (corto en prototipo) |
| **ux-patrones** | Catálogo de patrones UX (estados, formularios, visualización, navegación, acciones, accesibilidad) + decisiones UX del proyecto |
| **caveman** | Respuestas ultra-cortas en resúmenes y reportes entre agentes |
| **privacidad** | Ley 21.719: checklist por solicitud, RAT, política, derechos con plazos, incidentes, encargados y evaluación de impacto |
| **monitoreo** | Bitácora con antes y después, errores con código de rastreo, no perder trabajo, seguridad, salud, alertas y consumo |
| **cierre** (`/cierre`) | Cierra la sesión: CONTINUAR.md, revisión y documentación en lote, commit; la sesión nueva lo carga sola |

## 3. Los comandos (lo que tú escribes)
| Comando | Fase | Qué hace |
|---|---|---|
| `/idea <idea>` | 💡 | Boceto desechable (o hazlo en v0 de Vercel) |
| `/graduar <idea>` | 💡→🧪 | Checklist de 4 preguntas; si pasa, crea el dominio |
| `/proto <pedido>` | 🧪 | Prototipo realista con un solo agente |
| `/cierre` | todas | Cierra la sesión sin perder el hilo: CONTINUAR.md, documentación en lote y commit |
| `/promover <dominio>` | 🧪→🚀 | Pasa un dominio a producción |
| `/tarea <pedido>` | 🚀 | Flujo completo con aprobaciones |
| `/tablero` | ambas | Qué está en curso y qué hay pendiente |
| `/conexiones` | ambas | Estado de los endpoints front ⇄ back |
| `/integraciones` | ambas | Catálogo de APIs externas y sus problemas |
| `/ux <dominio>` | 🧪 🚀 | Evalúa la experiencia y recomienda la variante ganadora |
| `/biblioteca [palabra]` | todas | Busca piezas reutilizables y detecta versiones nuevas |
| `/reutilizar <pieza>` | 🧪 | Instala una pieza de la biblioteca, adaptada a este proyecto |
| `/cosechar <tipo> <nombre>` | 🧪 🚀 | Guarda algo de este proyecto en la biblioteca, generalizado |
| `/actualizar-pieza <pieza>` | ambas | Trae la nueva versión conservando los cambios locales |
| `/salud` | todas | Verifica que el proyecto funcione tras reutilizar o actualizar algo |
| `/actualizar-kit <ruta>` | todas | Trae una versión nueva del kit sin tocar lo propio del proyecto |
| `/aprender` | todas | Procesa los errores y mejoras del proyecto: los locales quedan aquí y los generales van a la biblioteca |
| `/mejorar-kit` | — | Convierte las propuestas aprobadas en una versión nueva del kit maestro |
| `/inventario` | una vez | Mapa real de un proyecto existente |
| `/probar <dominio>` | ambas | Pruebas con memoria: reutiliza, actualiza lo afectado y anota |
| `/cobertura [dominio]` | ambas | Qué está probado y qué falta |
| `/diagramar <dominio>` | ambas | Crea o actualiza la ficha funcional |
| `/exponer <dominio>` | ambas | Página para presentar la ficha funcional |
| `/privacidad [dominio]` | ambas | Revisión de cumplimiento de la Ley 21.719 |
| `/monitoreo [dominio]` | ambas | Qué acciones no están registradas ni vigiladas |
| `/retomar` | todas | Retoma desde CONTINUAR.md (normalmente es automático) |

## 4. Cómo trabajas con ellos

### 💡 Idea: explorar sin compromiso
```
Tú: /idea "panel para ver avance de postulaciones"   (o lo bocetas en v0 de Vercel)
 → explorador   boceto.html + IDEA.md (problema, enfoques, datos necesarios)
Tú: iteras, comparas enfoques distintos y descartas sin costo
Tú: /graduar panel-postulaciones → checklist de 4 preguntas → crea el dominio en 🧪
```

### 🧪 Prototipo: realista y barato
```
Tú: /proto "dashboard de matrículas: traer datos de la API X y mostrarlos como tabla y como gráfico"
 → prototipador   mini-plan de 5 líneas (pide ok solo si hay integración nueva)
                  contrato DASH-01 → backend → integraciones/apiX → hook → 2 variantes (?v=a tabla, ?v=b gráfico)
Tú: lo pruebas con datos reales, comparas variantes y pides ajustes con otro /proto
Tú: /ux postulaciones → revisor-ux evalúa y recomienda variante → apruebas → queda en DECISIONES-UX.md
... (varias iteraciones)
Tú: /cierre → revisor ligero + cartógrafo, una sola vez, CONTINUAR.md y commit → /clear → la sesión nueva sigue sola
```

### 🧪 → 🚀 Cuando el prototipo convence
```
Tú: /promover dashboard
 → promotor   audita la deuda (variantes, SQLite, errores) y arma el plan
 ✋ Tú apruebas → flujo de producción
```

### 🚀 Producción: completo y seguro
```
planner (modo plan + impacto) → [arquitecto-datos · guardian-seguridad · arquitecto-api, según el impacto] → ✋ → implementador-back → tester → implementador-front → tester → revisor (+ guardián / revisor-ux) → cartógrafo → diagramador → commit
```

## 5. Qué cambia entre fases
| | 🧪 Prototipo | 🚀 Producción |
|---|---|---|
| Agentes por iteración | 1 (+2 al final del día) | 7 |
| Datos | Reales: APIs externas, SQLite o memoria | PostgreSQL + APIs con reintentos y límites |
| Variantes de UI | Sí, para comparar | Solo la ganadora |
| Seguridad y tests | Mínimos | Completos |
| Documentación | En lote (`/cierre`) | Por tarea |
| Estructura modular, contratos con ID y capas | ✅ | ✅ |

## 6. Ejemplo de primer día
1. Copias el kit al proyecto y abres Claude Code en VS Code (u Orca).
2. Pones las claves de la API externa en `backend/.env` (eso lo haces tú; los agentes no leen `.env`).
3. `/proto crear el dominio reservas que traiga los datos de <API> y los muestre en tabla y en tarjetas`
4. Abres `/reservas?v=a` y `/reservas?v=b`, comparas y pides cambios.
5. `/cierre` antes de irte.

## 7. Entre proyectos: la biblioteca
```
Proyecto A ──/cosechar──→  biblioteca-agentes/  ──/reutilizar──→ Proyecto B
   (construido y probado)     (generalizado, con          (adaptado: nombres, textos,
                               parámetros {{...}})          UX propia → docs/PIEZAS.md)
```
- Cada proyecto anota lo que cambia en `docs/PERSONALIZACION.md` (stack, reglas, trato, marca). **Gana sobre el kit y sobre la biblioteca.**
- `docs/PIEZAS.md` registra qué se reutilizó, en qué versión y qué se modificó localmente, para poder actualizar sin perder esos cambios.
- El cartógrafo propone "candidatas a cosechar"; cosechar lo decides tú.

## 8. Aislamiento: un proyecto nunca rompe a otro
- Todo se **copia** a cada proyecto (kit y piezas), con versiones fijadas: `KIT_VERSION` y `docs/PIEZAS.md`.
- La biblioteca **no modifica versiones publicadas**; las mejoras son versiones nuevas que cada proyecto adopta cuando quiere.
- Cada proyecto tiene su propio `.env`, base de datos, puertos y `node_modules`.
- Después de cualquier cambio que venga de afuera: `/salud`. Detalle en `docs/AISLAMIENTO.md`.

## 9. Cómo aprende el sistema (sin romper nada)
```
Proyecto A ─┐  errores y mejoras        /aprender           /mejorar-kit             /actualizar-kit
Proyecto B ─┼→ docs/LECCIONES.md  ──→  lecciones/propuestas ──→ kit-maestro v1.1.0  ──→ cada proyecto, cuando quiere
Proyecto C ─┘  (lo anotan los agentes)  (locales: se quedan)   (✋ tú apruebas)         (+ /salud)
```
- **Durante el trabajo** nadie modifica la skill ni el kit maestro. Los errores solo se anotan.
- **Lo local** (algo propio de un proyecto) va a su `PERSONALIZACION.md`.
- **Lo general** se convierte en una propuesta en la biblioteca; cuando varios proyectos reportan lo mismo, es una señal fuerte.
- **El kit maestro** cambia solo con `/mejorar-kit`, con tu aprobación y una versión nueva.
- **Cada proyecto** adopta la mejora cuando le conviene, con `/actualizar-kit`.
