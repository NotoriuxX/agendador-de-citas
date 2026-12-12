<?php
declare(strict_types=1);

namespace App;

use DateInterval;
use DateTimeImmutable;

/** Horario de cada profesional y cálculo de las horas libres de un día para un servicio. */
final class Disponibilidad
{
    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    public static function horario(int $uid): array
    {
        $st = Database::conexion()->prepare('SELECT * FROM horario_semanal WHERE usuario_id = ? ORDER BY dia_semana, hora_inicio');
        $st->execute([$uid]);
        return $st->fetchAll();
    }

    /** Reemplaza el horario semanal completo. $tramos: lista de [dia_semana, hora_inicio, hora_fin]. */
    public static function guardarHorario(int $uid, array $tramos): void
    {
        $pdo = Database::conexion();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM horario_semanal WHERE usuario_id = ?')->execute([$uid]);
            $st = $pdo->prepare('INSERT INTO horario_semanal (usuario_id, dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?, ?)');
            foreach ($tramos as [$dia, $inicio, $fin]) {
                $st->execute([$uid, $dia, $inicio, $fin]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function bloqueados(int $uid): array
    {
        $st = Database::conexion()->prepare('SELECT * FROM dias_bloqueados WHERE usuario_id = ? ORDER BY fecha');
        $st->execute([$uid]);
        return $st->fetchAll();
    }

    public static function bloquear(int $uid, string $fecha, string $motivo): void
    {
        $pdo = Database::conexion();
        $pdo->prepare('DELETE FROM dias_bloqueados WHERE usuario_id = ? AND fecha = ?')->execute([$uid, $fecha]);
        $pdo->prepare('INSERT INTO dias_bloqueados (usuario_id, fecha, motivo) VALUES (?, ?, ?)')
            ->execute([$uid, $fecha, mb_substr($motivo, 0, 255)]);
    }

    public static function desbloquear(int $uid, string $fecha): void
    {
        Database::conexion()->prepare('DELETE FROM dias_bloqueados WHERE usuario_id = ? AND fecha = ?')->execute([$uid, $fecha]);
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
    public static function proximosDias(array $servicio, DateTimeImmutable $ahora, int $ignorarReserva = 0): array
    {
        $uid = (int) $servicio['usuario_id'];
        $dias = [];
        $hoy = $ahora->setTime(0, 0);
        for ($i = 0; $i <= Ajustes::int($uid, 'dias_max_adelante'); $i++) {
            $fecha = $hoy->add(new DateInterval("P{$i}D"))->format('Y-m-d');
            $dias[$fecha] = count(self::horasLibres($servicio, $fecha, $ahora, $ignorarReserva)) > 0;
        }
        return $dias;
    }

    /**
     * Horas de inicio (HH:MM) libres para el servicio en la fecha dada.
     * $ignorarReserva: al cambiar una reserva de hora, su propio horario cuenta como libre.
     */
    public static function horasLibres(array $servicio, string $fecha, DateTimeImmutable $ahora, int $ignorarReserva = 0): array
    {
        if (!self::fechaValida($fecha)) {
            return [];
        }
        $uid = (int) $servicio['usuario_id'];
        $dia = new DateTimeImmutable($fecha . ' 00:00:00');
        $hoy = $ahora->setTime(0, 0);
        $limite = $hoy->add(new DateInterval('P' . max(1, Ajustes::int($uid, 'dias_max_adelante')) . 'D'));
        if ($dia < $hoy || $dia > $limite) {
            return [];
        }

        $pdo = Database::conexion();
        $st = $pdo->prepare('SELECT 1 FROM dias_bloqueados WHERE usuario_id = ? AND fecha = ?');
        $st->execute([$uid, $fecha]);
        if ($st->fetchColumn()) {
            return [];
        }

        $st = $pdo->prepare('SELECT hora_inicio, hora_fin FROM horario_semanal WHERE usuario_id = ? AND dia_semana = ? ORDER BY hora_inicio');
        $st->execute([$uid, (int) $dia->format('N')]);
        $tramos = $st->fetchAll();
        if (!$tramos) {
            return [];
        }

        $st = $pdo->prepare(
            "SELECT inicio, fin FROM reservas
             WHERE usuario_id = ? AND estado = 'confirmada' AND inicio < ? AND fin > ? AND id <> ?"
        );
        $st->execute([$uid, $fecha . ' 23:59:59', $fecha . ' 00:00:00', $ignorarReserva]);
        $ocupadas = $st->fetchAll();

        $duracion = new DateInterval('PT' . (int) $servicio['duracion_min'] . 'M');
        $paso = new DateInterval('PT' . max(5, Ajustes::int($uid, 'paso_min')) . 'M');
        $minimo = $ahora->add(new DateInterval('PT' . max(0, Ajustes::int($uid, 'aviso_min_horas')) . 'H'));

        $libres = [];
        foreach ($tramos as $tramo) {
            $inicio = new DateTimeImmutable("$fecha {$tramo['hora_inicio']}:00");
            $finTramo = new DateTimeImmutable("$fecha {$tramo['hora_fin']}:00");
            for ($t = $inicio; $t->add($duracion) <= $finTramo; $t = $t->add($paso)) {
                if ($t < $minimo) {
                    continue;
                }
                $a = $t->format('Y-m-d H:i:s');
                $b = $t->add($duracion)->format('Y-m-d H:i:s');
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
