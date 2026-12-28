<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Modules\Presupuesto\EjecucionGastosDependencia\RubroDependencia;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los egresos (`tesoegresos`, movimiento 201) para Buscar y Ver.
 */
final class EgresoDetailRepository
{
    public function __construct(
        private readonly Connection $db,
        private readonly EgresoRepository $pdfData,
    ) {
    }

    /**
     * Una página, del más nuevo al más viejo, y cuántos son.
     *
     * @return array{rows: list<array{number: int, order: string, date: string, third_party: string, third_party_name: string, concept: string, gross: float, withheld: float, value: float, payment: string, document: string, is_partial: bool, status: string, status_label: string}>, total: int}
     */
    public function search(EgresoSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('e.estado', $search->status);
        }
        $total = (clone $query)->count();
        $query->select('e.id_egreso', 'e.id_orden', 'e.fecha', 'e.tercero', 'e.concepto', 'e.valortotal', 'e.retenciones', 'e.valorpago', 'e.pago', 'e.tipo_propa', 'e.cheque', 'e.estado')
            ->selectSub(static fn (Builder $q): Builder => $q->from('terceros as t')->selectRaw(TerceroRecord::nameSql('t'))->whereColumn('t.cedulanit', 'e.tercero')->limit(1), 'nombre')
            ->selectSub(static fn (Builder $q): Builder => $q->from('tesoordenpago as o')->select('o.valorpagar')->whereColumn('o.id_orden', 'e.id_orden')->where('o.tipo_mov', '201')->limit(1), 'valor_orden')
            ->orderByDesc('e.id_egreso');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->id_egreso,
                'order' => EgresoCatalog::number($row->id_orden),
                'date' => (string) $row->fecha,
                'third_party' => (string) $row->tercero,
                'third_party_name' => (string) $row->nombre,
                'concept' => (string) $row->concepto,
                'gross' => round((float) $row->valortotal, 2),
                'withheld' => round((float) $row->retenciones, 2),
                'value' => round((float) $row->valorpago, 2),
                'payment' => FormaPago::label((string) $row->pago, (string) $row->tipo_propa),
                'document' => (string) $row->cheque,
                'is_partial' => round((float) $row->valor_orden - (float) $row->valortotal, 2) > 0,
                'status' => (string) $row->estado,
                'status_label' => EgresoDetail::STATUSES[(string) $row->estado] ?? 'Desconocido',
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto pagaron, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(EgresoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(EgresoDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->whereIn('e.estado', array_keys(EgresoDetail::STATUSES))->selectRaw('e.estado, COUNT(*) AS total, SUM(e.valorpago) AS amount')->groupBy('e.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->amount, 2)];
        }

        return $totals;
    }

    /**
     * Las cuentas de donde han salido egresos, con su número y su nombre, para
     * el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        $rows = $this->db->table('tesoegresos as e')->where('e.tipo_mov', '201')->where('e.banco', '!=', '')
            ->select('e.banco')->distinct()->orderBy('e.banco')->pluck('banco')->map(strval(...))->all();
        $names = $this->db->table('cuentasnicsp')->whereIn('cuenta', $rows)->pluck('nombre', 'cuenta');
        $numbers = $this->db->table('tesobancosctas')->whereIn('cuenta', $rows)->pluck('ncuentaban', 'cuenta');

        return array_map(static fn (string $account): array => [
            'code' => $account,
            'name' => implode(' · ', array_filter([(string) ($names[$account] ?? ''), (string) ($numbers[$account] ?? '')])),
        ], $rows);
    }

    public function find(int $number): ?EgresoDetail
    {
        $row = $this->db->table('tesoegresos as e')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'e.tercero')
            ->where('e.id_egreso', $number)->where('e.tipo_mov', '201')
            ->selectRaw('e.*, '.TerceroRecord::nameSql('t').' AS nombre')
            ->first();
        if ($row === null) {
            return null;
        }
        $order = EgresoCatalog::number($row->id_orden);
        $orderRow = $this->db->table('tesoordenpago as o')->where('o.id_orden', $order)->where('o.tipo_mov', '201')
            ->select('o.vigencia', 'o.id_rp', 'o.fecha', 'o.valorpagar')->selectRaw(PagosSql::saldo('o').' AS saldo')->first();
        $reversal = $this->db->table('tesoegresos')->where('id_egreso', $number)->where('tipo_mov', '401')->first(['fecha', 'concepto']);
        $bank = $this->db->table('tesobancosctas as b')
            ->leftJoin('cuentasnicsp as c', 'c.cuenta', '=', 'b.cuenta')
            ->where('b.cuenta', (string) $row->banco)
            ->when((string) $row->cuentabanco !== '', fn (Builder $q) => $q->where('b.ncuentaban', (string) $row->cuentabanco))
            ->first(['c.nombre', 'b.tipo']);
        $mediumId = (string) $row->tipo_propa;

        return new EgresoDetail(
            $number,
            $order,
            (string) $row->fecha,
            (string) $row->vigencia,
            (string) ($orderRow->vigencia ?? ''),
            (string) ($orderRow->id_rp ?? ''),
            (string) $row->tercero,
            (string) $row->nombre,
            (string) $row->concepto,
            (float) $row->valortotal,
            (float) $row->retenciones,
            (float) $row->valorpago,
            (string) $row->pago,
            (string) $row->cheque,
            $mediumId,
            $mediumId === '' ? '' : (string) $this->db->table('tesomediodepago')->where('id', $mediumId)->value('nombre'),
            [
                'account' => (string) $row->banco,
                'name' => (string) ($bank->nombre ?? $this->db->table('cuentasnicsp')->where('cuenta', (string) $row->banco)->value('nombre') ?? ''),
                'number' => (string) $row->cuentabanco,
                'type' => (string) ($bank->tipo ?? ''),
            ],
            (string) $row->estado,
            (string) $row->user,
            $reversal === null ? null : ['date' => (string) $reversal->fecha, 'concept' => (string) $reversal->concepto],
            $this->lines($number),
            $this->withholdings($number, $order),
            $this->budgetWithholdings($number),
            $this->pdfData->accountingEntries((string) $number),
            round((float) ($orderRow->valorpagar ?? 0), 2),
            max(0.0, (float) ($orderRow->saldo ?? 0)),
            array_map(static fn (object $payment): array => [
                'number' => (int) $payment->id_egreso,
                'date' => (string) $payment->fecha,
                'gross' => round((float) $payment->valortotal, 2),
                'net' => round((float) $payment->valorpago, 2),
            ], $this->db->table('tesoegresos')->where('id_orden', $order)->where('tipo_mov', '201')->whereNotIn('estado', ['N', 'R'])->orderBy('id_egreso')->get(['id_egreso', 'fecha', 'valortotal', 'valorpago'])->all()),
            (string) ($orderRow->fecha ?? ''),
        );
    }

    /**
     * The disbursements before and after, by number.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $base = fn (): Builder => $this->db->table('tesoegresos')->where('tipo_mov', '201');
        $previous = $base()->where('id_egreso', '<', $number)->max('id_egreso');
        $next = $base()->where('id_egreso', '>', $number)->min('id_egreso');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(EgresoSearch $search): Builder
    {
        $query = $this->db->table('tesoegresos as e')->where('e.tipo_mov', '201');
        if ($search->number !== null) {
            return $query->where('e.id_egreso', $search->number);
        }

        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('e.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('e.fecha', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw('(ROUND(e.valorpago, 2) = ROUND(?, 2) OR ROUND(e.valortotal, 2) = ROUND(?, 2))', [$search->value, $search->value]);
        }
        if ($search->order !== null) {
            $query->where('e.id_orden', $search->order);
        }
        if ($search->document !== '') {
            $query->where('e.cheque', $search->document);
        }
        if ($search->account !== '') {
            $query->where('e.banco', $search->account);
        }
        if ($search->payment === FormaPago::MEDIUM) {
            $query->where('e.pago', '')->where('e.tipo_propa', '!=', '');
        } elseif ($search->payment !== '') {
            $query->where('e.pago', $search->payment);
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any
                ->where('e.concepto', 'like', $like)
                ->orWhere('e.tercero', 'like', $like)
                ->orWhereIn('e.tercero', static fn (Builder $q): Builder => $q->from('terceros as t')->select('t.cedulanit')->whereRaw(TerceroRecord::nameSql('t').' LIKE ?', [$like])));
        }

        return $query;
    }

    /**
     * Los rubros que paga. En los egresos anteriores a los pagos parciales no se
     * guardó cuánto se retuvo de cada uno: ahí el neto no se conoce y va en cero.
     * `code` es el rubro completo, escrito como en la ejecución de gastos por
     * dependencia; `project`, el nombre del proyecto en uno de inversión.
     *
     * @return list<array{code: string, project: string, account: string, name: string, source: string, source_name: string, value: float, withheld: float, net: float}>
     */
    private function lines(int $number): array
    {
        $version = $this->db->table('cuentasccpet')->max('version');
        $rubros = new CatalogoRubros($this->db);
        $rows = $this->db->table('tesoegresos as e')
            ->join('tesoordenpago_det as d', 'd.id_orden', '=', 'e.id_orden')
            ->leftJoin('tesoegresos_det as p', fn ($join) => $join->on('p.id_egreso', '=', 'e.id_egreso')->on('p.id_orden_det', '=', 'd.id_det'))
            ->where('e.id_egreso', $number)->where('e.tipo_mov', '201')->where('d.tipo_mov', '201')->where('d.estado', 'S')
            ->selectRaw('d.cuentap, d.fuente, d.seccion_presupuestal, d.codigo_vigenciag, d.medio_pago, d.indicador_producto, d.bpim, d.meta, '.PagosSql::rubro('e', 'd').' AS pagado, p.valor_retencion, p.valor_neto')
            ->orderBy('d.id_det')->get()->filter(static fn (object $row): bool => (float) $row->pagado > 0);

        return array_values(array_map(fn (object $row): array => [
            'code' => self::rubro($row)->codigo($rubros),
            'project' => trim((string) $row->bpim) === '' ? '' : $rubros->nombreProyecto(trim((string) $row->bpim)),
            'account' => (string) $row->cuentap,
            'name' => (string) $this->db->table('cuentasccpet')->where('codigo', $row->cuentap)->where('version', $version)->value('nombre'),
            'source' => (string) $row->fuente,
            'source_name' => (string) ($this->db->table('ccpet_fuentes')->where('id_fuente', $row->fuente)->value('fuente_financiacion')
                ?: $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $row->fuente)->value('nombre')),
            'value' => (float) $row->pagado,
            'withheld' => (float) $row->valor_retencion,
            'net' => (float) $row->valor_neto,
        ], $rows->all()));
    }

