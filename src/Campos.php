<?php
declare(strict_types=1);

namespace App;

/**
 * Formulario de reserva de cada profesional.
 * Nombre y correo siempre van. Teléfono y comentario vienen por defecto y se pueden renombrar, hacer
 * obligatorios u ocultar. Además cada profesional agrega sus propias preguntas.
 * Las respuestas se guardan en la reserva junto con el texto de la pregunta, para que el historial
 * no cambie si después se edita o se borra la pregunta.
 */
final class Campos
{
    public const MAX = 20;

    public const TIPOS = [
        'texto' => 'Texto corto',
        'parrafo' => 'Texto largo',
        'lista' => 'Lista desplegable',
        'opcion' => 'Elegir una opción',
        'casillas' => 'Elegir varias opciones',
        'si_no' => 'Casilla para marcar',
        'numero' => 'Número',
        'fecha' => 'Fecha',
    ];

    /** Tipos que necesitan una lista de opciones. */
    public const CON_OPCIONES = ['lista', 'opcion', 'casillas'];

    public const MODOS = ['obligatorio' => 'Obligatorio', 'opcional' => 'Opcional', 'oculto' => 'No pedir'];

    /** Preguntas listas para agregar con un clic. */
    public const SUGERIDOS = [
        'primera' => ['¿Es tu primera vez con nosotros?', 'opcion', "Sí\nNo", '', 0],
        'conociste' => ['¿Cómo nos conociste?', 'lista', "Instagram\nRecomendación de alguien\nGoogle\nPasaba por aquí\nOtro", '', 0],
        'politica' => ['Leí y acepto la política de cancelación', 'si_no', '', '', 1],
        'referencia' => ['¿Qué te gustaría hacerte?', 'parrafo', '', 'Cuéntanos la idea o el estilo que buscas.', 0],
        'acompanante' => ['¿Vienes con alguien más?', 'opcion', "Vengo sola o solo\nVengo con alguien", '', 0],
    ];

    public static function todos(int $uid): array
    {
        $st = Database::conexion()->prepare('SELECT * FROM campos_reserva WHERE usuario_id = ? ORDER BY orden, id');
        $st->execute([$uid]);
        return array_map([self::class, 'preparar'], $st->fetchAll());
    }

    public static function activos(int $uid): array
    {
        return array_values(array_filter(self::todos($uid), fn ($c) => (int) $c['activo'] === 1));
    }

    public static function buscar(int $uid, int $id): ?array
    {
        $st = Database::conexion()->prepare('SELECT * FROM campos_reserva WHERE id = ? AND usuario_id = ?');
        $st->execute([$id, $uid]);
        $fila = $st->fetch();
        return $fila ? self::preparar($fila) : null;
    }

    private static function preparar(array $c): array
    {
        $c['lista_opciones'] = array_values(array_filter(array_map('trim', explode("\n", (string) $c['opciones'])), fn ($o) => $o !== ''));
        return $c;
    }

    /** Valida la definición de una pregunta desde el panel. Devuelve [datos, errores]. */
    public static function validarDefinicion(array $entrada): array
    {
        $opciones = array_slice(array_values(array_unique(array_filter(array_map(
            fn ($o) => mb_substr(trim($o), 0, 100),
            preg_split('/\R/', (string) ($entrada['opciones'] ?? '')) ?: []
        ), fn ($o) => $o !== ''))), 0, 30);
        $datos = [
            'etiqueta' => mb_substr(trim((string) ($entrada['etiqueta'] ?? '')), 0, 150),
            'tipo' => (string) ($entrada['tipo'] ?? ''),
            'opciones' => implode("\n", $opciones),
            'ayuda' => mb_substr(trim((string) ($entrada['ayuda'] ?? '')), 0, 255),
            'obligatorio' => !empty($entrada['obligatorio']) ? 1 : 0,
            'activo' => !empty($entrada['activo']) ? 1 : 0,
        ];
        $errores = [];
        if ($datos['etiqueta'] === '') {
            $errores[] = 'Escribe la pregunta.';
        }
        if (!isset(self::TIPOS[$datos['tipo']])) {
            $errores[] = 'Elige el tipo de respuesta.';
        }
        if (in_array($datos['tipo'], self::CON_OPCIONES, true) && count($opciones) < 2) {
            $errores[] = 'Escribe al menos dos opciones, una por línea.';
        }
        if (!in_array($datos['tipo'], self::CON_OPCIONES, true)) {
            $datos['opciones'] = '';
        }
        return [$datos, $errores];
    }

    public static function cantidad(int $uid): int
    {
        $st = Database::conexion()->prepare('SELECT COUNT(*) FROM campos_reserva WHERE usuario_id = ?');
        $st->execute([$uid]);
        return (int) $st->fetchColumn();
    }

    public static function crear(int $uid, array $d): int
    {
        if (self::cantidad($uid) >= self::MAX) {
            throw new \InvalidArgumentException('Puedes tener hasta ' . self::MAX . ' preguntas.');
        }
        $pdo = Database::conexion();
        $st = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) + 1 FROM campos_reserva WHERE usuario_id = ?');
        $st->execute([$uid]);
        $pdo->prepare('INSERT INTO campos_reserva (usuario_id, etiqueta, tipo, opciones, ayuda, obligatorio, activo, orden) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$uid, $d['etiqueta'], $d['tipo'], $d['opciones'], $d['ayuda'], $d['obligatorio'], $d['activo'], (int) $st->fetchColumn()]);
        return (int) $pdo->lastInsertId();
    }

    public static function crearSugerido(int $uid, string $clave): bool
    {
        if (!isset(self::SUGERIDOS[$clave])) {
            return false;
        }
        [$etiqueta, $tipo, $opciones, $ayuda, $obligatorio] = self::SUGERIDOS[$clave];
        self::crear($uid, compact('etiqueta', 'tipo', 'opciones', 'ayuda', 'obligatorio') + ['activo' => 1]);
        return true;
    }

