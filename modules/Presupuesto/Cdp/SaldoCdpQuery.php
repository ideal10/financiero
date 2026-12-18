<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The balance of a CDP not yet committed by a registration (RP), as the
 * stored function `fx_ccpet_saldodisponibilidad` computes it (called by
 * generaSaldoCDPccpetBasico() in validaciones.inc): CDP movements (2xx)
 * − CDP reversals (4xx) − RP movements (2xx) + RP reversals (4xx), on or
 * before a date.
 *
 * Kept quirks, each with a test:
 * - every value is rounded to 2 decimals before it is summed, and each sum
 *   and the result are rounded to 2 decimals (the function's double(18,2));
 * - the classifiers of a line are compared with LIKE, unescaped: '%' (no
 *   line given) matches anything, '_' in a code matches any character and
 *   an empty classifier matches only empty values;
 * - movement types are told apart by their first digit only.
 */
final readonly class SaldoCdpQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $date  Y-m-d
     * @param  LineaCdp|null  $line  null for the balance of the whole CDP
     */
    public function balance(int $number, string $fiscalYear, string $date, ?LineaCdp $line = null): float
    {
        $issued = $this->cdp($number, $fiscalYear, $date, '2', $line);
        $reversed = $this->cdp($number, $fiscalYear, $date, '4', $line);
        $registered = $this->rp($number, $fiscalYear, $date, '2', $line);
        $unregistered = $this->rp($number, $fiscalYear, $date, '4', $line);

        return round($issued - $registered - $reversed + $unregistered, 2);
    }

    private function cdp(int $number, string $fiscalYear, string $date, string $movement, ?LineaCdp $line): float
    {
        $query = $this->db->table('ccpetcdp as p')
            ->join('ccpetcdp_detalle as pd', function ($join): void {
                $join->on('p.vigencia', '=', 'pd.vigencia')->on('p.consvigencia', '=', 'pd.consvigencia');
            })
            ->where('p.consvigencia', $number)
            ->where('p.vigencia', $fiscalYear);

        return $this->sum($query, $date, $movement, $line);
    }

    private function rp(int $number, string $fiscalYear, string $date, string $movement, ?LineaCdp $line): float
    {
        $query = $this->db->table('ccpetrp as p')
            ->join('ccpetrp_detalle as pd', function ($join): void {
                $join->on('p.vigencia', '=', 'pd.vigencia')->on('p.consvigencia', '=', 'pd.consvigencia');
            })
            ->where('p.idcdp', $number)
            ->where('p.vigenciacdp', $fiscalYear);

        return $this->sum($query, $date, $movement, $line);
    }

    private function sum(Builder $query, string $date, string $movement, ?LineaCdp $line): float
    {
        $query->whereRaw('SUBSTRING(p.tipo_mov, 1, 1) = ?', [$movement])
            ->whereRaw('SUBSTRING(pd.tipo_mov, 1, 1) = ?', [$movement])
            ->where('p.fecha', '<=', $date);

        $patterns = [
            'pd.cuenta' => $line?->account,
            'pd.fuente' => $line?->source,
            'pd.productoservicio' => $line?->productOrService,
            'pd.indicador_producto' => $line?->program,
            'pd.bpim' => $line?->project,
            'pd.seccion_presupuestal' => $line?->budgetSection,
            'pd.medio_pago' => $line?->paymentMethod,
            'pd.codigo_vigenciag' => $line?->expenseValidity,
            'pd.detalle_sectorial' => $line?->sectoralDetail,
        ];
        foreach ($patterns as $column => $pattern) {
            $query->where($column, 'like', $pattern ?? '%');
        }

        return round((float) ($query->selectRaw('IFNULL(SUM(ROUND(pd.valor, 2)), 0) AS total')->value('total') ?? 0), 2);
    }
}
