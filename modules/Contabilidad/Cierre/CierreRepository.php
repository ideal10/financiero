<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Cierre;

use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * The vouchers of the closings: every one of a type, as the legacy searches
 * listed them. Type 13 therefore has the closing and the transfer of the
 * results and also the Cierre predial y bomberil. The value is what the lines
 * add up to, because these headers keep their totals in zero.
 */
final class CierreRepository
{
    public function __construct(private readonly Connection $db, private readonly int $type)
    {
    }

    /**
     * One page of the vouchers the search finds, highest number first.
     *
     * @return array{rows: list<array{id: int, date: string, concept: string, value: float, status: string}>, pagination: Pagination}
     */
    public function search(CierreSearch $search): array
    {
        $query = $this->found($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('cab.estado', $search->status);
        }
        $pagination = new Pagination($query->count(), $search->page, $search->perPage);
        if ($search->perPage !== null) {
            $query->offset($pagination->offset())->limit($search->perPage);
        }

        $rows = $query
            ->select('cab.numerotipo', 'cab.fecha', 'cab.concepto', 'cab.estado')
            ->selectRaw('ROUND(COALESCE(det.value, 0), 2) AS value')
            ->orderByDesc('cab.numerotipo')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->numerotipo,
                'date' => (string) $row->fecha,
                'concept' => (string) $row->concepto,
                'value' => (float) $row->value,
                'status' => (string) $row->estado,
            ])
            ->all();

        return ['rows' => array_values($rows), 'pagination' => $pagination];
    }

    /**
     * How many vouchers there are in each status and what they add up to,
     * with the other filters.
     *
     * @return array<array-key, array{count: int, amount: float}>
     */
    public function statusTotals(CierreSearch $search): array
    {
        $totals = array_fill_keys(array_keys(CierreSearch::STATUS_NAMES), ['count' => 0, 'amount' => 0.0]);
        $rows = $this->found($search)
            ->select('cab.estado')
            ->selectRaw('COUNT(*) AS total, ROUND(COALESCE(SUM(det.value), 0), 2) AS amount')
            ->groupBy('cab.estado')
            ->get();
        foreach ($rows as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /** What the filters find, the status aside. */
    private function found(CierreSearch $search): Builder
    {
        $values = $this->db->table('comprobante_det')
            ->select('numerotipo')
            ->selectRaw('SUM(valdebito) AS value')
            ->where('tipo_comp', $this->type)
            ->groupBy('numerotipo');
        $query = $this->db->table('comprobante_cab AS cab')
            ->leftJoinSub($values, 'det', fn (JoinClause $join): JoinClause => $join->on('det.numerotipo', '=', 'cab.numerotipo'))
            ->where('cab.tipo_comp', $this->type);

        if ($search->number !== null) {
            return $query->where('cab.numerotipo', $search->number);
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(COALESCE(det.value, 0), 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->text !== '') {
            return $query->where('cab.concepto', 'like', "%{$search->text}%");
        }

        return $query
            ->when($search->dateFrom !== '', fn (Builder $dated): Builder => $dated->where('cab.fecha', '>=', $search->dateFrom))
            ->when($search->dateTo !== '', fn (Builder $dated): Builder => $dated->where('cab.fecha', '<=', $search->dateTo));
    }
}
