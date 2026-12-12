<?php
declare(strict_types=1);

namespace App;

use DateInterval;
use DateTimeImmutable;

/** Calcula las horas libres de un día para un servicio. */
final class Disponibilidad
{
    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    public static function horario(): array
    {
        return Database::conexion()
            ->query('SELECT * FROM horario_semanal ORDER BY dia_semana, hora_inicio')
            ->fetchAll();
    }

    /** Reemplaza el horario semanal completo. $tramos: lista de [dia_semana, hora_inicio, hora_fin]. */
    public static function guardarHorario(array $tramos): void
    {
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $pdo->exec('DELETE FROM horario_semanal');
            $st = $pdo->prepare('INSERT INTO horario_semanal (dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?)');
            foreach ($tramos as [$dia, $inicio, $fin]) {
                $st->execute([$dia, $inicio, $fin]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function bloqueados(): array
    {
        return Database::conexion()->query('SELECT * FROM dias_bloqueados ORDER BY fecha')->fetchAll();
    }

    public static function bloquear(string $fecha, string $motivo): void
    {
        $pdo = Database::conexion();
        $pdo->prepare('DELETE FROM dias_bloqueados WHERE fecha = ?')->execute([$fecha]);
        $pdo->prepare('INSERT INTO dias_bloqueados (fecha, motivo) VALUES (?, ?)')->execute([$fecha, mb_substr($motivo, 0, 255)]);
    }

    public static function desbloquear(string $fecha): void
    {
        Database::conexion()->prepare('DELETE FROM dias_bloqueados WHERE fecha = ?')->execute([$fecha]);
    }

    public static function fechaValida(string $fecha): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        return $d !== false && $d->format('Y-m-d') === $fecha;
    }

    public static function horaValida(string $hora): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora);
    }

    /** Días que se pueden ofrecer (desde hoy hasta el máximo), con si tienen alguna hora libre. */
    public static function proximosDias(array $servicio, DateTimeImmutable $ahora): array
    {
        $dias = [];
        $hoy = $ahora->setTime(0, 0);
        for ($i = 0; $i <= Ajustes::int('dias_max_adelante'); $i++) {
            $fecha = $hoy->add(new DateInterval("P{$i}D"))->format('Y-m-d');
            $dias[$fecha] = count(self::horasLibres($servicio, $fecha, $ahora)) > 0;
        }
        return $dias;
    }

    /** Horas de inicio (HH:MM) libres para el servicio en la fecha dada. */
    public static function horasLibres(array $servicio, string $fecha, DateTimeImmutable $ahora): array
    {
        if (!self::fechaValida($fecha)) {
            return [];
        }
        $dia = new DateTimeImmutable($fecha . ' 00:00:00');
        $hoy = $ahora->setTime(0, 0);
        $limite = $hoy->add(new DateInterval('P' . Ajustes::int('dias_max_adelante') . 'D'));
        if ($dia < $hoy || $dia > $limite) {
            return [];
        }

        $pdo = Database::conexion();
        $st = $pdo->prepare('SELECT 1 FROM dias_bloqueados WHERE fecha = ?');
        $st->execute([$fecha]);
        if ($st->fetchColumn()) {
            return [];
        }

        $st = $pdo->prepare('SELECT hora_inicio, hora_fin FROM horario_semanal WHERE dia_semana = ? ORDER BY hora_inicio');
        $st->execute([(int) $dia->format('N')]);
        $tramos = $st->fetchAll();
        if (!$tramos) {
            return [];
        }

        $st = $pdo->prepare("SELECT inicio, fin FROM reservas WHERE estado = 'confirmada' AND inicio < ? AND fin > ?");
        $st->execute([$fecha . ' 23:59:59', $fecha . ' 00:00:00']);
        $ocupadas = $st->fetchAll();

        $duracion = new DateInterval('PT' . (int) $servicio['duracion_min'] . 'M');
        $paso = new DateInterval('PT' . max(5, Ajustes::int('paso_min')) . 'M');
        $minimo = $ahora->add(new DateInterval('PT' . max(0, Ajustes::int('aviso_min_horas')) . 'H'));

        $libres = [];
        foreach ($tramos as $tramo) {
            $inicio = new DateTimeImmutable("$fecha {$tramo['hora_inicio']}:00");
            $finTramo = new DateTimeImmutable("$fecha {$tramo['hora_fin']}:00");
            for ($t = $inicio; $t->add($duracion) <= $finTramo; $t = $t->add($paso)) {
                $fin = $t->add($duracion);
                if ($t < $minimo) {
                    continue;
                }
                $a = $t->format('Y-m-d H:i:s');
                $b = $fin->format('Y-m-d H:i:s');
                foreach ($ocupadas as $r) {
                    if ($r['inicio'] < $b && $r['fin'] > $a) {
                        continue 2;
                    }
                }
                $libres[$t->format('H:i')] = true;
            }
        }
        $horas = array_keys($libres);
        sort($horas);
        return $horas;
    }
}
