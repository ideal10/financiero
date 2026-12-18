<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The balance a CDP request may still ask for on a budget line, as
 * saldoRubroGastoCcpet() (Librerias/core/Helpers.php) computed it for the
 * request screen: initial appropriation + additions − reductions + credits −
 * counter-credits − the CDPs issued (201) net of their reversals (4xx) − the
 * pending requests (state S) that have no active CDP yet.
 *
 * Kept quirks, each with a test:
 * - an operating line's components only count rows whose CPC column is not
 *   NULL (the screen sent CPC '%', so each query had `LIKE '%'`); an
 *   investment line's modifications only do so when `configbasica.area` is
 *   not 'S';
 * - the requesting area is not filtered: the function built its criterion
 *   and never used it;
 * - an operating line's modifications only count rows with an empty project,
 *   indicator and goal, an investment line's rows with an empty account and
 *   the goal exactly as given; its initial appropriation and CDPs take every
 *   goal starting with it;
 * - each component is rounded to 2 decimals before they are added up, and
 *   the result is rounded again.
 *
 * Deliberate difference: when editing a request, its own lines are left out
 * of the pending requests ($excludingRequest), so they can be kept or
 * changed without counting twice.
 */
final readonly class SaldoSolicitudQuery
{
    public function __construct(private Connection $db)
    {
    }

    public function balance(LineaSolicitud $line, string $fiscalYear, ?int $excludingRequest = null): float
    {
        $cpcNotNull = ! $line->isInvestment() || $this->areaSetting() !== 'S';

        if ($line->isInvestment()) {
            $amounts = $this->db->table('ccpproyectospresupuesto as p')
                ->join('ccpproyectospresupuesto_presupuesto as pp', 'p.id', '=', 'pp.codproyecto')
                ->where('p.codigo', $line->project)
                ->where('pp.id_fuente', $line->source)
                ->where('pp.indicador_producto', $line->program)
                ->where('p.vigencia', $fiscalYear)
                ->where('pp.vigencia_gasto', $line->expenseValidity)
                ->where('p.idunidadej', $line->budgetSection)
                ->where('pp.metas', 'like', $line->goal.'%')
                ->selectRaw('SUM(pp.valorcsf) AS csf, SUM(pp.valorssf) AS ssf')
                ->first();
            $initial = (float) ($line->paymentMethod === 'CSF' ? $amounts?->csf : $amounts?->ssf);
            $cdpLines = $this->db->table('ccpetcdp_detalle')
                ->where('bpim', $line->project)
                ->where('fuente', $line->source)
                ->where('indicador_producto', $line->program)
                ->where('vigencia', $fiscalYear)
                ->where('codigo_vigenciag', $line->expenseValidity)
                ->where('medio_pago', $line->paymentMethod)
                ->where('seccion_presupuestal', $line->budgetSection)
                ->where('meta', 'like', $line->goal.'%');
        } else {
            $initial = $this->sum($this->db->table('ccpetinicialgastosfun')
                ->where('cuenta', $line->account)
                ->where('fuente', $line->source)
                ->where('vigencia', $fiscalYear)
                ->where('seccion_presupuestal', $line->budgetSection)
                ->where('medio_pago', $line->paymentMethod)
                ->where('vigencia_gasto', $line->expenseValidity)
                ->whereNotNull('producto_servicio'));
            $cdpLines = $this->db->table('ccpetcdp_detalle')
                ->where('cuenta', $line->account)
                ->where('fuente', $line->source)
                ->where('vigencia', $fiscalYear)
                ->where('seccion_presupuestal', $line->budgetSection)
                ->where('medio_pago', $line->paymentMethod)
                ->where('codigo_vigenciag', $line->expenseValidity)
                ->whereNotNull('productoservicio');
        }

        $cdps = $this->sum((clone $cdpLines)->where('tipo_mov', '201'))
            - $this->sum((clone $cdpLines)->where('tipo_mov', 'like', '4%'))
            + $this->pendingRequests($line, $fiscalYear, $excludingRequest);

        $additions = $this->sum($this->modification('ccpet_adiciones', $line, $fiscalYear, $cpcNotNull ? 'clasificador' : null));
        $reductions = $this->sum($this->modification('ccpet_reducciones', $line, $fiscalYear, $cpcNotNull ? 'producto_servicio' : null));
        $credits = $this->sum($this->modification('ccpet_traslados', $line, $fiscalYear, $cpcNotNull ? 'producto_servicio' : null)->where('tipo', 'C'));
        $counterCredits = $this->sum($this->modification('ccpet_traslados', $line, $fiscalYear, $cpcNotNull ? 'producto_servicio' : null)->where('tipo', 'R'));

        return round(
            round($initial, 2) + round($additions, 2) - round($reductions, 2)
            + round($credits, 2) - round($counterCredits, 2) - round($cdps, 2),
            2,
        );
    }

    /**
     * The sources an operating line may take on its account, budget
     * section, payment method and expense validity: those found in the
     * account's initial appropriation, additions or credits of the fiscal
     * year that still have a balance, with it.
     *
     * @return list<array{code: string, balance: float}>
     */
    public function sourcesWithBalance(LineaSolicitud $line, string $fiscalYear, ?int $excludingRequest = null): array
    {
        $candidates = fn (string $table, string $validity, string $section = 'seccion_presupuestal'): Builder => $this->db->table($table)
            ->select('fuente')
            ->where('cuenta', $line->account)
            ->where('vigencia', $fiscalYear)
            ->where($section, $line->budgetSection)
            ->where('medio_pago', $line->paymentMethod)
            ->where($validity, $line->expenseValidity);

        $sources = $candidates('ccpetinicialgastosfun', 'vigencia_gasto')
            ->union($candidates('ccpet_adiciones', 'codigo_vigenciag'))
            ->union($candidates('ccpet_traslados', 'codigo_vigenciag')->where('tipo', 'C'))
            ->pluck('fuente')
            ->map(static fn ($source): string => trim((string) $source))
            ->filter(static fn (string $source): bool => $source !== '')
            ->unique()
            ->sort()
            ->values();

        $found = [];
        foreach ($sources as $source) {
            $balance = $this->balance($line->withSource($source), $fiscalYear, $excludingRequest);
            if ($balance > 0) {
                $found[] = ['code' => $source, 'balance' => $balance];
            }
        }

        return $found;
    }

    /**
     * What the pending requests without an active CDP ask for on the line,
     * as valorSolicitudesCdpPendientes() summed it.
     */
    private function pendingRequests(LineaSolicitud $line, string $fiscalYear, ?int $excludingRequest): float
    {
        $query = $this->db->table('plan_solicitud_cdp_det as det')
            ->join('plan_solicitud_cdp as cab', 'det.id_solicitud_cdp', '=', 'cab.id')
            ->where('det.fuente', $line->source)
            ->where('cab.vigencia', $fiscalYear)
            ->where('det.id_vig_gasto', $line->expenseValidity)
            ->where('det.medio_pago', $line->paymentMethod)
            ->where('det.dependencia', $line->budgetSection)
            ->where('cab.estado', 'S')
            ->whereNotExists(function (Builder $cdp): void {
                $cdp->selectRaw('1')
                    ->from('ccpet_solicitud_cdp as cs')
                    ->join('ccpetcdp as c', function ($join): void {
                        $join->on('c.consvigencia', '=', 'cs.consecutivo')->on('c.vigencia', '=', 'cs.vigencia')->where('c.tipo_mov', '=', '201');
                    })
                    ->whereColumn('cs.id_solicitud_cdp', 'cab.id')
                    ->whereColumn('cs.vigencia', 'cab.vigencia')
                    ->where('c.estado', '!=', 'N');
            });
        if ($excludingRequest !== null) {
            $query->where('cab.id', '!=', $excludingRequest);
        }

        if ($line->isInvestment()) {
            $query->join('ccpproyectospresupuesto as bp', 'det.id_bpin', '=', 'bp.id')
                ->where('bp.codigo', $line->project)
                ->where('bp.vigencia', $fiscalYear)
                ->where('det.indicador', $line->program)
                ->whereRaw("IF(det.meta IS NULL OR TRIM(det.meta) = '' OR TRIM(det.meta) = '0', '', TRIM(det.meta)) = ?", [$line->goal]);
        } else {
            $query->where('det.cuenta', $line->account);
        }

        return (float) $query->sum('det.valor');
    }

    private function modification(string $table, LineaSolicitud $line, string $fiscalYear, ?string $cpcColumn): Builder
    {
        $query = $this->db->table($table)
            ->where('cuenta', $line->isInvestment() ? '' : $line->account)
            ->where('fuente', $line->source)
            ->where('vigencia', $fiscalYear)
            ->where('seccion_presupuestal', $line->budgetSection)
            ->where('codigo_vigenciag', $line->expenseValidity)
            ->where('medio_pago', $line->paymentMethod)
            ->where('programatico', $line->program)
            ->where('bpim', $line->project)
            ->where('meta', $line->goal);

        return $cpcColumn === null ? $query : $query->whereNotNull($cpcColumn);
    }

    /** `configbasica.area` of the active configuration ('S' when the entity budgets by area). */
    private function areaSetting(): string
    {
        return (string) ($this->db->table('configbasica')->where('estado', 'S')->value('area') ?? '');
    }

    private function sum(Builder $query): float
    {
        return (float) $query->sum('valor');
    }
}
