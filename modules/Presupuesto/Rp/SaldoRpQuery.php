<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The balance of a budget registration (RP) not yet obliged, as
 * generaSaldoRPccpet() (the whole RP) and generaSaldoRPxcuentaccpet() (one
 * line) in validaciones.inc computed it: the RP (201) − its obligations
 * (`tesoordenpago` 201) − its payroll (`hum_nom_cdp_rp`) + the obligations'
 * reversals (401, 402) − the RP's reversals (4xx), all dated in the RP's
 * fiscal year.
 *
 * Kept quirks, each with a test:
 * - the whole RP leaves out obligations in state R and adds back only
 *   reversal details of the reversal's own movement, while a line counts
 *   obligations in state R and adds back every detail of the reversed
 *   obligation (both net to zero, since an obligation's reversal has no
 *   detail of its own);
 * - a line subtracts the payroll of the whole RP, not its own share;
 * - a line's reversals are the RP's 401 and 402 lines under any 401 or 402
 *   header (a 402 line under a lone 401 header counts, and a line counts
 *   twice when the RP has both headers), while the whole RP counts a
 *   reversal line only under the header of its own movement;
 * - a line is matched on account, source, CPC, program, project, expense
 *   validity, budget section and expense type, not on the payment method;
 *   its sectoral detail and goal also match a stored value MySQL reads as
 *   0 (an empty one, or one that does not start with a digit);
 * - lines with a value of 0 or less are left out of the RP and its
 *   reversals, and an RP whose lines all match nothing has no payroll or
 *   obligations either.
 *
 * Unlike the legacy function, a line's balance is rounded to 2 decimals.
 */
final readonly class SaldoRpQuery
{
    public function __construct(private Connection $db)
    {
    }

    public function balance(int $number, string $fiscalYear): float
    {
        $registered = $this->sum($this->rpLines($number, $fiscalYear, ['201'])->where('rd.valor', '>', 0), 'rd.valor');
        $obliged = $this->sum(
            $this->obligations($number, $fiscalYear, ['201'], sameMovement: true)->whereNotIn('t.estado', ['R', 'N']),
            'td.valor',
        );
        $reversedObligations = $this->sum($this->obligations($number, $fiscalYear, ['401', '402'], sameMovement: true), 'td.valor');
        $reversed = $this->sum($this->rpLines($number, $fiscalYear, ['401', '402'])->where('rd.valor', '>', 0), 'rd.valor');

        return round($registered - ($obliged + $this->payroll($number, $fiscalYear)) + $reversedObligations - $reversed, 2);
    }

    public function lineBalance(int $number, string $fiscalYear, LineaRp $line): float
    {
        $registered = $this->matching($this->rpLines($number, $fiscalYear, ['201']), 'rd', 'cuenta', $line)
            ->where('rd.valor', '>', 0)
            ->selectRaw('COUNT(*) AS n, IFNULL(SUM(rd.valor), 0) AS total')
            ->first();

        $obliged = 0.0;
        $payroll = 0.0;
        if ((int) $registered->n > 0) {
            $obliged = $this->sum(
                $this->matching($this->obligations($number, $fiscalYear, ['201'], sameMovement: false), 'td', 'cuentap', $line)
                    ->where('t.estado', '!=', 'N'),
                'td.valor',
            );
            $payroll = $this->payroll($number, $fiscalYear);
        }
        $reversedObligations = $this->sum(
            $this->matching($this->obligations($number, $fiscalYear, ['401', '402'], sameMovement: false), 'td', 'cuentap', $line),
            'td.valor',
        );
        $reversed = $this->sum(
            $this->matching($this->rpLines($number, $fiscalYear, ['401', '402'], sameMovement: false), 'rd', 'cuenta', $line)->where('rd.valor', '>', 0),
            'rd.valor',
        );

        return round((float) $registered->total - ($obliged + $payroll) + $reversedObligations - $reversed, 2);
    }

    /**
     * @param  list<string>  $movements
     * @param  bool  $sameMovement  whether a line must carry its header's movement; when not, a
     *                              line of any of the movements counts once under each header
     */
    private function rpLines(int $number, string $fiscalYear, array $movements, bool $sameMovement = true): Builder
    {
        return $this->db->table('ccpetrp as r')
            ->join('ccpetrp_detalle as rd', function ($join) use ($sameMovement): void {
                $join->on('rd.consvigencia', '=', 'r.consvigencia')->on('rd.vigencia', '=', 'r.vigencia');
                if ($sameMovement) {
                    $join->on('rd.tipo_mov', '=', 'r.tipo_mov');
                }
            })
            ->whereIn('rd.tipo_mov', $movements)
            ->where('r.consvigencia', $number)
            ->where('r.vigencia', $fiscalYear)
            ->whereIn('r.tipo_mov', $movements)
            ->where('r.estado', '!=', 'N')
            ->whereBetween('r.fecha', self::year($fiscalYear));
    }

    /**
     * @param  list<string>  $movements
     * @param  bool  $sameMovement  whether a detail must carry the obligation's own movement
     */
    private function obligations(int $number, string $fiscalYear, array $movements, bool $sameMovement): Builder
    {
        return $this->db->table('tesoordenpago as t')
            ->join('tesoordenpago_det as td', function ($join) use ($sameMovement): void {
                $join->on('td.id_orden', '=', 't.id_orden');
                if ($sameMovement) {
                    $join->on('td.tipo_mov', '=', 't.tipo_mov');
                }
            })
            ->where('t.id_rp', $number)
            ->where('t.vigencia', $fiscalYear)
            ->whereIn('t.tipo_mov', $movements)
            ->whereBetween('t.fecha', self::year($fiscalYear));
    }

    private function payroll(int $number, string $fiscalYear): float
    {
        return $this->sum(
            $this->db->table('humnom_presupuestal as hnp')
                ->join('hum_nom_cdp_rp as hnr', 'hnr.nomina', '=', 'hnp.id_nom')
                ->where('hnr.rp', $number)
                ->where('hnr.vigencia', $fiscalYear)
                ->whereNotIn('hnr.estado', ['N', 'R']),
            'hnp.valor',
        );
    }

    private function matching(Builder $query, string $alias, string $accountColumn, LineaRp $line): Builder
    {
        $query->where("{$alias}.{$accountColumn}", $line->account)
            ->where("{$alias}.fuente", $line->source)
            ->where("{$alias}.productoservicio", $line->productOrService)
            ->where("{$alias}.indicador_producto", $line->program)
            ->where("{$alias}.bpim", $line->project)
            ->where("{$alias}.codigo_vigenciag", $line->expenseValidity)
            ->where("{$alias}.seccion_presupuestal", $line->budgetSection)
            ->where("{$alias}.tipo_gasto", $line->expenseType)
            ->whereRaw("({$alias}.detalle_sectorial = ? OR {$alias}.detalle_sectorial = 0)", [$line->sectoralDetail])
            ->whereRaw("({$alias}.meta = ? OR {$alias}.meta = 0)", [$line->goal]);

        return $query;
    }

    private function sum(Builder $query, string $column): float
    {
        return (float) ($query->selectRaw("IFNULL(SUM({$column}), 0) AS total")->value('total') ?? 0);
    }

    /**
     * @return array{string, string}
     */
    private static function year(string $fiscalYear): array
    {
        return [$fiscalYear.'-01-01', $fiscalYear.'-12-31'];
    }
}
