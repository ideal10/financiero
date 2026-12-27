<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * La búsqueda de registros de contratos (reemplaza la de
 * ccp-registroContratoBuscar.php).
 *
 * Se conserva, cada cosa con su prueba:
 * - trae registros de todas las vigencias, del id más nuevo al más viejo;
 * - una adición muestra el consecutivo de su registro principal;
 * - el número del acto es el que guarda la solicitud del CDP.
 *
 * Diferencias deliberadas, cada una con su prueba:
 * - un registro cuyo tercero no está en `terceros`, o tiene un nombre NULL, sale
 *   en la lista (el CONCAT anterior lo ocultaba); el nombre se busca con sus
 *   partes separadas por espacios y se lee por el documento exacto;
 * - el consecutivo es exacto (antes, el inicio del número), y un solo texto
 *   busca en el objeto, el contrato, el código SECOP y el contratista;
 * - cada fila trae los RP vigentes de su CDP.
 */
final readonly class BusquedaRegistroContratoQuery
{
    private const string THIRD_PARTY = "CONCAT_WS(' ', cab.tercero, NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), ''), NULLIF(TRIM(t.razonsocial), ''))";

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{rows: list<RegistroContratoEncontrado>, total: int}
     */
    public function search(RegistroContratoSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('cab.estado', $search->status);
        }
        $total = (clone $query)->count();
        $query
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
            ->selectRaw(TerceroRecord::nameSql('t').' AS nombre')
            ->selectSub(fn (Builder $sub) => $this->activeRps($sub)->selectRaw("GROUP_CONCAT(DISTINCT r.consvigencia ORDER BY r.consvigencia SEPARATOR ', ')"), 'rps')
            ->orderByDesc('cab.id');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => $query->get()->map(static fn (object $row): RegistroContratoEncontrado => RegistroContratoEncontrado::fromRow((array) $row))->values()->all(),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(RegistroContratoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(RegistroContratoSearch::STATUS_NAMES), ['count' => 0, 'amount' => 0.0]);
        $rows = $this->matching($search)->selectRaw('cab.estado, COUNT(*) AS total, SUM(cab.valor) AS valor')->groupBy('cab.estado')->get();
        foreach ($rows as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->valor, 2)];
        }

        return $totals;
    }

    /** Lo que encuentran los filtros, sin mirar el estado. */
    private function matching(RegistroContratoSearch $search): Builder
    {
        $query = $this->db->table('ccp_registro_contrato as cab')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'cab.tercero');
        if ($search->number !== null) {
            return $query->where('cab.codigo', $search->number);
        }
        if ($search->text !== '') {
            $like = '%'.$search->text.'%';
            $query->where(static fn (Builder $text) => $text->where('cab.objeto', 'like', $like)
                ->orWhere('cab.contrato', 'like', $like)
                ->orWhere('cab.secop_codigo', 'like', $like)
                ->orWhereRaw(self::THIRD_PARTY.' LIKE ?', [$like]));
        }
        if ($search->cdp !== null) {
            $query->where('cab.cdp', $search->cdp);
        }
        if ($search->rp !== null) {
            $query->whereExists(fn (Builder $rp) => $this->activeRps($rp)->selectRaw('1')->where('r.consvigencia', $search->rp));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(cab.valor, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->additions !== '') {
            $query->where('cab.es_adicion', $search->additions === RegistroContratoSearch::ONLY_ADDITIONS ? 1 : 0);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $dates) => $dates->where('cab.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $dates) => $dates->where('cab.fecha', '<=', $search->dateTo));
        }

        return $query;
    }

    /** Los RP de su CDP que no están anulados ni reversados, como los lee la minuta. */
    private function activeRps(Builder $query): Builder
    {
        return $query->from('ccpetrp as r')
            ->whereColumn('r.idcdp', 'cab.cdp')
            ->whereColumn('r.vigencia', 'cab.vigencia')
            ->whereNotIn('r.estado', ['N', 'R']);
    }
}
