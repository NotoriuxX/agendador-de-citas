<?php
declare(strict_types=1);

namespace App;

/**
 * Descuentos opcionales de cada profesional. Si no crea ninguno, no aparece nada en su página.
 * - Sin código: se aplican solos (por ejemplo, 15% en manicure durante enero).
 * - Con código: el cliente lo escribe al reservar (por ejemplo, AMIGA10).
 * - "Solo primera visita": únicamente para quien no ha reservado antes con ese correo.
 * Si hay varios que sirven, se usa el que deja el precio más bajo. Nunca se suman.
 */
final class Descuentos
{
    public const TIPOS = ['porcentaje' => 'Porcentaje (%)', 'monto' => 'Monto fijo ($)'];

    public static function todos(int $uid): array
    {
        $st = Database::conexion()->prepare(
            'SELECT d.*, s.nombre AS servicio_nombre FROM descuentos d LEFT JOIN servicios s ON s.id = d.servicio_id
             WHERE d.usuario_id = ? ORDER BY d.activo DESC, d.id DESC'
        );
        $st->execute([$uid]);
        return $st->fetchAll();
    }

    public static function buscar(int $uid, int $id): ?array
    {
        $st = Database::conexion()->prepare('SELECT * FROM descuentos WHERE id = ? AND usuario_id = ?');
        $st->execute([$id, $uid]);
        return $st->fetch() ?: null;
    }

