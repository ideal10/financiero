<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;

/**
 * Lee las consignaciones (`tesoconsignaciones_cab`) con sus líneas
 * (`tesoconsignaciones`).
 *
 * Diferencia deliberada: la pantalla anterior solo mostraba las líneas cuya
 * cuenta bancaria seguía en `tesobancosctas`; aquí salen todas.
 */
final class ConsignacionRepository
{
    /**
     * @param  LegacyNames  $names  sigue en mysqli, como las transacciones de los comprobantes
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
    ) {
    }

    /**
     * Una página, de la más nueva a la más vieja, con cuántas son y cuánto
     * suman las activas.
     *
     * @return array{rows: list<array{number: int, date: string, concept: string, accounts: string, transactions: string, value: float, status: string, status_label: string}>, total: int}
     */
    public function search(ConsignacionSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('c.estado', $search->status);
        }
        $total = (clone $query)->count();

        $query->select('c.id_consignacion', 'c.fecha', 'c.concepto', 'c.estado', 'd.valor', 'd.cuentas', 'd.transacciones')->orderByDesc('c.id_consignacion');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->id_consignacion,
                'date' => (string) $row->fecha,
                'concept' => (string) $row->concepto,
                'accounts' => (string) $row->cuentas,
                'transactions' => (string) $row->transacciones,
                'value' => round((float) $row->valor, 2),
                'status' => (string) $row->estado,
                'status_label' => ConsignacionDetail::STATUSES[$row->estado] ?? (string) $row->estado,
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * Cuántas hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(ConsignacionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(ConsignacionDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('c.estado, COUNT(*) AS total, SUM(d.valor) AS amount')->groupBy('c.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->amount, 2)];
        }

        return $totals;
    }

    /**
     * Las cuentas bancarias que tienen consignaciones, con el nombre del
     * banco, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        return $this->db->table('tesoconsignaciones')
            ->selectRaw('ncuentaban, MIN(tercero) AS tercero')
            ->where('ncuentaban', '<>', '')
            ->groupBy('ncuentaban')
            ->orderBy('ncuentaban')
            ->get()
            ->map(fn (object $row): array => ['code' => (string) $row->ncuentaban, 'name' => $this->names->thirdParty((string) $row->tercero)])
            ->all();
    }

    /**
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesoconsignaciones_cab')->where('id_consignacion', '<', $number)->max('id_consignacion');
        $next = $this->db->table('tesoconsignaciones_cab')->where('id_consignacion', '>', $number)->min('id_consignacion');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    public function find(int $number): ?ConsignacionDetail
    {
        $header = $this->db->table('tesoconsignaciones_cab')->where('id_consignacion', $number)->first();
        if ($header === null) {
            return null;
        }

        $rows = $this->db->table('tesoconsignaciones')->where('id_consignacioncab', $number)->orderBy('id_consignacion')->get();
        $costCenters = $this->db->table('centrocosto')->pluck('nombre', 'id_cc')->all();
        $accounts = $this->db->table('tesobancosctas')->where('estado', 'S')->whereIn('ncuentaban', $rows->pluck('ncuentaban')->unique()->all())->pluck('cuenta', 'ncuentaban')->all();

        return new ConsignacionDetail(
            $number,
            (string) $header->fecha,
            (string) $header->vigencia,
            (string) $header->estado,
            (string) $header->concepto,
            $rows->map(fn (object $row): array => [
                'transaction' => (string) $row->ntransaccion,
                'cost_center' => (string) $row->cc,
                'cost_center_name' => (string) ($costCenters[$row->cc] ?? ''),
                'account' => (string) ($accounts[$row->ncuentaban] ?? ''),
                'account_number' => (string) $row->ncuentaban,
                'holder' => (string) $row->tercero,
                'holder_name' => $this->names->thirdParty((string) $row->tercero),
                'value' => (float) $row->valor,
            ])->all(),
            (new LiquidacionRepository($this->db))->accountingEntries(ConsignacionRecorder::VOUCHER_TYPE, $number),
        );
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado, con lo que suman sus
     * líneas.
     */
    private function matching(ConsignacionSearch $search): Builder
    {
        $lines = $this->db->table('tesoconsignaciones')
            ->selectRaw("id_consignacioncab, SUM(valor) AS valor, GROUP_CONCAT(DISTINCT ncuentaban ORDER BY ncuentaban SEPARATOR ', ') AS cuentas, GROUP_CONCAT(DISTINCT ntransaccion ORDER BY id_consignacion SEPARATOR ', ') AS transacciones")
            ->groupBy('id_consignacioncab');
        $query = $this->db->table('tesoconsignaciones_cab as c')->leftJoinSub($lines, 'd', 'd.id_consignacioncab', '=', 'c.id_consignacion');
        if ($search->number !== null) {
            return $query->where('c.id_consignacion', $search->number);
        }

        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('c.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('c.fecha', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(d.valor, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->account !== '') {
            $query->whereExists(static fn (Builder $q): Builder => $q->from('tesoconsignaciones as x')->selectRaw('1')->whereColumn('x.id_consignacioncab', 'c.id_consignacion')->where('x.ncuentaban', $search->account));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any
                ->where('c.concepto', 'like', $like)
                ->orWhereExists(static fn (Builder $q): Builder => $q->from('tesoconsignaciones as x')
                    ->leftJoin('terceros as t', 't.cedulanit', '=', 'x.tercero')
                    ->selectRaw('1')
                    ->whereColumn('x.id_consignacioncab', 'c.id_consignacion')
                    ->where(static fn (Builder $line): Builder => $line->where('x.ntransaccion', 'like', $like)->orWhere('x.ncuentaban', 'like', $like)->orWhere('t.razonsocial', 'like', $like))));
        }

        return $query;
    }
}
