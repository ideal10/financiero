<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The search of ccp-registroContratoBuscar.php (get_data_search() of
 * presupuesto_ccpet/registroContrato/models/registro_models.php).
 *
 * Kept quirks, each with a test:
 * - registrations of every year and state, newest id first;
 * - the number and the contract match their start, the CDP its whole
 *   number;
 * - an addition shows the number of its principal registration;
 * - the act number is the one kept in the CDP's request.
 *
 * Deliberate differences, each with a test: a registration whose third
 * party is not in `terceros`, or has a NULL name, is listed (the legacy
 * CONCAT turned NULL and hid it) and the third party is matched on its
 * document and names joined by spaces (they were glued); the purpose and
 * the SECOP code match any part (the legacy LIKE had no wildcards, so only
 * the whole text found them); and the name is read by the exact document
 * (the legacy lookup took the first document starting with it).
 */
final readonly class BusquedaRegistroContratoQuery
{
    /** The legacy name: the company name, else the four names. */
    private const string NAME = "CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2)
            ELSE t.razonsocial END";

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{rows: list<RegistroContratoEncontrado>, total: int}
     */
    public function search(BusquedaRegistroContratoFilters $filters): array
    {
        $total = $this->filtered($filters)->count();
        $query = $this->filtered($filters)
            ->leftJoin('ccp_registro_contrato_adiciones as ad', function ($join): void {
                $join->on('ad.registro_id', '=', 'cab.id')->where('ad.estado', '=', 'S');
            })
            ->leftJoin('ccp_registro_contrato as prin', 'prin.id', '=', 'ad.registro_id_principal')
            ->leftJoin('ccpet_solicitud_cdp as sol', function ($join): void {
                $join->on('sol.consecutivo', '=', 'cab.cdp')->on('sol.vigencia', '=', 'cab.vigencia');
            })
            ->leftJoin('plan_solicitud_cdp as psol', 'psol.id', '=', 'sol.id_solicitud_cdp')
            ->select(
                'cab.id',
                'cab.vigencia',
                'cab.codigo',
                'cab.fecha',
                'cab.cdp',
                'cab.contrato',
                'cab.secop_codigo',
                'cab.tercero',
                'cab.objeto',
                'cab.valor',
                'cab.estado',
                'prin.codigo as codigo_principal',
                'psol.numero_acto'
            )
            ->selectRaw(self::NAME.' AS nombre')
            ->orderByDesc('cab.id');
        if ($filters->perPage !== null) {
            $query->forPage($filters->page, $filters->perPage);
        }

        $rows = array_map(static fn (object $row): RegistroContratoEncontrado => new RegistroContratoEncontrado(
            (int) $row->id,
            (string) $row->vigencia,
            (int) $row->codigo,
            $row->codigo_principal === null ? '' : (string) $row->codigo_principal,
            date('d/m/Y', (int) strtotime((string) $row->fecha)),
            (int) $row->cdp,
            (string) $row->contrato,
            empty($row->numero_acto) ? '' : (string) $row->numero_acto,
            (string) ($row->secop_codigo ?? ''),
            (string) $row->tercero,
            (string) preg_replace('/\s+/', ' ', trim((string) ($row->nombre ?? ''))),
            (string) $row->objeto,
            round((float) $row->valor, 2),
            (string) $row->estado,
        ), $query->get()->all());

        return ['rows' => $rows, 'total' => $total];
    }

    private function filtered(BusquedaRegistroContratoFilters $filters): Builder
    {
        $query = $this->db->table('ccp_registro_contrato as cab')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'cab.tercero');
        if ($filters->number !== '') {
            $query->where('cab.codigo', 'like', $filters->number.'%');
        }
        if ($filters->contract !== '') {
            $query->where('cab.contrato', 'like', $filters->contract.'%');
        }
        if ($filters->cdp !== 0) {
            $query->where('cab.cdp', $filters->cdp);
        }
        if ($filters->secopCode !== '') {
            $query->where('cab.secop_codigo', 'like', '%'.$filters->secopCode.'%');
        }
        if ($filters->purpose !== '') {
            $query->where('cab.objeto', 'like', '%'.$filters->purpose.'%');
        }
        if ($filters->thirdParty !== '') {
            $query->whereRaw(
                "CONCAT_WS(' ', cab.tercero, NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), ''), NULLIF(TRIM(t.razonsocial), '')) LIKE ?",
                ['%'.$filters->thirdParty.'%'],
            );
        }
        if ($filters->dateFrom !== null && $filters->dateTo !== null) {
            $query->whereBetween('cab.fecha', [$filters->dateFrom, $filters->dateTo]);
        }
        if ($filters->isAddition !== null) {
            $query->where('cab.es_adicion', $filters->isAddition ? 1 : 0);
        }

        return $query;
    }
}
