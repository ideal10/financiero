<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Query;
use mysqli;

/**
 * El aviso de que la fecha es anterior a la del último recibo. No impide
 * guardar: el usuario marca que lo leyó y lo acepta, y su respuesta queda en
 * la auditoría.
 *
 * El último es el activo de número más alto; al cambiar la fecha de uno, el
 * anterior a él. No cuentan los anulados, los reversados ni las reversiones.
 */
final readonly class ReciboCajaAvisoFecha
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * El recibo con el que se compara la fecha, o null si no hay.
     *
     * @param  int|null  $before  el recibo cuya fecha se cambia; null al crear
     * @return array{number: int, date: string}|null
     */
    public function last(?int $before = null): ?array
    {
        $void = array_map(strval(...), array_keys(ReciboCajaDetail::VOID_STATUSES));
        $row = Query::select(
            $this->connection,
            'SELECT CAST(id_recibos AS SIGNED) AS numero, fecha FROM tesoreciboscaja
              WHERE estado NOT IN ('.implode(', ', array_fill(0, count($void), '?')).") AND estado <> '' AND tipo_mov <> '301'"
              .($before === null ? '' : ' AND id_recibos < ?').' ORDER BY id_recibos DESC LIMIT 1',
            [...$void, ...($before === null ? [] : [(string) $before])],
        )[0] ?? null;

        return $row === null ? null : ['number' => (int) $row['numero'], 'date' => (string) $row['fecha']];
    }

    /**
     * El recibo del que hay que avisar, o null si la fecha no es anterior.
     *
     * @param  string  $date  Y-m-d
     * @return array{number: int, date: string}|null
     */
    public function notice(string $date, ?int $before = null): ?array
    {
        $last = $this->last($before);

        return $last !== null && $date < $last['date'] ? $last : null;
    }

    /**
     * La respuesta del usuario para la auditoría, vacía si no había que avisar.
     *
     * @param  int|null  $accepted  el recibo del aviso que aceptó; si ya no es el
     *                              último, el que leyó era otro y hay que mostrárselo
     *
     * @throws InvalidReciboCaja si había que aceptarlo y no lo hizo
     */
    public function answer(string $date, ?int $accepted, ?int $before = null): string
    {
        $notice = $this->notice($date, $before);
        if ($notice === null) {
            return '';
        }
        $text = "la fecha es anterior a la del recibo {$notice['number']} (".implode('/', array_reverse(explode('-', $notice['date']))).')';
        if ($accepted !== $notice['number']) {
            throw new InvalidReciboCaja("Falta aceptar el aviso: {$text}.");
        }

        return 'Leído y aceptado por el usuario: '.$text;
    }
}
