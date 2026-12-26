<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Searches the CDP requests, as the getSearch action of
 * planeacion/solicitudCdp/controllers/cdp_controller.php did.
 *
 * Kept quirks, each with a test:
 * - only the user's fiscal year is listed, newest number first;
 * - a request whose area does not exist is not listed (the area may be
 *   inactive).
 *
 * Deliberate differences, each with a test:
 * - the date range applies: the legacy screen showed it and never sent it;
 * - each row carries its value (the sum of its lines), the number of
 *   the active CDP made from it and its certificates. The legacy
 *   "Ver CDP" button looked the CDP up by the request's number instead of
 *   its id, so it opened another request's CDP or none;
 * - the text also finds the code or the name of its projects.
 */
final readonly class BusquedaSolicitudCdpQuery
{
    private const string VALUE = '(SELECT COALESCE(SUM(v.valor), 0) FROM plan_solicitud_cdp_det v WHERE v.id_solicitud_cdp = ps.id)';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{rows: list<SolicitudCdpEncontrada>, total: int}
     */
    public function search(SolicitudCdpSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('ps.estado', $search->status);
        }
        $total = (clone $query)->count();
        $query->select('ps.id', 'ps.vigencia', 'ps.consecutivo', 'ps.fecha_solicitud', 'ps.fecha_vencimiento', 'a.nombrearea as nombre_area', 'ps.objeto', 'ps.estado')
            ->selectRaw(self::VALUE.' as valor')
            ->selectSub(fn (Builder $sub) => $this->procurementCertificate($sub)->select('pa.codigo'), 'certificado_paa')
            ->selectSub(fn (Builder $sub) => $this->activeCdp($sub)->select('cs.consecutivo')->orderByDesc('cs.id')->limit(1), 'cdp')
            ->selectSub(fn (Builder $sub) => $this->certificates($sub)->selectRaw("GROUP_CONCAT(DISTINCT pc.consecutivo ORDER BY pc.consecutivo SEPARATOR ', ')"), 'certificados')
            ->orderByDesc('ps.consecutivo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => $query->get()->map(fn ($row): SolicitudCdpEncontrada => SolicitudCdpEncontrada::fromRow((array) $row))->values()->all(),
            'total' => $total,
        ];
    }

    /**
     * How many there are in each status and what they add up to, with the other filters.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(SolicitudCdpSearch $search): array
    {
        $totals = array_fill_keys(array_keys(SolicitudCdpSearch::STATUS_NAMES), ['count' => 0, 'amount' => 0.0]);
        $rows = $this->matching($search)->selectRaw('ps.estado, COUNT(*) AS total, SUM('.self::VALUE.') AS valor')->groupBy('ps.estado')->get();
        foreach ($rows as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->valor, 2)];
        }

        return $totals;
    }

    /** What the filters find, the status aside. */
    private function matching(SolicitudCdpSearch $search): Builder
    {
        $query = $this->db->table('plan_solicitud_cdp as ps')
            ->join('planacareas as a', 'ps.id_area_solicitante', '=', 'a.codarea')
            ->where('ps.vigencia', $search->fiscalYear);
        if ($search->number !== null) {
            return $query->where('ps.consecutivo', $search->number);
        }
        if ($search->text !== '') {
            $like = '%'.$search->text.'%';
            $query->where(static fn (Builder $text) => $text->where('ps.objeto', 'like', $like)
                ->orWhereExists(static fn (Builder $lines) => $lines->selectRaw('1')->from('plan_solicitud_cdp_det as d')
                    ->join('ccpproyectospresupuesto as p', 'p.id', '=', 'd.id_bpin')
                    ->whereColumn('d.id_solicitud_cdp', 'ps.id')
                    ->where(static fn (Builder $project) => $project->where('p.codigo', 'like', $like)->orWhere('p.nombre', 'like', $like))));
        }
        if ($search->cdp !== null) {
            $query->whereExists(fn (Builder $cdp) => $this->activeCdp($cdp)->selectRaw('1')->where('cs.consecutivo', $search->cdp));
        }
        if ($search->certificate !== null) {
            $query->whereExists(fn (Builder $certificate) => $this->certificates($certificate)->selectRaw('1')->where('pc.consecutivo', $search->certificate));
        }
        if ($search->procurementCertificate !== null) {
            $query->whereExists(fn (Builder $certificate) => $this->procurementCertificate($certificate)->selectRaw('1')->where('pa.codigo', $search->procurementCertificate));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND('.self::VALUE.', 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->area !== '') {
            $query->where('ps.id_area_solicitante', $search->area);
        }
        if ($search->budgetType !== '') {
            $query->where('ps.tipo_presupuesto', $search->budgetType);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $dates) => $dates->where('ps.fecha_solicitud', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $dates) => $dates->where('ps.fecha_solicitud', '<=', $search->dateTo));
        }

        return $query;
    }

    private function activeCdp(Builder $query): Builder
    {
        return $query->from('ccpet_solicitud_cdp as cs')
            ->join('ccpetcdp as c', static function ($join): void {
                $join->on('c.consvigencia', '=', 'cs.consecutivo')->on('c.vigencia', '=', 'cs.vigencia')->where('c.tipo_mov', '=', '201')->where('c.estado', '!=', 'N');
            })
            ->whereColumn('cs.id_solicitud_cdp', 'ps.id');
    }

    private function procurementCertificate(Builder $query): Builder
    {
        return $query->from('inve_certificado_paa as pa')->whereColumn('pa.id', 'ps.certificado_paa_id');
    }

    private function certificates(Builder $query): Builder
    {
        return $query->from('plan_solicitud_cdp_det as cd')
            ->join('contrasolicitudproyecto as pc', 'pc.codigo', '=', 'cd.certificado_id')
            ->whereColumn('cd.id_solicitud_cdp', 'ps.id');
    }
}
