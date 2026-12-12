<?php
declare(strict_types=1);

/**
 * Crea las tablas. Con --demo además carga datos inventados para probar.
 *
 *   php bin/instalar.php --demo
 *   php bin/instalar.php --usuario="Tu Nombre" --correo=tu@correo.cl   (pide la contraseña)
 */

use App\Ajustes;
use App\Auth;
use App\Database;
use App\Disponibilidad;
use App\Servicios;

require dirname(__DIR__) . '/src/bootstrap.php';

$opciones = getopt('', ['demo', 'usuario:', 'correo:']);

$dsn = (string) App\Config::get('DB_DSN', '');
if ($dsn === '' || str_starts_with($dsn, 'sqlite:')) {
    @mkdir(dirname(__DIR__) . '/storage', 0775, true);
}

$pdo = Database::conexion();
Database::instalar($pdo);
echo "Tablas listas.\n";

if (isset($opciones['demo'])) {
    if ((int) $pdo->query('SELECT COUNT(*) FROM servicios')->fetchColumn() > 0) {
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
    Auth::crearUsuario($opciones['usuario'], $opciones['correo'], $clave);
    echo "Usuario creado.\n";
}
