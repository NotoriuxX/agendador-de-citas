# Agendador de citas

Agenda en línea para profesionales que trabajan con hora: cada profesional que contrata el servicio tiene su propia página para que sus clientes reserven solos, y un panel para manejar su agenda.

## Las páginas

- **Inicio (`/`):** qué hace la app, para qué sirve y qué tipos de negocio la pueden usar (estética, barbería, psicología, kinesiología, clases particulares, talleres…).
- **Ingreso (`/login`):** para los profesionales con cuenta (los que pagan). Las cuentas se crean por terminal (ver abajo).
- **Página de cada profesional (`/nombre-apellido`):** la dirección sale de su nombre. Si el nombre ya existe se agrega un número: `/camila-ejemplo`, `/camila-ejemplo-2`. Se puede cambiar desde el panel.
- **Reserva en 3 pasos:** servicio, día y hora libre, y datos. Dos personas no pueden tomar la misma hora ni horas que se cruzan.
- **Enlace privado de la reserva (`/reserva/…`):** el cliente ve su hora, la agrega a Google Calendar, la **cambia a otro día u hora** (hasta 3 veces) o la cancela, siempre que falte más del aviso mínimo.
- **Tarjeta de cliente (`/tarjeta/…`):** se entrega cuando la persona asiste a su **primera cita**. Cada visita suma un sello; al completar la meta gana el premio que elige el profesional.

## El panel de cada profesional

- **Reservas:** próximas horas por día, cancelar, y una lista de "¿Vinieron?" para marcar la asistencia (esto entrega la tarjeta y suma sellos).
- **Clientes:** se guardan solos al reservar. Buscador, historial de cada cliente, su tarjeta y el botón para entregar el premio.
- **Servicios, horario** (hasta dos tramos por día), **días bloqueados** y **perfil** (dirección de la página, datos del negocio, sellos de la tarjeta, premio y cuántas horas antes va el recordatorio).
- **Google Calendar:** un enlace privado `.ics` para ver las reservas en Google Calendar (Otros calendarios → Desde URL).

## Datos de los clientes

Cada cliente queda guardado por su correo dentro de la agenda de ese profesional. Si al reservar marca "Recordar mis datos en este dispositivo", la próxima vez el formulario aparece lleno. El dispositivo solo guarda un código aleatorio en una cookie, y hay un botón "¿No eres tú? Usar otros datos" para olvidarlo.

Para que nadie pueda ver o cambiar los datos de otra persona escribiendo su correo, los datos guardados solo se actualizan (y solo se recuerdan en el dispositivo) cuando la reserva viene del mismo dispositivo del cliente.

## Correos: recordatorio y avisos (modo prueba)

Al reservar, cambiar o cancelar, y antes de la cita (recordatorio), se arma un correo para el cliente con el enlace para ver, cambiar o cancelar su hora.

**Esta versión no envía correos reales.** Con `MAIL_DRIVER=log` cada correo queda escrito en `storage/correos.log` para revisarlo. El envío real (SMTP o un servicio de correo) se conecta después, con una cuenta y claves propias que nunca se suben al repositorio.

Los recordatorios se mandan con un script que en el hosting se programa con cron cada 15 minutos:

```bash
php bin/recordatorios.php
# en cron:  */15 * * * * php /ruta/al/proyecto/bin/recordatorios.php
```

## Probarla en tu equipo

Necesitas PHP 8.1+ con `pdo_sqlite`. No usa librerías externas.

```bash
cp .env.example .env
php bin/instalar.php --demo
php -S localhost:8000 -t public public/index.php
```

Abre http://localhost:8000. Todos los datos de la demo son inventados. Hay tres profesionales (contraseña `demo1234`):

| Correo | Página | Qué muestra |
|---|---|---|
| `demo@ejemplo.cl` | `/camila-ejemplo` | Manicurista |
| `otra@ejemplo.cl` | `/camila-ejemplo-2` | Mismo nombre, por eso lleva el `-2` |
| `pedro@ejemplo.cl` | `/pedro-prueba` | Barbero |

Para empezar de cero, borra `storage/agenda.sqlite`.

## Pruebas

```bash
php tests/pruebas.php
```

Revisan las direcciones por nombre, que cada profesional vea solo lo suyo, el cálculo de horas libres, que no se crucen reservas, el cambio de hora, los datos de los clientes, la tarjeta y sus sellos, los recordatorios, el login con límite de intentos, el token de los formularios y el calendario.

## Subirla a un hosting

1. Crea una base MySQL y un usuario.
2. Sube el proyecto y deja la carpeta `public/` como raíz del sitio (en cPanel, apunta el dominio o subdominio ahí).
3. Crea el `.env` desde `.env.example` con `DB_DSN`, `DB_USER`, `DB_PASS` y `APP_URL` reales. Ese archivo nunca se sube a GitHub.
4. Instala las tablas y crea la cuenta de cada profesional que contrate:
   ```bash
   php bin/instalar.php --usuario="Nombre Apellido" --correo=correo@dominio.cl
   ```
   Pide la contraseña sin mostrarla y dice cuál quedó como dirección de su página.
5. Programa `bin/recordatorios.php` en cron.
6. Usa HTTPS.

## Estructura

```
public/      index.php (todas las rutas) y css
src/         lógica: profesionales, reservas, horas libres, clientes, tarjetas, correos, login, calendario
views/       plantillas HTML (publico/ y admin/)
database/    tablas para SQLite y MySQL, y datos de prueba
bin/         instalación y recordatorios
tests/       pruebas
```

## Seguridad

- Contraseñas con `password_hash`, sesión con cookie `HttpOnly` y `SameSite`, y nueva sesión al entrar.
- Bloqueo de 15 minutos después de 5 intentos fallidos de login.
- Token en todos los formularios contra envíos desde otros sitios.
- Consultas preparadas en toda la base y texto escapado en toda la página.
- Cada consulta del panel filtra por el profesional que entró: nadie ve ni cambia reservas, clientes o servicios de otro.
- Los enlaces de reserva, tarjeta y calendario son aleatorios y no se pueden adivinar.
