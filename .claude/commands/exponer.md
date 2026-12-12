---
description: Arma una página para presentar un dominio (o todo el sistema) a partir de sus fichas funcionales, con los diagramas renderizados.
argument-hint: <dominio | todo>
---

1. Si la ficha de **$ARGUMENTS** está desactualizada respecto del último commit del dominio, corre antes `/diagramar`.
2. Genera `docs/funcional/exponer-<dominio>.html`: una sola página, con Mermaid cargado desde un CDN, que muestra en este orden: mapa de funcionalidades, matriz de permisos, estados, y por cada acción su flujo de datos y su tabla de detalle (lo superficial arriba; el detalle se despliega al hacer clic en cada acción). Al final, "Qué falta y qué está de más".
3. No incluye datos reales ni claves: solo lo que dice la ficha.
4. Dile al usuario dónde quedó el archivo para abrirlo en el navegador.
