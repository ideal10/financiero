<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

use App\Query;
use mysqli;
use RuntimeException;

/**
 * Builds Trazabilidad entradas almacén with the queries of the legacy
 * endpoint (`vue/cont-trazabilidadRadicados.php`, action buscarEntradas), in
 * its order:
 *
 * 1. the warehouse entries (`almginventario`, tipomov 1) dated in the period,
 *    by number (`consec`);
 * 2. for each, the sum of its lines (`almginventario_det` whose `codigo` is
 *    the entry's number, with its tipomov and tiporeg) and the RP
 *    (`solicitud`) of one of them;
 * 3. for each RP, the filings (`ccpetdc`) of that RP (`consvigencia`) dated
 *    in the period, and every budget line of each (`ccpetdc_detalle`, linked
 *    by `consvigencia` = the filing's id) with the name of its purchase
 *    destination (`almdestinocompra`).
 *
 * The legacy quirks are kept; each has its own test (see
 * docs/es/trazabilidad-almacen.md): no status filter on the entries, the
 * filings or the lines; every purchase destination is listed, not only
 * stock; and the lines are matched to the entries by number only, so
 * entries of different register types with the same number each list the
 * lines of all of them.
 */
final readonly class WarehouseEntryTraceCalculator
{
    public function __construct(private mysqli $entity)
    {
    }

    /**
     * @return list<WarehouseEntryTrace>
     */
    public function calculate(WarehouseTraceabilityCriteria $criteria): array
    {
        $entries = [];
        $destinationsByNumber = [];
        $names = [];
        foreach ($this->rows('SELECT consec, tiporeg, fecha FROM almginventario WHERE tipomov = 1 AND fecha BETWEEN ? AND ? ORDER BY consec ASC', [$criteria->dateFrom, $criteria->dateTo]) as $entry) {
            $number = TraceFormat::number($entry['consec']);
            $lines = $this->rows('SELECT DISTINCT solicitud, SUM(valortotal) AS total FROM almginventario_det WHERE codigo = ? AND tipomov = 1 AND tiporeg = ?', [$number, (string) $entry['tiporeg']])[0] ?? null;
            $rp = $lines === null || $lines['solicitud'] === null ? null : TraceFormat::number($lines['solicitud']);
            $entries[] = [
                'number' => $number,
                'register_type' => (string) $entry['tiporeg'],
                'date' => (string) $entry['fecha'],
                'amount' => (float) ($lines['total'] ?? 0),
                'rp' => $rp,
            ];
            $destinationsByNumber[$number] ??= [];
            array_push($destinationsByNumber[$number], ...$this->destinations($rp, $criteria, $names));
        }

        return array_map(fn (array $entry): WarehouseEntryTrace => new WarehouseEntryTrace(
            $entry['number'],
            $entry['register_type'],
            $entry['date'],
            $entry['amount'],
            $entry['rp'],
            $destinationsByNumber[$entry['number']],
        ), $entries);
    }

    /**
     * The budget lines of the filings of an RP dated in the period; none
     * for an entry with no RP (the legacy query failed on it).
     *
     * @param  array<string, string>  $names  the purchase destination names read so far, by code
     * @return list<WarehouseEntryDestination>
     */
    private function destinations(?string $rp, WarehouseTraceabilityCriteria $criteria, array &$names): array
    {
        if ($rp === null) {
            return [];
        }

        $destinations = [];
        foreach ($this->rows('SELECT id FROM ccpetdc WHERE consvigencia = ? AND fecha BETWEEN ? AND ?', [$rp, $criteria->dateFrom, $criteria->dateTo]) as $filing) {
            $filingId = TraceFormat::number($filing['id']);
            foreach ($this->rows('SELECT cuenta, destino_compra FROM ccpetdc_detalle WHERE consvigencia = ?', [$filingId]) as $line) {
                $code = (string) $line['destino_compra'];
                $names[$code] ??= (string) ($this->rows('SELECT nombre FROM almdestinocompra WHERE codigo = ?', [$code])[0]['nombre'] ?? '');
                $destinations[] = new WarehouseEntryDestination($filingId, (string) $line['cuenta'], $names[$code]);
            }
        }

        return $destinations;
    }


    /**
     * A query's rows. The legacy page ignored a failed query (a missing table
     * on an entity without warehouse) and went on with no rows, and so does
     * this.
     *
     * @param  list<string|null>  $parameters
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $parameters): array
    {
        try {
            return Query::select($this->entity, $sql, $parameters);
        } catch (RuntimeException) {
            return [];
        }
    }
}