    public static function actualizar(int $uid, int $id, array $d): void
    {
        Database::conexion()->prepare('UPDATE campos_reserva SET etiqueta = ?, tipo = ?, opciones = ?, ayuda = ?, obligatorio = ?, activo = ? WHERE id = ? AND usuario_id = ?')
            ->execute([$d['etiqueta'], $d['tipo'], $d['opciones'], $d['ayuda'], $d['obligatorio'], $d['activo'], $id, $uid]);
    }

    public static function eliminar(int $uid, int $id): void
    {
        Database::conexion()->prepare('DELETE FROM campos_reserva WHERE id = ? AND usuario_id = ?')->execute([$id, $uid]);
    }

    /** Sube o baja una pregunta en el formulario. */
    public static function mover(int $uid, int $id, int $direccion): void
    {
        $lista = self::todos($uid);
        $pos = array_search($id, array_map('intval', array_column($lista, 'id')), true);
        $otra = $pos === false ? null : ($lista[$pos + ($direccion < 0 ? -1 : 1)] ?? null);
        if ($otra === null) {
            return;
        }
        $orden = array_map('intval', array_column($lista, 'id'));
        [$orden[$pos], $orden[$pos + ($direccion < 0 ? -1 : 1)]] = [$orden[$pos + ($direccion < 0 ? -1 : 1)], $orden[$pos]];
        $st = Database::conexion()->prepare('UPDATE campos_reserva SET orden = ? WHERE id = ? AND usuario_id = ?');
        foreach ($orden as $i => $campoId) {
            $st->execute([$i + 1, $campoId, $uid]);
        }
    }

    /**
     * Valida lo que respondió el cliente.
     * Devuelve [respuestas para guardar en la reserva, valores tal cual para volver a mostrar, errores].
     */
    public static function validarRespuestas(array $campos, array $entrada): array
    {
        $respuestas = [];
        $valores = [];
        $errores = [];
        foreach ($campos as $c) {
            $clave = 'campo_' . $c['id'];
            $bruto = $entrada[$clave] ?? null;
            $etiqueta = $c['etiqueta'];
            $texto = '';
            switch ($c['tipo']) {
                case 'casillas':
                    $elegidas = array_values(array_intersect($c['lista_opciones'], array_map('strval', (array) $bruto)));
                    $valores[$c['id']] = $elegidas;
                    $texto = implode(', ', $elegidas);
                    break;
                case 'si_no':
                    $valores[$c['id']] = !empty($bruto) ? '1' : '';
                    $texto = !empty($bruto) ? 'Sí' : '';
                    break;
                case 'lista':
                case 'opcion':
                    $v = is_string($bruto) ? $bruto : '';
                    if ($v !== '' && !in_array($v, $c['lista_opciones'], true)) {
                        $errores[] = 'Elige una opción válida en “' . $etiqueta . '”.';
                        $v = '';
                    }
                    $valores[$c['id']] = $texto = $v;
                    break;
                case 'numero':
                    $v = is_string($bruto) ? trim($bruto) : '';
                    if ($v !== '' && !preg_match('/^-?\d{1,9}([.,]\d{1,2})?$/', $v)) {
                        $errores[] = 'En “' . $etiqueta . '” escribe solo un número.';
                    }
                    $valores[$c['id']] = $texto = $v;
                    break;
                case 'fecha':
                    $v = is_string($bruto) ? trim($bruto) : '';
                    if ($v !== '' && !Disponibilidad::fechaValida($v)) {
                        $errores[] = 'En “' . $etiqueta . '” elige una fecha válida.';
                        $v = '';
                    }
                    $valores[$c['id']] = $v;
                    $texto = $v !== '' ? (new \DateTimeImmutable($v))->format('d-m-Y') : '';
                    break;
                default:
                    $max = $c['tipo'] === 'parrafo' ? 1000 : 200;
                    $v = is_string($bruto) ? trim($bruto) : '';
                    if (mb_strlen($v) > $max) {
                        $errores[] = 'La respuesta a “' . $etiqueta . '” es demasiado larga.';
                        $v = mb_substr($v, 0, $max);
                    }
                    $valores[$c['id']] = $texto = $v;
            }
            if ((int) $c['obligatorio'] === 1 && $texto === '') {
                $errores[] = $c['tipo'] === 'si_no' ? 'Marca la casilla “' . $etiqueta . '”.' : 'Responde “' . $etiqueta . '”.';
            }
            if ($texto !== '') {
                $respuestas[] = ['etiqueta' => $etiqueta, 'valor' => $texto];
            }
        }
        return [$respuestas, $valores, array_values(array_unique($errores))];
    }

    /** Aplica a teléfono y comentario lo que eligió el profesional (obligatorio, opcional o no pedir). */
    public static function validarPredeterminados(array $ajustes, array $datos): array
    {
        $errores = [];
        foreach (['telefono', 'comentario'] as $campo) {
            $modo = $ajustes['campo_' . $campo] ?? 'opcional';
            if ($modo === 'oculto') {
                $datos[$campo] = '';
            } elseif ($modo === 'obligatorio' && $datos[$campo] === '') {
                $errores[] = 'Completa “' . ($ajustes['etiqueta_' . $campo] ?: $campo) . '”.';
            }
        }
        return [$datos, $errores];
    }

    /** Lee las respuestas guardadas en una reserva. */
    public static function leer(?string $json): array
    {
        $datos = json_decode((string) $json, true);
        return is_array($datos) ? array_values(array_filter($datos, fn ($r) => is_array($r) && isset($r['etiqueta'], $r['valor']))) : [];
    }
}
