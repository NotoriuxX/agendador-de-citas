# Matriz Ley 21.719 → sistema de agentes

| Exige | Art. | Cómo lo cubre el sistema | Quién |
|---|---|---|---|
| Licitud y acreditarla | 3 a | Base de licitud por tratamiento en el RAT; consentimientos registrados | planner, guardián |
| Finalidad | 3 b | Cada dato personal con finalidad en el RAT; no se reutiliza para otra | planner, diagramador |
| Proporcionalidad / minimización | 3 c | Pregunta 1 y 9 del checklist; datos de terceros no se guardan | planner, arquitecto-datos |
| Calidad (exactitud) | 3 d | Rectificación disponible; validaciones del contrato | implementadores |
| Responsabilidad demostrable | 3 e | Bitácora, RAT, registro de solicitudes, incidentes y consentimientos; commits por solicitud | monitoreo, cartógrafo |
| Seguridad | 3 f, 14 quinquies | Login con doble factor, permisos por fila, cifrado en tránsito, respaldos, trazabilidad | guardián |
| Confidencialidad / secreto | 3 g, 14 bis | Acceso por rol, exportaciones registradas, nada a la IA | guardián |
| Derechos del titular y plazos | 4 a 11, 8 ter | Módulo de solicitudes: 30 días corridos (+30), bloqueo 2 días hábiles, aviso de reclamo 30 días hábiles | implementadores |
| Decisiones automatizadas | 8 bis | Revisión humana; evaluación de impacto | planner |
| Información y transparencia | 14 ter | Política pública y avisos en formularios | implementador-front |
| Desde el diseño y por defecto | 14 quáter | Modo plan con checklist de privacidad en cada solicitud | planner |
| Reporte de vulneraciones | 14 sexies | Registro de incidentes, alertas de monitoreo, procedimiento de aviso | monitoreo, persona responsable |
| Encargados (proveedores) | 15 bis | `ENCARGADOS.md` con contrato y medidas de cada proveedor | persona responsable |
| Evaluación de impacto | 15 ter | Obligatoria antes de tratamientos de alto riesgo: perfiles automatizados con efectos, gran escala, monitoreo de zonas públicas, sensibles | planner detiene la tarea |
| Datos sensibles | 16 a 16 quáter | Se detiene y requiere aprobación + evaluación | guardián |
| Geolocalización | 16 sexies | Solo con finalidad y aviso; si no hace falta, no se captura | planner |
| Transferencia internacional | 27, 28 | Región y país de cada proveedor en `ENCARGADOS.md`; revisar país adecuado o garantías | persona responsable |
| Modelo de prevención y delegado | 49 a 51 | Fuera del código; `/privacidad` lo recuerda | organización |