    public static function normalizarCodigo(string $codigo): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $codigo) ?? '');
    }

    /** Valida lo escrito en el panel. Devuelve [datos, errores]. */
    public static function validar(int $uid, array $entrada): array
    {
        $datos = [
            'nombre' => mb_substr(trim((string) ($entrada['nombre'] ?? '')), 0, 150),
            'tipo' => (string) ($entrada['tipo'] ?? 'porcentaje'),
            'valor' => (int) preg_replace('/\D/', '', (string) ($entrada['valor'] ?? '0')),
            'codigo' => self::normalizarCodigo((string) ($entrada['codigo'] ?? '')),
            'servicio_id' => (int) ($entrada['servicio_id'] ?? 0) ?: null,
            'solo_primera' => !empty($entrada['solo_primera']) ? 1 : 0,
            'desde' => trim((string) ($entrada['desde'] ?? '')),
            'hasta' => trim((string) ($entrada['hasta'] ?? '')),
            'activo' => !empty($entrada['activo']) ? 1 : 0,
        ];
        $errores = [];
        if ($datos['nombre'] === '') {
            $errores[] = 'Ponle un nombre al descuento (lo verá el cliente).';
        }
        if (!isset(self::TIPOS[$datos['tipo']])) {
            $errores[] = 'Elige si es porcentaje o monto fijo.';
        } elseif ($datos['tipo'] === 'porcentaje' && ($datos['valor'] < 1 || $datos['valor'] > 100)) {
            $errores[] = 'El porcentaje va de 1 a 100.';
        } elseif ($datos['tipo'] === 'monto' && ($datos['valor'] < 1 || $datos['valor'] > 10_000_000)) {
            $errores[] = 'Escribe un monto mayor que cero.';
        }
        if ($datos['codigo'] !== '' && (strlen($datos['codigo']) < 3 || strlen($datos['codigo']) > 20)) {
            $errores[] = 'El código debe tener de 3 a 20 letras o números.';
        }
        if ($datos['servicio_id'] !== null && !Servicios::buscar($uid, $datos['servicio_id'])) {
            $errores[] = 'Elige un servicio de tu lista.';
        }
        foreach (['desde', 'hasta'] as $f) {
            if ($datos[$f] !== '' && !Disponibilidad::fechaValida($datos[$f])) {
                $errores[] = 'Revisa las fechas del descuento.';
                $datos[$f] = '';
            }
        }
        if ($datos['desde'] !== '' && $datos['hasta'] !== '' && $datos['desde'] > $datos['hasta']) {
            $errores[] = 'La fecha de inicio debe ser antes que la de término.';
        }
        return [$datos, array_values(array_unique($errores))];
    }

    public static function crear(int $uid, array $d): int
    {
        $pdo = Database::conexion();
        $pdo->prepare('INSERT INTO descuentos (usuario_id, nombre, tipo, valor, codigo, servicio_id, solo_primera, desde, hasta, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$uid, $d['nombre'], $d['tipo'], $d['valor'], $d['codigo'], $d['servicio_id'], $d['solo_primera'], $d['desde'], $d['hasta'], $d['activo']]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizar(int $uid, int $id, array $d): void
    {
        Database::conexion()->prepare('UPDATE descuentos SET nombre = ?, tipo = ?, valor = ?, codigo = ?, servicio_id = ?, solo_primera = ?, desde = ?, hasta = ?, activo = ? WHERE id = ? AND usuario_id = ?')
            ->execute([$d['nombre'], $d['tipo'], $d['valor'], $d['codigo'], $d['servicio_id'], $d['solo_primera'], $d['desde'], $d['hasta'], $d['activo'], $id, $uid]);
    }

    public static function eliminar(int $uid, int $id): void
    {
        Database::conexion()->prepare('DELETE FROM descuentos WHERE id = ? AND usuario_id = ?')->execute([$id, $uid]);
    }

    public static function precioCon(int $precio, array $d): int
    {
        $rebaja = $d['tipo'] === 'porcentaje' ? (int) round($precio * (int) $d['valor'] / 100) : (int) $d['valor'];
        return max(0, $precio - $rebaja);
    }

    /** "15%" o "$5.000" */
    public static function etiqueta(array $d): string
    {
        return $d['tipo'] === 'porcentaje' ? '-' . (int) $d['valor'] . '%' : '-' . pesos((int) $d['valor']);
    }

    /** ¿Sirve este descuento para ese servicio, en esa fecha? (sin mirar código ni primera visita) */
    private static function vale(array $d, array $servicio, string $fecha): bool
    {
        return (int) $d['activo'] === 1
            && ($d['servicio_id'] === null || (int) $d['servicio_id'] === (int) $servicio['id'])
            && ($d['desde'] === '' || $fecha >= $d['desde'])
            && ($d['hasta'] === '' || $fecha <= $d['hasta']);
    }

    /**
     * Descuentos que se muestran en la página pública para un servicio (los que no piden código).
     * Se muestran si todavía están vigentes hoy o más adelante.
     */
    public static function visibles(int $uid, array $servicio, string $hoy): array
    {
        return array_values(array_filter(self::todos($uid), fn ($d) => $d['codigo'] === ''
            && (int) $d['activo'] === 1
            && ($d['servicio_id'] === null || (int) $d['servicio_id'] === (int) $servicio['id'])
            && ($d['hasta'] === '' || $d['hasta'] >= $hoy)));
    }

    /** ¿Existe algún descuento activo con código? (para mostrar el campo en el formulario) */
    public static function hayCodigos(int $uid): bool
    {
        $st = Database::conexion()->prepare("SELECT COUNT(*) FROM descuentos WHERE usuario_id = ? AND activo = 1 AND codigo <> ''");
        $st->execute([$uid]);
        return (int) $st->fetchColumn() > 0;
    }

    /** ¿Ese correo ya tuvo alguna reserva con este profesional? */
    public static function esPrimeraVisita(int $uid, string $correo): bool
    {
        $st = Database::conexion()->prepare('SELECT COUNT(*) FROM reservas r JOIN clientes c ON c.id = r.cliente_id WHERE r.usuario_id = ? AND c.correo = ?');
        $st->execute([$uid, mb_strtolower(trim($correo))]);
        return (int) $st->fetchColumn() === 0;
    }

    /**
     * El mejor descuento para esta reserva, o null.
     * Devuelve [descuento, precio final]. $codigoInvalido queda en true si escribió un código que no sirve.
     */
    public static function elegir(int $uid, array $servicio, string $fecha, string $codigo, bool $primeraVisita, ?bool &$codigoInvalido = null): ?array
    {
        $codigo = self::normalizarCodigo($codigo);
        $codigoInvalido = false;
        $precio = (int) $servicio['precio'];
        $mejor = null;
        $codigoSirvio = false;
        foreach (self::todos($uid) as $d) {
            if (!self::vale($d, $servicio, $fecha) || ((int) $d['solo_primera'] === 1 && !$primeraVisita)) {
                continue;
            }
            if ($d['codigo'] !== '') {
                if ($codigo === '' || !hash_equals($d['codigo'], $codigo)) {
                    continue;
                }
                $codigoSirvio = true;
            }
            $final = self::precioCon($precio, $d);
            if ($mejor === null || $final < $mejor[1]) {
                $mejor = [$d, $final];
            }
        }
        $codigoInvalido = $codigo !== '' && !$codigoSirvio;
        return $mejor;
    }
}
