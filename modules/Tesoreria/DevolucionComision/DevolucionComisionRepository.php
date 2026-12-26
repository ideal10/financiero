<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee las devoluciones de comisión para Buscar, Ver, el PDF y el Excel. Cada
 * devolución sale una vez, unida a la obligación (movimiento 201) y no a su
 * reversión; al buscar por texto las fechas no se aplican, y los nombres son los del tercero
 * con el documento exacto. Las líneas del comprobante salen del lado de su
 * saldo, con el nombre de la cuenta NICSP o "Cuenta no creada".
 */
final class DevolucionComisionRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Una página de las devoluciones encontradas, de la más nueva a la más
     * vieja, con cuántas son y cuánto suman las activas.
     *
     * @return array{rows: list<array{number: int, date: string, obligation: string, third_party: string, third_party_name: string, bank_account_number: string, obligation_value: float, value: float, detail: string, status: string}>, total: int, amount: float}
     */
    public function search(DevolucionComisionSearch $search): array
    {
        $totals = $this->filtered($search)->selectRaw("COUNT(*) AS total, SUM(CASE WHEN d.estado = 'S' THEN d.valor_devolucion ELSE 0 END) AS amount")->first();

        $query = $this->filtered($search)
            ->select('d.id', 'd.fecha', 'd.cod_obligacion', 'orden.tercero', 'd.cuenta_bancaria', 'd.valor_obligacion', 'd.valor_devolucion', 'd.detalle', 'd.estado')
            ->selectRaw(DevolucionComisionCatalog::THIRD_PARTY_NAME.' AS nombre')
            ->orderByDesc('d.id');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        $rows = array_map(fn (object $row): array => [
            'number' => (int) $row->id,
            'date' => (string) $row->fecha,
            'obligation' => (string) $row->cod_obligacion,
            'third_party' => (string) $row->tercero,
            'third_party_name' => (string) $row->nombre,
            'bank_account_number' => (string) $row->cuenta_bancaria,
            'obligation_value' => (float) $row->valor_obligacion,
            'value' => (float) $row->valor_devolucion,
            'detail' => (string) $row->detalle,
            'status' => (string) $row->estado,
        ], $query->get()->all());

        return ['rows' => $rows, 'total' => (int) ($totals->total ?? 0), 'amount' => (float) ($totals->amount ?? 0)];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(DevolucionComisionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(DevolucionComisionDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('d.estado, COUNT(*) AS total, SUM(d.valor_devolucion) AS amount')->groupBy('d.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /**
     * Las cuentas bancarias que tienen devoluciones, con el nombre de su banco, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        return array_map(
            fn (string $account): array => ['code' => $account, 'name' => $this->bankName($account)],
            $this->db->table('teso_devolucion_comision')->where('cuenta_bancaria', '<>', '')->distinct()->orderBy('cuenta_bancaria')->pluck('cuenta_bancaria')->map(strval(...))->all(),
        );
    }

    public function find(int $number): ?DevolucionComisionDetail
    {
        $row = $this->joined()
            ->select('d.id', 'd.fecha', 'd.cod_obligacion', 'orden.tercero', 'orden.conceptorden', 'd.valor_obligacion', 'd.valor_devolucion', 'd.detalle', 'd.estado', 'd.cuenta_bancaria')
            ->selectRaw(DevolucionComisionCatalog::THIRD_PARTY_NAME.' AS nombre')
            ->where('d.id', $number)
            ->first();
        if ($row === null) {
            return null;
        }

        return new DevolucionComisionDetail(
            (int) $row->id,
            (string) $row->fecha,
            (string) $row->cod_obligacion,
            (string) $row->conceptorden,
            (string) $row->tercero,
            (string) $row->nombre,
            (float) $row->valor_obligacion,
            (float) $row->valor_devolucion,
            (string) $row->cuenta_bancaria,
            $this->bankName((string) $row->cuenta_bancaria),
            (string) $row->detalle,
            (string) $row->estado,
            $this->accountingEntries($number),
            round((float) $this->db->table('teso_legalizacion')->where('cod_obligacion', $row->cod_obligacion)->where('estado', '<>', 'N')->sum('valor_legalizacion'), 2),
            round((float) $this->db->table('teso_devolucion_comision')->where('cod_obligacion', $row->cod_obligacion)->where('estado', '<>', 'N')->sum('valor_devolucion'), 2),
        );
    }

    /**
     * The refunds before and after this one, for Ver's arrows.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('teso_devolucion_comision')->where('id', '<', $number)->max('id');
        $next = $this->db->table('teso_devolucion_comision')->where('id', '>', $number)->min('id');

        return [
            'previous' => $previous === null ? null : (int) $previous,
            'next' => $next === null ? null : (int) $next,
        ];
    }

    /**
     * The login that the refund's first audit entry names (who made it), or ''.
     */
    public function createdBy(int $number): string
    {
        return (string) ($this->db->table('teso_auditoria as a')
            ->join('teso_funciones as f', 'a.teso_funciones_id', '=', 'f.id')
            ->where('f.nombre', AuditoriaDevolucionLog::AUDIT_FUNCTION)
            ->where('a.consecutivo', (string) $number)
            ->orderBy('a.id')
            ->value('a.usuario') ?? '');
    }

    /**
     * The full name of the user with this document, or ''.
     */
    public function userName(string $document): string
    {
        return (string) ($this->db->table('usuarios')->where('cc_usu', $document)->value('nom_usu') ?? '');
    }

    /**
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    private function accountingEntries(int $number): array
    {
        $rows = $this->db->table('comprobante_det as c')
            ->select('c.cuenta', 'c.detalle', 'c.valdebito', 'c.valcredito')
            ->selectSub(fn (Builder $name): Builder => $name->from('cuentasnicsp as n')->select('n.nombre')->whereColumn('n.cuenta', 'c.cuenta')->limit(1), 'nombre')
            ->where('c.tipo_comp', (string) DevolucionComisionRecorder::VOUCHER_TYPE)
            ->where('c.numerotipo', (string) $number)
            ->orderBy('c.id_det')
            ->get()->all();

        return array_map(function (object $row): array {
            $debit = (float) $row->valdebito;
            $credit = (float) $row->valcredito;
            $isCredit = round($debit, 2) - round($credit, 2) < 0;

            return [
                'account' => (string) $row->cuenta,
                'name' => (string) $row->nombre !== '' ? (string) $row->nombre : 'Cuenta no creada',
                'detail' => (string) $row->detalle,
                'debit' => $isCredit ? 0.0 : $debit,
                'credit' => $isCredit ? $credit : 0.0,
            ];
        }, $rows);
    }

    private function filtered(DevolucionComisionSearch $search): Builder
    {
        $query = $this->matching($search);

        return $search->status === '' || $search->number !== null ? $query : $query->where('d.estado', $search->status);
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado.
     */
    private function matching(DevolucionComisionSearch $search): Builder
    {
        $query = $this->joined();
        if ($search->number !== null) {
            return $query->where('d.id', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', fn (Builder $dates): Builder => $dates->where('d.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', fn (Builder $dates): Builder => $dates->where('d.fecha', '<=', $search->dateTo));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $isNumber = ctype_digit($search->text);
            $query->where(fn (Builder $match): Builder => $match
                ->where('d.detalle', 'like', $like)
                ->orWhere('orden.tercero', 'like', $like)
                ->orWhereRaw(DevolucionComisionCatalog::THIRD_PARTY_NAME.' LIKE ?', [$like])
                ->when($isNumber, fn (Builder $number): Builder => $number->orWhere('d.id', $search->text)->orWhere('d.cod_obligacion', $search->text)));
        }

        return $query->when($search->obligation !== null, fn (Builder $by): Builder => $by->where('d.cod_obligacion', $search->obligation))
            ->when($search->value !== null, fn (Builder $by): Builder => $by->whereRaw('ROUND(d.valor_devolucion, 2) = ROUND(?, 2)', [$search->value]))
            ->when($search->account !== '', fn (Builder $by): Builder => $by->where('d.cuenta_bancaria', $search->account));
    }

    /**
     * Cada devolución una vez, con su obligación y su beneficiario cuando existen.
     */
    private function joined(): Builder
    {
        return $this->db->table('teso_devolucion_comision as d')
            ->leftJoin('tesoordenpago as orden', fn ($join) => $join->on('d.cod_obligacion', '=', 'orden.id_orden')->where('orden.tipo_mov', '201'))
            ->leftJoin('terceros as t', 'orden.tercero', '=', 't.cedulanit');
    }

    private function bankName(string $accountNumber): string
    {
        return (string) ($this->db->table('tesobancosctas as b')
            ->join('terceros as t', 'b.tercero', '=', 't.cedulanit')
            ->where('b.ncuentaban', $accountNumber)
            ->selectRaw(DevolucionComisionCatalog::THIRD_PARTY_NAME.' AS nombre')
            ->value('nombre') ?? '');
    }
}
