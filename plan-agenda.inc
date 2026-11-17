<?php

/**
 * Shared helpers for the agenda pages (plan-agenda.php and its modals
 * plan-agendaevento.php and plan-agendarecordatorio.php).
 *
 * Events in `agenda` have no id: one is identified by the user who receives
 * it, its date and its start time, so every lookup filters by all three.
 */
const AGENDA_HORA_MINIMA = 6;
const AGENDA_HORA_MAXIMA = 22;

function agenda_e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/**
 * @param  list<scalar|null>  $parametros
 * @return list<array<string, mixed>>
 */
function agenda_consulta(mysqli $db, string $sql, array $parametros = []): array
{
    $sentencia = $db->prepare($sql);
    if ($parametros !== []) {
        $sentencia->bind_param(str_repeat('s', count($parametros)), ...$parametros);
    }
    $sentencia->execute();
    $resultado = $sentencia->get_result();

    return $resultado instanceof mysqli_result ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * @param  list<scalar|null>  $parametros
 */
function agenda_ejecuta(mysqli $db, string $sql, array $parametros): int
{
    $sentencia = $db->prepare($sql);
    $sentencia->bind_param(str_repeat('s', count($parametros)), ...$parametros);
    $sentencia->execute();

    return $sentencia->affected_rows;
}

/**
 * @return array<string, array{descripcion: string, color: string}>
 */
function agenda_dominio(mysqli $db, string $nombre): array
{
    $filas = agenda_consulta(
        $db,
        'SELECT valor_inicial, valor_final, descripcion_valor FROM dominios WHERE nombre_dominio = ? ORDER BY valor_inicial + 0',
        [$nombre]
    );
    $valores = [];
    foreach ($filas as $fila) {
        $valores[(string) $fila['valor_inicial']] = [
            'descripcion' => (string) $fila['descripcion_valor'],
            'color' => (string) ($fila['valor_final'] ?? ''),
        ];
    }

    return $valores;
}

/**
 * Reminder frequencies offered by the legacy forms (HH:MM).
 *
 * @return list<string>
 */
function agenda_frecuencias(): array
{
    $frecuencias = ['00:15', '00:30', '00:45'];
    for ($hora = 1; $hora <= 12; $hora++) {
        $frecuencias[] = sprintf('%02d:00', $hora);
    }

    return $frecuencias;
}

function agenda_fecha_valida(mixed $fecha): ?string
{
    if (! is_string($fecha)) {
        return null;
    }
    $objeto = DateTime::createFromFormat('!Y-m-d', $fecha);

    return $objeto !== false && $objeto->format('Y-m-d') === $fecha ? $fecha : null;
}

/**
 * Normalizes "9:00", "09:00" or "09:00:00" to "09:00:00".
 */
function agenda_hora_valida(mixed $hora): ?string
{
    if (! is_string($hora) || ! preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $hora, $partes)) {
        return null;
    }
    if ((int) $partes[1] > 23 || (int) $partes[2] > 59) {
        return null;
    }

    return sprintf('%02d:%02d:00', $partes[1], $partes[2]);
}

function agenda_minutos(string $hora): int
{
    [$horas, $minutos] = array_map('intval', explode(':', $hora));

    return $horas * 60 + $minutos;
}

function agenda_hora_12(string $hora): string
{
    return date('g:i a', strtotime('2000-01-01 '.$hora));
}

function agenda_fecha_larga(string $fecha): string
{
    $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $marca = strtotime($fecha);

    return $dias[(int) date('w', $marca)].' '.date('j', $marca).' de '.$meses[(int) date('n', $marca) - 1].' de '.date('Y', $marca);
}

/**
 * Reloads the page that opened the modal and closes it.
 */
function agenda_cerrar_y_recargar(): void
{
    echo '<script>
        try {
            if (parent.document.form2) { parent.document.form2.submit(); } else { parent.location.reload(); }
        } catch (e) { parent.location.reload(); }
    </script>';
}
