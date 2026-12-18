<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The RP search of ccp-rrp-buscar.php (selectSearch() of
 * presupuesto_ccpet/models/RegistroPresupuestalModel.php).
 *
 * Kept quirks, each with a test:
 * - only 201 headers, of every year, ordered by number, newest first;
 * - the text matches part of the CDP number or of the purpose, and the
 *   number filter any part of the RP number;
 * - the name is the company name, else the four names joined by single
 *   spaces, empty ones included, as the legacy CONCAT built it.
 *
 * Deliberate differences, each with a test: the text is one condition (the
 * legacy OR escaped the type, date, third-party, state and number filters,
 * so reversals and other years showed up); the third party is matched on
 * its document and names joined by spaces (the legacy CONCAT glued them, so
 * "JUAN PEREZ" found nobody); an RP whose third party is not in `terceros`
 * is listed (the legacy INNER JOIN hid it); and the total counts every row
 * (the legacy screen showed the rows of the page).
 */
final readonly class BusquedaRpQuery
{
    /** The legacy name: the company name, else CONCAT of the names (NULL when one is NULL). */
    private const string NAME = "CASE WHEN tr.razonsocial IS NULL OR tr.razonsocial = ''
            THEN CONCAT(tr.nombre1, ' ', tr.nombre2, ' ', tr.apellido1, ' ', tr.apellido2)
            ELSE tr.razonsocial END";

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{rows: list<RpEncontrado>, total: int}
     */
    public function search(BusquedaRpFilters $filters): array
    {
        $total = $this->filtered($filters)->count();
        $query = $this->filtered($filters)
            ->select(['cp.vigencia', 'cp.consvigencia', 'cp.idcdp', 'cp.fecha', 'cp.tercero', 'cp.valor', 'cp.estado', 'cp.detalle'])
            ->selectRaw(self::NAME.' AS nombre')
            ->orderByDesc('cp.consvigencia')
            ->orderByDesc('cp.vigencia');
        if ($filters->perPage !== null) {
            $query->forPage($filters->page, $filters->perPage);
        }

        $rows = array_map(fn (object $row): RpEncontrado => new RpEncontrado(
            (string) $row->vigencia,
            (int) $row->consvigencia,
            (int) $row->idcdp,
            date('d/m/Y', (int) strtotime((string) $row->fecha)),
            (string) $row->tercero,
            (string) $row->nombre,
            round((float) $row->valor, 2),
            (string) $row->estado,
            (string) $row->detalle,
        ), $query->get()->all());

        return ['rows' => $rows, 'total' => $total];
    }


    private function filtered(BusquedaRpFilters $filters): Builder
    {
        $query = $this->db->table('ccpetrp as cp')
            ->leftJoin('terceros as tr', 'tr.cedulanit', '=', 'cp.tercero')
            ->where('cp.tipo_mov', '201');
        if ($filters->dateFrom !== null && $filters->dateTo !== null) {
            $query->whereBetween('cp.fecha', [$filters->dateFrom, $filters->dateTo]);
        }
        if ($filters->text !== '') {
            $text = '%'.$filters->text.'%';
            $query->where(fn (Builder $where) => $where->where('cp.idcdp', 'like', $text)->orWhere('cp.detalle', 'like', $text));
        }
        if ($filters->thirdParty !== '') {
            $query->whereRaw(
                "CONCAT_WS(' ', cp.tercero, NULLIF(TRIM(tr.nombre1), ''), NULLIF(TRIM(tr.nombre2), ''), NULLIF(TRIM(tr.apellido1), ''), NULLIF(TRIM(tr.apellido2), ''), NULLIF(TRIM(tr.razonsocial), '')) LIKE ?",
                ['%'.$filters->thirdParty.'%'],
            );
        }
        if ($filters->status !== '') {
            $query->where('cp.estado', $filters->status);
        }
        if ($filters->number !== '') {
            $query->where('cp.consvigencia', 'like', '%'.$filters->number.'%');
        }

        return $query;
    }
}