    /** Es de inversión si tiene BPIN, como en la ejecución. */
    private static function rubro(object $row): RubroDependencia
    {
        $comunes = [(string) $row->fuente, (string) $row->seccion_presupuestal, (string) $row->codigo_vigenciag, (string) $row->medio_pago];

        return (string) $row->bpim === ''
            ? RubroDependencia::funcionamiento((string) $row->cuentap, ...$comunes)
            : RubroDependencia::inversion((string) $row->indicador_producto, (string) $row->bpim, (string) $row->meta, ...$comunes);
    }

    /**
     * Lo que retuvo este egreso; en uno anterior a los pagos parciales, todas
     * las retenciones de la obligación.
     *
     * @return list<array{code: string, name: string, percentage: float, value: float}>
     */
    private function withholdings(int $number, string $order): array
    {
        $hasDetail = $this->db->table('tesoegresos_det')->where('id_egreso', $number)->exists();
        $rows = $this->db->table('tesoordenpago_retenciones as r')
            ->join('tesoretenciones as t', 't.id', '=', 'r.id_retencion')
            ->where('r.id_orden', $order)
            ->when(! $hasDetail, fn (Builder $q): Builder => $q->where('r.estado', 'S'))
            ->select('t.codigo', 't.nombre', 'r.porcentaje', 'r.valor')
            ->when($hasDetail, fn (Builder $q): Builder => $q->selectSub(
                fn (Builder $p): Builder => $p->from('tesoegresos_retenciones as p')->selectRaw('COALESCE(SUM(p.valor), 0)')->where('p.id_egreso', $number)->whereColumn('p.id_retencion', 'r.id_retencion'),
                'valor',
            ))
            ->orderBy('t.id')->get();

        return array_values(array_filter(array_map(static fn (object $row): array => [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
            'percentage' => (float) $row->porcentaje,
            'value' => (float) $row->valor,
        ], $rows->all()), static fn (array $withholding): bool => ! $hasDetail || $withholding['value'] > 0));
    }

