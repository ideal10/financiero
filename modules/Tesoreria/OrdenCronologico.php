<?php

declare(strict_types=1);

namespace Modules\Tesoreria;

use App\Query;
use mysqli;

/**
 * El orden de las fechas de un documento de Tesorería: el número siguiente no
 * puede llevar una fecha anterior a las que ya se usaron en su año. Solo se
 * exige si la entidad tiene `configbasica.restriccion_fechas` en 'S', como en
 * el CDP y el RP, y no cuenta los documentos anulados ni reversados.
 *
 * Al editar se revisa solo si cambia la fecha, contra el documento anterior y
 * el siguiente: así se puede corregir uno viejo que ya estaba en desorden.
 *
 * El recaudo por clasificar no la usa: se registra al conocer el extracto del
 * banco y más de la mitad llevan una fecha anterior al último.
 */
final readonly class OrdenCronologico
{
    /**
     * @param  string  $name  con su artículo: "la liquidación", "el recaudo"
     * @param  list<string>  $statuses  los estados vigentes
     * @param  string  $movement  `tipo_mov` del documento; vacío si la tabla no lo tiene
     */
    private function __construct(
        private mysqli $connection,
        private string $name,
        private string $table,
        private string $key,
        private array $statuses,
        private string $movement = '101',
    ) {
    }

    public static function liquidacionesIngresosInternos(mysqli $connection): self
    {
        return new self($connection, 'la liquidación', 'tesosinrecaudos', 'id_recaudo', ['S', 'P']);
    }

    public static function recaudosIngresosInternos(mysqli $connection): self
    {
        return new self($connection, 'el recaudo', 'tesosinreciboscaja', 'id_recibos', ['S']);
    }

    public static function liquidacionesTransferencia(mysqli $connection): self
    {
        return new self($connection, 'la liquidación', 'tesorecaudotransferencialiquidar', 'id_recaudo', ['S', 'P']);
    }

    public static function recaudosTransferencia(mysqli $connection): self
    {
        return new self($connection, 'el recaudo', 'tesorecaudotransferencia', 'id_recaudo', ['S']);
    }

    /** `tesorecaudos` no tiene movimiento: su reversión no escribe otra fila. */
    public static function liquidacionesOtrosTributos(mysqli $connection): self
    {
        return new self($connection, 'la liquidación', 'tesorecaudos', 'id_recaudo', ['S', 'P'], '');
    }

    public static function ingresosBienesServicios(mysqli $connection): self
    {
        return new self($connection, 'el recaudo', 'teso_ingreso_bienes_servicios', 'id_recibos', ['S'], '201');
    }

    /** `tesosuperavit` no tiene movimiento: solo se anula. */
    public static function superavit(mysqli $connection): self
    {
        return new self($connection, 'el superávit', 'tesosuperavit', 'id', ['S'], '');
    }

    /** `tesoreservas` no tiene movimiento: solo se anula. */
    public static function reservas(mysqli $connection): self
    {
        return new self($connection, 'la reserva', 'tesoreservas', 'id', ['S'], '');
    }

    /** El número es el mismo de la reversión (401), que va en otra fila. */
    public static function obligaciones(mysqli $connection): self
    {
        return new self($connection, 'la obligación', 'tesoordenpago', 'id_orden', ['S', 'P'], '201');
    }

    /** El número es el mismo de la reversión (401), que va en otra fila. */
    public static function egresos(mysqli $connection): self
    {
        return new self($connection, 'el egreso', 'tesoegresos', 'id_egreso', ['S'], '201');
    }

    /**
     * Por qué la fecha no sirve, o vacío si sirve.
     *
     * @param  string  $date  Y-m-d
     * @param  int  $number  el documento que se edita; 0 al crear
     * @param  string  $storedDate  la fecha que tenía, al editar
     */
    public function refusal(string $date, int $number = 0, string $storedDate = ''): string
    {
        if ($date === $storedDate || ! $this->isRequired()) {
            return '';
        }
        $year = substr($date, 0, 4);
        if ($number === 0) {
            $latest = $this->first($year, '', [], 'fecha DESC, '.$this->key.' DESC');

            return $latest !== null && $date < $latest['fecha'] ? $this->message('anterior', $latest) : '';
        }

        $previous = $this->first($year, "AND {$this->key} < ?", [(string) $number], $this->key.' DESC');
        if ($previous !== null && $date < $previous['fecha']) {
            return $this->message('anterior', $previous);
        }
        $next = $this->first($year, "AND {$this->key} > ?", [(string) $number], $this->key.' ASC');
        // Si los vecinos ya están en desorden, ninguna fecha cumpliría con los dos.
        $isOrdered = $previous === null || $next === null || $previous['fecha'] <= $next['fecha'];

        return $next !== null && $isOrdered && $date > $next['fecha'] ? $this->message('posterior', $next) : '';
    }

    private function isRequired(): bool
    {
        return (Query::select($this->connection, 'SELECT restriccion_fechas FROM configbasica LIMIT 1', [])[0]['restriccion_fechas'] ?? '') === 'S';
    }

    /**
     * @param  list<string>  $values
     * @return array{numero: string, fecha: string}|null
     */
    private function first(string $year, string $condition, array $values, string $order): ?array
    {
        $statuses = implode(', ', array_fill(0, count($this->statuses), '?'));
        $movement = $this->movement === '' ? '' : "AND tipo_mov = '{$this->movement}'";
        $row = Query::select(
            $this->connection,
            "SELECT {$this->key} AS numero, fecha FROM {$this->table} WHERE fecha BETWEEN ? AND ? AND estado IN ({$statuses}) {$movement} {$condition} ORDER BY {$order} LIMIT 1",
            [$year.'-01-01', $year.'-12-31', ...$this->statuses, ...$values],
        )[0] ?? null;

        return $row === null ? null : ['numero' => (string) $row['numero'], 'fecha' => (string) $row['fecha']];
    }

    /**
     * @param  array{numero: string, fecha: string}  $neighbor
     */
    private function message(string $side, array $neighbor): string
    {
        $date = implode('/', array_reverse(explode('-', $neighbor['fecha'])));

        $of = str_starts_with($this->name, 'el ') ? 'del '.substr($this->name, 3) : 'de '.$this->name;

        return "La fecha no puede ser {$side} a la {$of} {$neighbor['numero']} ({$date}).";
    }
}
