<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Modules\Almacen\Inventario\EntradasPorRp;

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
 * After them come the purchases of the perpetual inventory in the period, not
 * counting the reversed ones, each with the budget lines of its own RP.
 *
 * The legacy quirks are kept; each has its own test (see
 * docs/es/contabilidad/trazabilidad-almacen.md): no status filter on the entries, the
 * filings or the lines; every purchase destination is listed, not only
 * stock; and the lines are matched to the entries by number only, so
 * entries of different register types with the same number each list the
 * lines of all of them.
 */
final readonly class TrazaEntradaAlmacenCalculator
{
    /** The register type of a purchase (`tiporeg`). */
    private const string PURCHASE = '01';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<TrazaEntradaAlmacen>
     */
    public function calculate(TrazabilidadAlmacenCriteria $criteria): array
    {
        $entries = [];
        $destinationsByNumber = [];
        $names = [];
        foreach ($this->rows($this->db->table('almginventario')->select('consec', 'tiporeg', 'fecha')->where('tipomov', 1)->whereBetween('fecha', [$criteria->dateFrom, $criteria->dateTo])->orderBy('consec')) as $entry) {
            $number = TrazaFormat::number($entry['consec']);
            $lines = $this->rows(
                $this->db->table('almginventario_det')
                    ->distinct()
                    ->select('solicitud')
                    ->selectRaw('SUM(valortotal) AS total')
                    ->where('codigo', $number)
                    ->where('tipomov', 1)
                    ->where('tiporeg', (string) $entry['tiporeg']),
            )[0] ?? null;
            $rp = $lines === null || $lines['solicitud'] === null ? null : TrazaFormat::number($lines['solicitud']);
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

        $purchases = [];
        foreach ($this->rows((new EntradasPorRp($this->db))->entre($criteria->dateFrom, $criteria->dateTo)) as $purchase) {
            $rp = $purchase['rp'] === null ? null : (string) $purchase['rp'];
            $purchases[] = new TrazaEntradaAlmacen((string) $purchase['numero'], self::PURCHASE, (string) $purchase['fecha'], (float) $purchase['costo'], $rp, $this->destinations($rp, $criteria, $names));
        }

        return [...array_map(fn (array $entry): TrazaEntradaAlmacen => new TrazaEntradaAlmacen(
            $entry['number'],
            $entry['register_type'],
            $entry['date'],
            $entry['amount'],
            $entry['rp'],
            $destinationsByNumber[$entry['number']],
        ), $entries), ...$purchases];
    }

    /**
     * The budget lines of the filings of an RP dated in the period; none
     * for an entry with no RP (the legacy query failed on it).
     *
     * @param  array<string, string>  $names  the purchase destination names read so far, by code
     * @return list<DestinoEntradaAlmacen>
     */
    private function destinations(?string $rp, TrazabilidadAlmacenCriteria $criteria, array &$names): array
    {
        if ($rp === null) {
            return [];
        }

        $destinations = [];
        foreach ($this->rows($this->db->table('ccpetdc')->select('id')->where('consvigencia', $rp)->whereBetween('fecha', [$criteria->dateFrom, $criteria->dateTo])) as $filing) {
            $filingId = TrazaFormat::number($filing['id']);
            foreach ($this->rows($this->db->table('ccpetdc_detalle')->select('cuenta', 'destino_compra')->where('consvigencia', $filingId)) as $line) {
                $code = (string) $line['destino_compra'];
                $names[$code] ??= (string) ($this->rows($this->db->table('almdestinocompra')->select('nombre')->where('codigo', $code))[0]['nombre'] ?? '');
                $destinations[] = new DestinoEntradaAlmacen($filingId, (string) $line['cuenta'], $names[$code]);
            }
        }

        return $destinations;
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
