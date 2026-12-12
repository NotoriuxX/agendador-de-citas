<?php
declare(strict_types=1);

// Carga de clases sin Composer: App\Algo -> src/Algo.php
spl_autoload_register(function (string $clase): void {
    if (str_starts_with($clase, 'App\\')) {
        $ruta = __DIR__ . '/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
        if (is_file($ruta)) {
            require $ruta;
        }
    }
});

require __DIR__ . '/helpers.php';

App\Config::cargar(dirname(__DIR__) . '/.env');
date_default_timezone_set(App\Config::get('APP_TIMEZONE', 'America/Santiago'));
