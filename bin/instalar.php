<?php
declare(strict_types=1);

/**
 * Crea las tablas. Con --demo además carga datos inventados para probar.
 *
 *   php bin/instalar.php --demo
 *   php bin/instalar.php --usuario="Nombre Apellido" --correo=correo@dominio.cl   (pide la contraseña)
 *   php bin/instalar.php --usuario="Tu Nombre" --correo=tu@correo.cl --admin    (cuenta de administrador)
 *
 * Cada usuario es un profesional que contrató el servicio. Su página queda en /nombre-apellido
 * (o /nombre-apellido-2 si ese nombre ya existe).
 */

use App\Database;
use App\Usuarios;

require dirname(__DIR__) . '/src/bootstrap.php';

$opciones = getopt('', ['demo', 'usuario:', 'correo:', 'admin']);

$dsn = (string) App\Config::get('DB_DSN', '');
if ($dsn === '' || str_starts_with($dsn, 'sqlite:')) {
    @mkdir(dirname(__DIR__) . '/storage', 0775, true);
}

$pdo = Database::conexion();
Database::instalar($pdo);
echo "Tablas listas.\n";

if (isset($opciones['demo'])) {
    if ((int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) {
        echo "Ya hay datos; no se cargó la demo.\n";
        exit(0);
    }
    require dirname(__DIR__) . '/database/demo.php';
    cargar_demo(new DateTimeImmutable('now'));
    echo "Datos de prueba cargados. Entra al panel con demo@ejemplo.cl / demo1234\n";
}

if (isset($opciones['usuario'], $opciones['correo'])) {
    echo 'Contraseña (mínimo 8 caracteres): ';
    if (DIRECTORY_SEPARATOR === '/') {
        system('stty -echo');
    }
    $clave = trim((string) fgets(STDIN));
    if (DIRECTORY_SEPARATOR === '/') {
        system('stty echo');
    }
    echo "\n";
    $id = Usuarios::crear($opciones['usuario'], $opciones['correo'], $clave, isset($opciones['admin']) ? 'admin' : 'profesional');
    echo (isset($opciones['admin']) ? 'Administrador creado.' : 'Usuario creado.') . ' Su página es /' . Usuarios::porId($id)['slug'] . "\n";
}
