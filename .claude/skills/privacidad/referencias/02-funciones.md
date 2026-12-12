# Funciones de privacidad del proyecto

## Tablas (esquema `privacidad`, migración con aprobación)
- `solicitudes_derechos`: id, recibida_en, tipo (acceso | rectificacion | supresion | oposicion | portabilidad | bloqueo), titular_ref (hash o ID interno, nunca el RUT en claro), estado, vence_en (recibida + 30 días corridos; bloqueo: 2 días hábiles), prorrogada (sí/no, una vez), respondida_en, respuesta, aviso_reclamo_incluido (sí/no).
- `incidentes`: id, detectado_en, naturaleza, efectos, categorias_datos, titulares_aprox, medidas, reportado_agencia_en, aviso_titulares_en (si hay sensibles, menores de 14 o financieros).
- `consentimientos` (si se usan): usuario o titular_ref, finalidad, version_aviso, otorgado_en, revocado_en.
Permisos por fila: solo rol `privacidad` o `admin`. Nadie borra filas.

## Pantallas (solo administración)
- Bandeja de solicitudes con días restantes y alerta a 5 días del vencimiento.
- Acciones por solicitud: exportar datos del titular (acceso y portabilidad, en formato legible y CSV/JSON), rectificar, suprimir o bloquear, y registrar la respuesta.
- Registro de incidentes con checklist de aviso.

## Política de privacidad (14 ter)
Página pública con: responsable y contacto, finalidades, bases de licitud, categorías de datos, destinatarios y encargados, transferencias internacionales, plazos de conservación, derechos y cómo ejercerlos, y derecho a reclamar ante la Agencia. Versión y fecha visibles.

## Alertas (skill monitoreo)
Solicitud a 5 días de vencer · incidente registrado · exportación masiva · consulta inusual de datos personales.
