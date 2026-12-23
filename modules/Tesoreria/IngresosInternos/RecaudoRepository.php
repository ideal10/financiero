<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los recaudos de ingresos internos o de transferencias (OrigenIngreso;
 * movimiento 101) con la liquidación que cobraron, para Buscar, Ver, el PDF y
 * el Excel.
 *
 * El concepto (si no se le cambió al recaudo), el tercero y los ingresos son los de la liquidación, como en la
 * página vieja; el valor es el del recaudo, que en unos pocos documentos viejos
 * no es el mismo.
 */
final readonly class RecaudoRepository
{
    public const string MOVEMENT = '101';

    /** El concepto del recaudo o, si no se le cambió, el de la liquidación. */
    private const string CONCEPT = "IF(r.concepto = '', tr.concepto, r.concepto)";

    private LiquidacionRepository $settlements;

    public function __construct(private Connection $db, private OrigenIngreso $origin = OrigenIngreso::Internos)
    {
        $this->settlements = new LiquidacionRepository($db, $origin);
    }

    /**
     * Una página de los encontrados, del más nuevo al más viejo, con cuántos
     * son y cuánto suman los activos.
     *
     * @return array{rows: list<array{number: int, date: string, settlement: int, concept: string, third_party: string, third_party_name: string, payment: string, account: string, value: float, status: string, status_label: string}>, total: int, amount: float}
     */
    public function search(RecaudoSearch $search): array
    {
        $totals = $this->filtered($search)->selectRaw("COUNT(*) AS total, SUM(IF(r.estado = 'S', {$this->value()}, 0)) AS amount")->first();
        $query = $this->filtered($search)
            ->select($this->key().' as recaudo', $this->settlement().' as liquidacion', 'r.fecha', $this->value().' as valor', 'r.estado', 'tr.tercero', 'tr.medio_pago')
            ->selectRaw(self::CONCEPT.' AS concepto')
            ->selectRaw($this->origin->collectionAccount().' AS cuenta')
            ->selectRaw(LiquidacionRepository::thirdPartyName().' AS nombre')
            ->orderByDesc($this->key());
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->recaudo,
                'date' => (string) $row->fecha,
                'settlement' => (int) $row->liquidacion,
                'concept' => Liquidacion::withoutPrefix((string) $row->concepto),
                'third_party' => (string) $row->tercero,
                'third_party_name' => (string) $row->nombre,
                'payment' => (string) $row->medio_pago === '2' ? 'SSF' : 'CSF',
                'account' => (string) $row->cuenta,
                'value' => (float) $row->valor,
                'status' => (string) $row->estado,
                'status_label' => Recaudo::statusLabel((string) $row->estado),
            ], $query->get()->all()),
            'total' => (int) ($totals->total ?? 0),
            'amount' => (float) ($totals->amount ?? 0),
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(RecaudoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(Recaudo::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('r.estado, COUNT(*) AS total, SUM('.$this->value().') AS amount')->groupBy('r.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /**
     * Las cuentas en que se ha recaudado, con su nombre, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        return $this->db->table($this->origin->collectionTable().' as r')->where('r.tipo_mov', self::MOVEMENT)
            ->selectRaw('DISTINCT '.$this->origin->collectionAccount().' AS cuenta, '.$this->origin->collectionAccountName().' AS nombre')
            ->orderBy('cuenta')->get()
            ->filter(static fn (object $row): bool => (string) $row->cuenta !== '')
            ->map(static fn (object $row): array => ['code' => (string) $row->cuenta, 'name' => (string) $row->nombre])
            ->values()->all();
    }

    public function find(int $number): ?Recaudo
    {
        $row = $this->db->table($this->origin->collectionTable().' as r')->where($this->key(), $number)->where('r.tipo_mov', self::MOVEMENT)
            ->selectRaw("{$this->settlement()} AS liquidacion, r.fecha, r.estado, {$this->origin->collectionForm()} AS forma, {$this->origin->collectionAccount()} AS cuenta, r.concepto, CAST({$this->value()} AS CHAR) AS total")
            ->first();
        $settlement = $row === null ? null : $this->settlements->find((int) $row->liquidacion);
        if ($settlement === null) {
            return null;
        }
        $entries = $this->settlements->accountingEntries($this->origin->collectionVoucherType(), $number);
        $debited = array_values(array_unique(array_column(array_filter($entries, static fn (array $entry): bool => $entry['debit'] > 0), 'account')));
        $form = (string) $row->forma === CuentaRecaudoCatalog::CASH ? CuentaRecaudoCatalog::CASH : CuentaRecaudoCatalog::BANK;

        return new Recaudo(
            $number,
            (string) $row->fecha,
            (string) $row->estado,
            (string) $row->total,
            $form,
            (new CuentaRecaudoCatalog($this->db, $this->origin))->stored((string) $row->cuenta, $form, $settlement->isCollectedInMedium(), count($debited) === 1 ? $debited[0] : ''),
            $settlement,
            $this->budget($number),
            $entries,
            (string) $row->concepto === $settlement->concept ? '' : (string) $row->concepto,
        );
    }

    /**
     * Cuándo y dónde se recaudó una liquidación, para mostrarlo en ella.
     *
     * @return array{number: int, date: string, account: string, account_name: string, account_number: string}|null
     */
    public function summary(?int $number): ?array
    {
        $collection = $number === null ? null : $this->find($number);

        return $collection === null ? null : [
            'number' => $collection->number,
            'date' => $collection->date,
            'account' => $collection->collectedIn->account,
            'account_name' => $collection->collectedIn->name,
            'account_number' => $collection->collectedIn->number,
        ];
    }

    /**
     * Los recaudos anterior y siguiente, para las flechas de Ver.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $headers = fn (): Builder => $this->db->table($this->origin->collectionTable().' as r')->where('r.tipo_mov', self::MOVEMENT);
        $previous = $headers()->where($this->key(), '<', $number)->max($this->key());
        $next = $headers()->where($this->key(), '>', $number)->min($this->key());

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * El número del último recaudo, 0 si no hay ninguno.
     */
    public function latest(): int
    {
        return (int) $this->db->table($this->origin->collectionTable().' as r')->where('r.tipo_mov', self::MOVEMENT)->max($this->key());
    }

    /**
     * Las filas del presupuesto, también las que quedaron sin cuenta.
     *
     * @return list<array{account: string, name: string, source: string, section: string, medium: string, expenseValidity: string, value: string}>
     */
    private function budget(int $number): array
    {
        return array_map(static fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'name' => (string) $row->nombre,
            'source' => (string) $row->fuente,
            'section' => (string) $row->seccion_presupuestal,
            'medium' => (string) $row->medio_pago,
            'expenseValidity' => (string) $row->vigencia_gasto,
            'value' => (string) $row->valor,
        ], $this->db->table($this->origin->budgetTable().' as p')->where('p.idrecibo', $number)->orderBy('p.id')
            ->selectRaw('p.cuenta, p.fuente, p.seccion_presupuestal, p.medio_pago, p.vigencia_gasto, CAST(p.valor AS CHAR) AS valor')
            ->selectSub(fn (Builder $name): Builder => $name->from('cuentasingresosccpetseleccionadas as c')->select('c.nombre')->whereColumn('c.codigo', 'p.cuenta')->orderBy('c.id')->limit(1), 'nombre')
            ->get()->all());
    }

    /** La columna con el número del recaudo. */
    private function key(): string
    {
        return 'r.'.$this->origin->collectionKey();
    }

    /** La columna con el número de su liquidación. */
    private function settlement(): string
    {
        return 'r.'.$this->origin->collectedSettlementColumn();
    }

    /** La columna con su valor. */
    private function value(): string
    {
        return 'r.'.$this->origin->collectionValueColumn();
    }

    private function filtered(RecaudoSearch $search): Builder
    {
        $query = $this->matching($search);

        return $search->status === '' || $search->number !== null ? $query : $query->where('r.estado', $search->status);
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(RecaudoSearch $search): Builder
    {
        $query = $this->db->table($this->origin->collectionTable().' as r')
            ->join($this->origin->settlementTable().' as tr', fn ($join) => $join->on('tr.id_recaudo', '=', $this->settlement())->where('tr.tipo_mov', '=', LiquidacionRepository::MOVEMENT))
            ->where('r.tipo_mov', self::MOVEMENT);
        if ($search->number !== null) {
            return $query->where($this->key(), $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', fn (Builder $dates): Builder => $dates->where('r.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', fn (Builder $dates): Builder => $dates->where('r.fecha', '<=', $search->dateTo));
        }
        if ($search->text !== '') {
            $text = addcslashes($search->text, '%_\\');
            $query->where(fn (Builder $match): Builder => $match
                ->whereRaw(self::CONCEPT.' LIKE ?', ["%{$text}%"])
                ->orWhere($this->key(), 'like', "{$text}%")
                ->orWhere($this->settlement(), 'like', "{$text}%")
                ->orWhere('tr.tercero', 'like', "{$text}%")
                ->orWhereRaw(LiquidacionRepository::thirdPartyName().' LIKE ?', ["%{$text}%"]));
        }

        return $query->when($search->settlement !== null, fn (Builder $by): Builder => $by->where($this->settlement(), $search->settlement))
            ->when($search->value !== null, fn (Builder $by): Builder => $by->whereRaw('ROUND('.$this->value().', 2) = ROUND(?, 2)', [$search->value]))
            ->when($search->account !== '', fn (Builder $by): Builder => $by->whereRaw($this->origin->collectionAccount().' = ?', [$search->account]));
    }
}
