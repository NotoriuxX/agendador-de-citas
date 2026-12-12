---
description: Prueba un dominio con memoria. Reutiliza las pruebas del catálogo, actualiza solo las que el cambio afectó, las corre y anota el resultado.
argument-hint: <dominio> [ID de conexión]
---

Usa el agente `tester` sobre **$ARGUMENTS**, siguiendo su sección "Memoria de pruebas":
1. Busca en `docs/pruebas/CATALOGO.md` las pruebas de ese dominio (o de ese ID).
2. Compara con el commit de la última corrida qué cambió en el código y el contrato del dominio.
3. Reutiliza lo que sigue igual; actualiza solo las pruebas y datos afectados.
4. Corre las afectadas y las básicas del dominio.
5. Anota en `docs/pruebas/HISTORIAL.md` y actualiza el catálogo.

Muestra en modo `caveman`: reutilizadas · actualizadas (y por qué) · nuevas · pasaron/fallaron · huecos detectados.
Al terminar, commit `test(<dominio>): <resumen> [T-XXX]` si cambió algo. Sin push.
