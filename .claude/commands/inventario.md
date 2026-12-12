---
description: Recorre un proyecto existente (frontend y backend) y genera el mapa real. Se usa una vez, al empezar.
---

Usa el agente `inventario`.

Al terminar, muéstrale al usuario:
- Dominios detectados y, por cada uno, sus módulos de frontend y backend
- Conexiones encontradas: conectadas, back sin uso y llamadas rotas
- Violaciones de capas (archivo y línea)
- Propuesta de tareas de migración, ordenadas por riesgo (sin ejecutarlas)
