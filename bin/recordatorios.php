<?php
declare(strict_types=1);

/**
 * Manda los recordatorios de las próximas citas. En esta versión los correos son simulados:
 * quedan en storage/correos.log y no se envía nada de verdad (ver src/Mailer.php).
 *
 * En el hosting, prográmalo con cron cada 15 minutos:
 *   *\/15 * * * * php /ruta/al/proyecto/bin/recordatorios.php
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$enviados = App\Avisos::enviarRecordatorios(new DateTimeImmutable('now'));
echo "Recordatorios: $enviados\n";