    /**
     * The budget withholdings the disbursement recorded (`pptoretencionpago`,
     * tipo egreso), named from the income budget chart as Ver did. `code` es el
     * rubro completo, escrito como en la ejecución de ingresos.
     *
     * @return list<array{code: string, name: string, source: string, source_name: string, value: float}>
     */
    private function budgetWithholdings(int $number): array
    {
        $version = $this->db->table('cuentasingresosccpet')->max('version');
        $rubros = new CatalogoRubros($this->db);

        return array_map(fn (object $row): array => [
            'code' => $rubros->codigoIngreso((string) $row->cuenta, (string) $row->fuente, (string) $row->seccion_presupuestal, (string) $row->vigencia_gasto, (string) $row->medio_pago),
            'name' => (string) $this->db->table('cuentasingresosccpet')->where('codigo', $row->cuenta)->where('version', $version)->value('nombre'),
            'source' => (string) $row->fuente,
            'source_name' => (string) $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $row->fuente)->orderBy('id')->value('nombre'),
            'value' => (float) $row->valor,
        ], $this->db->table('pptoretencionpago')->where('idrecibo', $number)->where('tipo', 'egreso')->where('cuenta', '!=', '')->orderBy('id')->get(['cuenta', 'fuente', 'seccion_presupuestal', 'vigencia_gasto', 'medio_pago', 'valor'])->all());
    }
}
