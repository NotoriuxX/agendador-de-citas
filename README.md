# Agendador de citas

Página para que tus clientes reserven hora solos, y un panel para manejar tu agenda.

- **Página pública:** tu perfil, el catálogo de servicios con duración y precio, y la reserva en 3 pasos (día, hora, datos).
- **Al reservar:** el cliente recibe un enlace privado para ver o cancelar su hora, y un botón para agregarla a Google Calendar.
- **Panel:** próximas reservas por día, cancelar, servicios, horario semanal (hasta dos tramos por día), días bloqueados y perfil.
- **Google Calendar:** desde el panel creas un enlace privado `.ics`. Lo pegas en Google Calendar (Otros calendarios → Desde URL) y tus reservas aparecen ahí.
- **Sin choques:** dos personas no pueden tomar la misma hora, ni horas que se cruzan.

Hecha en PHP 8.1 o superior, sin librerías externas. Funciona con SQLite (para probar) o MySQL/MariaDB (en un hosting común con cPanel).

## Probarla en tu equipo

Necesitas PHP 8.1+ con `pdo_sqlite`.

```bash
cp .env.example .env
php bin/instalar.php --demo
php -S localhost:8000 -t public public/index.php
```

Abre http://localhost:8000. El panel está en http://localhost:8000/login con:

- Correo: `demo@ejemplo.cl`
- Contraseña: `demo1234`

Todos los datos de la demo son inventados (negocio, clientas, correos y teléfonos). Para empezar de cero, borra `storage/agenda.sqlite`.

## Pruebas

```bash
php tests/pruebas.php
```

Revisan el cálculo de horas libres, que no se crucen reservas, la cancelación, el login con límite de intentos, el token de los formularios y el archivo de calendario.

## Subirla a un hosting

1. Crea una base MySQL y un usuario.
2. Sube el proyecto y deja la carpeta `public/` como raíz del sitio (en cPanel, apunta el dominio o subdominio ahí).
3. Crea el `.env` desde `.env.example` con `DB_DSN`, `DB_USER`, `DB_PASS` y `APP_URL` reales. Ese archivo nunca se sube a GitHub.
4. Instala las tablas y tu usuario por terminal:
   ```bash
   php bin/instalar.php --usuario="Tu Nombre" --correo=tu@correo.cl
   ```
5. Usa HTTPS.

## Estructura

```
public/      index.php (todas las rutas) y css
src/         lógica: reservas, horas libres, login, calendario
views/       plantillas HTML
database/    tablas para SQLite y MySQL, y datos de prueba
bin/         instalación
tests/       pruebas
```

## Seguridad

- Contraseñas con `password_hash`, sesión con cookie `HttpOnly` y `SameSite`, y nueva sesión al entrar.
- Bloqueo de 15 minutos después de 5 intentos fallidos de login.
- Token en todos los formularios contra envíos desde otros sitios.
- Consultas preparadas en toda la base y texto escapado en toda la página.
- El enlace de cada reserva y el del calendario son aleatorios y no se pueden adivinar.
