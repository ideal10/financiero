<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

/**
 * The debits and credits of the active vouchers of the whole network, by
 * account cut to the digits of the report, as the legacy balance queries
 * grouped them. The rows come base by base, each in account order: the amounts
 * are added in that order, which the legacy roll-up depends on.
 */
final readonly class LectorMovimientos
{
    public function __construct(private RedContable $network)
    {
    }

    /**
     * `balance` is the database's own sum of debits less its sum of credits.
     *
     * @return iterable<array{account: string, debits: string, credits: string, balance: string}>
     */
    public function read(int $digits, FiltroMovimientos $filter): iterable
    {
        $account = "SUBSTR(det.cuenta, 1, {$digits})";
        $where = ['cab.tipo_comp = det.tipo_comp', 'det.numerotipo = cab.numerotipo', 'cab.estado = 1', '(det.valdebito > 0 OR det.valcredito > 0)'];
        $params = [];
        foreach ($filter->excludedTypes as $type) {
            $where[] = 'det.tipo_comp <> '.$type;
        }
        if ($filter->type !== null) {
            $where[] = 'det.tipo_comp = ?';
            $params[] = $filter->type;
        }
        if ($filter->from !== null) {
            $where[] = 'cab.fecha BETWEEN ? AND ?';
            array_push($params, $filter->from, $filter->to);
        }
        foreach ($filter->excludedCostCenters as $costCenter) {
            $where[] = 'det.centrocosto <> ?';
            $params[] = $costCenter;
        }
        if ($filter->withCostCenter) {
            $where[] = "det.centrocosto LIKE '%%'";
        }
        if ($filter->withAccount) {
            $where[] = "det.cuenta != ''";
        }
        $where[] = "{$account} >= '1'";
        $where[] = "{$account} <= '9999999999999'";

        yield from $this->network->rows(
            "SELECT {$account} AS account, CAST(SUM(det.valdebito) AS CHAR) AS debits, CAST(SUM(det.valcredito) AS CHAR) AS credits,"
            .' CAST(SUM(det.valdebito) - SUM(det.valcredito) AS CHAR) AS balance'
            .' FROM comprobante_det det, comprobante_cab cab'
            .' WHERE '.implode(' AND ', $where)
            ." GROUP BY {$account} ORDER BY det.cuenta",
            $params,
        );
    }
}
