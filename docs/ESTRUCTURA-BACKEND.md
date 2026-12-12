# Estructura del "backend" (PHP)

Ver la traducción completa en `docs/PERSONALIZACION.md`.

- `public/index.php`: única entrada. Lee `$ruta` y `$metodo`, valida sesión y `Csrf`, llama a clases de `src/` y pasa datos a `Vista::render()`. No contiene SQL.
- `src/<Dominio>.php`: lógica y SQL (PDO, consultas preparadas). Métodos del panel reciben `$usuarioId` y filtran por él.
- `src/Integraciones/<Servicio>.php` (cuando exista): APIs externas, claves desde `Config` (`.env`).
- `database/schema.sqlite.sql` + `database/schema.mysql.sql`: siempre en paralelo.
- `bin/`: scripts de terminal (instalación, cron).
- `tests/pruebas.php`: una `prueba('descripción', fn)` por comportamiento.
