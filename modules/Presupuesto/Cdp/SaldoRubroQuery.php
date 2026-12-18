<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The available balance of a budget line, as saldoPorRubro()
 * (vue/presupuesto_ccp/funcionesccp.inc.php) computed it for the CDP básico
 * screen: initial appropriation + additions − reductions + credits −
 * counter-credits − the CDPs issued (201) net of their reversals (4xx).
 *
 * Kept quirks, each with a test:
 * - the initial appropriation of an investment line is the CSF or SSF
 *   column of `ccpproyectospresupuesto_presupuesto` by payment method;
 *   any other line reads `ccpetinicialgastosfun`;
 * - additions, reductions and transfers filter on `programatico` and
 *   `bpim` for every line, so an operating line only counts rows where
 *   both are empty (and an investment line rows where `cuenta` is, see
 *   SaldoRubroFilters);
 * - `area` is not filtered: the screen never sent it;
 * - each component is rounded to 2 decimals before they are added up, and
 *   the result is rounded again.
 */
final readonly class SaldoRubroQuery
{
    public function __construct(private Connection $db)
    {
    }

    public function balance(SaldoRubroFilters $filters): float
    {
        if ($filters->isInvestment()) {
            $initial = $this->investmentInitial($filters);
            $cdpLines = $this->db->table('ccpetcdp_detalle')
                ->where('bpim', $filters->project)
                ->where('fuente', $filters->source)
                ->where('indicador_producto', $filters->program)
                ->where('seccion_presupuestal', $filters->budgetSection)
                ->where('vigencia', $filters->fiscalYear)
                ->where('codigo_vigenciag', $filters->expenseValidity)
                ->where('medio_pago', $filters->paymentMethod);
        } else {
            $initial = $this->sum($this->db->table('ccpetinicialgastosfun')
                ->where('cuenta', $filters->account)
                ->where('fuente', $filters->source)
                ->where('vigencia', $filters->fiscalYear)
                ->where('seccion_presupuestal', $filters->budgetSection)
                ->where('medio_pago', $filters->paymentMethod)
                ->where('vigencia_gasto', $filters->expenseValidity));
            $cdpLines = $this->db->table('ccpetcdp_detalle')
                ->where('cuenta', $filters->account)
                ->where('fuente', $filters->source)
                ->where('vigencia', $filters->fiscalYear)
                ->where('seccion_presupuestal', $filters->budgetSection)
                ->where('codigo_vigenciag', $filters->expenseValidity)
                ->where('medio_pago', $filters->paymentMethod);
        }

        $issued = $this->sum((clone $cdpLines)->where('tipo_mov', '201'));
        $reversed = $this->sum((clone $cdpLines)->where('tipo_mov', 'like', '4%'));
        $cdps = $issued - $reversed;

        $additions = $this->sum($this->modification('ccpet_adiciones', $filters));
        $reductions = $this->sum($this->modification('ccpet_reducciones', $filters));
        $credits = $this->sum($this->modification('ccpet_traslados', $filters)->where('tipo', 'C'));
        $counterCredits = $this->sum($this->modification('ccpet_traslados', $filters)->where('tipo', 'R'));

        return round(
            round($initial, 2) + round($additions, 2) - round($reductions, 2)
            + round($credits, 2) - round($counterCredits, 2) - round($cdps, 2),
            2,
        );
    }

    private function investmentInitial(SaldoRubroFilters $filters): float
    {
        $column = $filters->paymentMethod === 'CSF' ? 'TB2.valorcsf' : 'TB2.valorssf';

        return $this->sum(
            $this->db->table('ccpproyectospresupuesto as TB1')
                ->join('ccpproyectospresupuesto_presupuesto as TB2', 'TB1.id', '=', 'TB2.codproyecto')
                ->where('TB1.codigo', $filters->project)
                ->where('TB1.idunidadej', $filters->budgetSection)
                ->where('TB2.id_fuente', $filters->source)
                ->where('TB2.indicador_producto', $filters->program)
                ->where('TB1.vigencia', $filters->fiscalYear)
                ->where('TB2.vigencia_gasto', $filters->expenseValidity),
            $column,
        );
    }

    private function modification(string $table, SaldoRubroFilters $filters): Builder
    {
        return $this->db->table($table)
            ->where('cuenta', $filters->account)
            ->where('fuente', $filters->source)
            ->where('vigencia', $filters->fiscalYear)
            ->where('seccion_presupuestal', $filters->budgetSection)
            ->where('codigo_vigenciag', $filters->expenseValidity)
            ->where('medio_pago', $filters->paymentMethod)
            ->where('programatico', $filters->program)
            ->where('bpim', $filters->project);
    }

    private function sum(Builder $query, string $column = 'valor'): float
    {
        return (float) ($query->sum($column) ?? 0);
    }
}
