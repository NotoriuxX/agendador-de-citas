# Estructura del "frontend" (vistas PHP)

Ver la traducción completa en `docs/PERSONALIZACION.md`.

- `views/layout.php`: marco común. `views/publico/`: páginas del cliente final (`_parcial.php` = componentes). `views/admin/`: panel del profesional (`_cita.php`, `_asistencia.php` = componentes).
- Las vistas solo imprimen variables que reciben; todo texto pasa por `e()`. No consultan la BD.
- Estilos en `public/css/app.css` (y la hoja propia de cada profesional para sus colores). JS en `public/js/panel.js`. Nada inline (CSP).
- Estados: vacío, error y éxito siempre visibles con mensaje claro.
