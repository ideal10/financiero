<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Illuminate\Database\Connection;

/**
 * Searches the CDP requests, as the getSearch action of
 * planeacion/solicitudCdp/controllers/cdp_controller.php did.
 *
 * Kept quirks, each with a test:
 * - only the user's fiscal year is listed, newest number first;
 * - the text matches any part of the purpose, the number the whole number;
 * - a request whose area does not exist is not listed (the area may be
 *   inactive).
 *
 * Deliberate differences, each with a test:
 * - the date range applies: the legacy screen showed it and never sent it;
 * - each row carries its value (the sum of its lines) and the number of
 *   the active CDP made from it. The legacy "Ver CDP" button looked the CDP up by
 *   the request's number instead of its id, so it opened another request's
 *   CDP or none.
 */
final readonly class BusquedaSolicitudCdpQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{rows: list<SolicitudCdpEncontrada>, total: int}
     */
    public function search(BusquedaSolicitudCdpFilters $filters): array
    {
        $query = $this->db->table('plan_solicitud_cdp as ps')
            ->join('planacareas as a', 'ps.id_area_solicitante', '=', 'a.codarea')
            ->where('ps.vigencia', $filters->fiscalYear);
        if ($filters->text !== '') {
            $query->where('ps.objeto', 'like', '%'.$filters->text.'%');
        }
        if ($filters->number !== '') {
            $query->where('ps.consecutivo', (int) $filters->number);
        }
        if ($filters->status !== '') {
            $query->where('ps.estado', $filters->status);
        }
        if ($filters->dateFrom !== null) {
            $query->where('ps.fecha_solicitud', '>=', $filters->dateFrom);
        }
        if ($filters->dateTo !== null) {
            $query->where('ps.fecha_solicitud', '<=', $filters->dateTo);
        }

        $total = (clone $query)->count();
        $query->select('ps.id', 'ps.vigencia', 'ps.consecutivo', 'ps.fecha_solicitud', 'ps.fecha_vencimiento', 'a.nombrearea as nombre_area', 'ps.objeto', 'ps.estado')
            ->selectSub(fn ($sub) => $sub->from('plan_solicitud_cdp_det')->selectRaw('COALESCE(SUM(valor), 0)')->whereColumn('id_solicitud_cdp', 'ps.id'), 'valor')
            ->selectSub(fn ($sub) => $sub->from('ccpet_solicitud_cdp as cs')
                ->join('ccpetcdp as c', function ($join): void {
                    $join->on('c.consvigencia', '=', 'cs.consecutivo')->on('c.vigencia', '=', 'cs.vigencia')->where('c.tipo_mov', '=', '201')->where('c.estado', '!=', 'N');
                })
                ->select('cs.consecutivo')->whereColumn('cs.id_solicitud_cdp', 'ps.id')->orderByDesc('cs.id')->limit(1), 'cdp')
            ->orderByDesc('ps.consecutivo');
        if ($filters->perPage !== null) {
            $query->offset(($filters->page - 1) * $filters->perPage)->limit($filters->perPage);
        }

        return [
            'rows' => $query->get()->map(fn ($row): SolicitudCdpEncontrada => SolicitudCdpEncontrada::fromRow((array) $row))->values()->all(),
            'total' => $total,
        ];
    }
}
