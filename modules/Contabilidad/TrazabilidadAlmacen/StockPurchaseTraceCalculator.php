<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

use App\Query;
use mysqli;
use RuntimeException;

/**
 * Builds Trazabilidad documentos radicados stock de almacén with the queries
 * of the legacy endpoint (`vue/cont-trazabilidadRadicados.php`, action
 * informeTrazabilidad), in its order:
 *
 * 1. the active filings (`ccpetdc`, estado S) dated in the period, by id;
 * 2. for each, the sum of its stock lines (`ccpetdc_detalle`, destino_compra
 *    01, linked by `consvigencia` = the filing's id) and the RP of one of
 *    them; a filing with no stock line is left out;
 * 3. for each RP, its payment orders (`tesoordenpago`) dated in the period,
 *    by date, and its warehouse entries (`almginventario`, tipomov 1 and
 *    tiporeg 01 to 06) whose document (`codmov`) is the RP and whose
 *    document year is the first day's, by number.
 *
 * The legacy quirks are kept; each has its own test (see
 * docs/es/trazabilidad-almacen.md): the payment orders are taken whatever
 * their status, the entries whatever their status or date, `codmov` is
 * compared as a number, and two filings of the same RP each print the orders
 * and entries of that RP once per filing of the RP in the report.
 */
final readonly class StockPurchaseTraceCalculator
{
    public function __construct(private mysqli $entity)
    {
    }

    /**
     * @return list<StockPurchaseTrace>
     */
    public function calculate(WarehouseTraceabilityCriteria $criteria): array
    {
        $filings = [];
        foreach ($this->rows("SELECT id, fecha FROM ccpetdc WHERE fecha BETWEEN ? AND ? AND estado = 'S' ORDER BY id ASC", [$criteria->dateFrom, $criteria->dateTo]) as $filing) {
            $lines = $this->rows("SELECT SUM(valor) AS total, idrp FROM ccpetdc_detalle WHERE consvigencia = ? AND destino_compra = '01'", [(string) $filing['id']])[0] ?? null;
            if ($lines === null || $lines['total'] === null) {
                continue;
            }
            $filings[] = [
                'id' => TraceFormat::number($filing['id']),
                'date' => (string) $filing['fecha'],
                'rp' => TraceFormat::number($lines['idrp']),
                'amount' => (float) $lines['total'],
            ];
        }

        $repetitions = array_count_values(array_column($filings, 'rp'));
        $traced = [];
        $traces = [];
        foreach ($filings as $filing) {
            $rp = $filing['rp'];
            $traced[$rp] ??= $this->traceBudgetCommitment($rp, $criteria);
            [$orders, $ordersTotal, $entries, $entriesTotal] = $traced[$rp];
            $traces[] = new StockPurchaseTrace($filing['id'], $filing['date'], $rp, $filing['amount'], $orders, $ordersTotal, $entries, $entriesTotal, $repetitions[$rp]);
        }

        return $traces;
    }

    /**
     * The payment orders and the warehouse entries of an RP, each with its
     * total summed in the order listed, as the legacy page did.
     *
     * @return array{0: list<TracedDocument>, 1: float, 2: list<TracedDocument>, 3: float}
     */
    private function traceBudgetCommitment(string $rp, WarehouseTraceabilityCriteria $criteria): array
    {
        $orders = [];
        $ordersTotal = 0.0;
        foreach ($this->rows('SELECT id_orden, fecha, valorpagar FROM tesoordenpago WHERE id_rp = ? AND fecha BETWEEN ? AND ? ORDER BY fecha ASC', [$rp, $criteria->dateFrom, $criteria->dateTo]) as $order) {
            $ordersTotal += (float) $order['valorpagar'];
            $orders[] = new TracedDocument(TraceFormat::number($order['id_orden']), (string) $order['fecha'], (float) $order['valorpagar']);
        }

        $entries = [];
        $entriesTotal = 0.0;
        $sql = "SELECT consec, fecha, valortotal FROM almginventario
                 WHERE codmov = CAST(? AS SIGNED) AND vigenciadoc = ? AND tipomov = 1
                   AND (tiporeg = '01' OR tiporeg = '02' OR tiporeg = '03' OR tiporeg = '04' OR tiporeg = '05' OR tiporeg = '06')
                 ORDER BY consec ASC";
        foreach ($this->rows($sql, [$rp, $criteria->fiscalYear()]) as $entry) {
            $entriesTotal += (float) $entry['valortotal'];
            $entries[] = new TracedDocument(TraceFormat::number($entry['consec']), (string) $entry['fecha'], (float) $entry['valortotal']);
        }

        return [$orders, $ordersTotal, $entries, $entriesTotal];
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
