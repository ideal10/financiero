<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Modules\Almacen\Inventario\EntradasPorRp;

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
 *    document year is the first day's, by number, and after them its
 *    purchases in the perpetual inventory, not counting the reversed ones.
 *
 * The legacy quirks are kept; each has its own test (see
 * docs/es/contabilidad/trazabilidad-almacen.md): the payment orders are taken whatever
 * their status, the entries whatever their status or date, `codmov` is
 * compared as a number, and two filings of the same RP each print the orders
 * and entries of that RP once per filing of the RP in the report.
 */
final readonly class TrazaRadicadoCalculator
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<TrazaRadicado>
     */
    public function calculate(TrazabilidadAlmacenCriteria $criteria): array
    {
        $filings = [];
        foreach ($this->rows($this->db->table('ccpetdc')->select('id', 'fecha')->whereBetween('fecha', [$criteria->dateFrom, $criteria->dateTo])->where('estado', 'S')->orderBy('id')) as $filing) {
            $lines = $this->rows(
                $this->db->table('ccpetdc_detalle')
                    ->selectRaw('SUM(valor) AS total')
                    ->addSelect('idrp')
                    ->where('consvigencia', (string) $filing['id'])
                    ->where('destino_compra', '01'),
            )[0] ?? null;
            if ($lines === null || $lines['total'] === null) {
                continue;
            }
            $filings[] = [
                'id' => TrazaFormat::number($filing['id']),
                'date' => (string) $filing['fecha'],
                'rp' => TrazaFormat::number($lines['idrp']),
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
            $traces[] = new TrazaRadicado($filing['id'], $filing['date'], $rp, $filing['amount'], $orders, $ordersTotal, $entries, $entriesTotal, $repetitions[$rp]);
        }

        return $traces;
    }

    /**
     * The payment orders and the warehouse entries of an RP, each with its
     * total summed in the order listed, as the legacy page did.
     *
     * @return array{0: list<DocumentoTrazado>, 1: float, 2: list<DocumentoTrazado>, 3: float}
     */
    private function traceBudgetCommitment(string $rp, TrazabilidadAlmacenCriteria $criteria): array
    {
        $orders = [];
        $ordersTotal = 0.0;
        foreach ($this->rows($this->db->table('tesoordenpago')->select('id_orden', 'fecha', 'valorpagar')->where('id_rp', $rp)->whereBetween('fecha', [$criteria->dateFrom, $criteria->dateTo])->orderBy('fecha')) as $order) {
            $ordersTotal += (float) $order['valorpagar'];
            $orders[] = new DocumentoTrazado(TrazaFormat::number($order['id_orden']), (string) $order['fecha'], (float) $order['valorpagar']);
        }

        $entries = [];
        $entriesTotal = 0.0;
        $query = $this->db->table('almginventario')
            ->select('consec', 'fecha', 'valortotal')
            ->whereRaw('codmov = CAST(? AS SIGNED)', [$rp])
            ->where('vigenciadoc', $criteria->fiscalYear())
            ->where('tipomov', 1)
            ->where(function (Builder $query): void {
                foreach (['01', '02', '03', '04', '05', '06'] as $registerType) {
                    $query->orWhere('tiporeg', $registerType);
                }
            })
            ->orderBy('consec');
        foreach ($this->rows($query) as $entry) {
            $entriesTotal += (float) $entry['valortotal'];
            $entries[] = new DocumentoTrazado(TrazaFormat::number($entry['consec']), (string) $entry['fecha'], (float) $entry['valortotal']);
        }

        try {
            $purchases = (new EntradasPorRp($this->db))->documentos((int) $rp, (int) $criteria->fiscalYear());
        } catch (QueryException) {
            $purchases = [];
        }
        foreach ($purchases as $purchase) {
            $entriesTotal += $purchase['costo'];
            $entries[] = new DocumentoTrazado((string) $purchase['numero'], $purchase['fecha'], $purchase['costo']);
        }

        return [$orders, $ordersTotal, $entries, $entriesTotal];
    }


    /**
     * A query's rows. The legacy page ignored a failed query (a missing table
     * on an entity without warehouse) and went on with no rows, and so does
     * this.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        try {
            return $query->get()->map(fn (object $row): array => (array) $row)->all();
        } catch (QueryException) {
            return [];
        }
    }
}
