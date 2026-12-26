<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\RetencionDefinicion;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;

/**
 * Lee los egresos no presupuestales (`tesopagotercerosvigant`) con lo que pagan
 * (`…_det`), sus retenciones (`…_retenciones`) y los rubros de ingresos que estas
 * afectaron (`pptoretencionotrosegresos`).
 */
final class EgresoNoPresupuestalRepository
{
    /** @var list<RetencionDefinicion>|null */
    private ?array $definitions = null;

    /**
     * @param  LegacyNames  $names  sigue en mysqli, como las transacciones de los comprobantes
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
    ) {
    }

    /**
     * Una página, del más nuevo al más viejo, y cuántos son.
     *
     * @return array{rows: list<array{number: int, date: string, third_party: string, third_party_name: string, concept: string, account: string, payment: string, document: string, value: float, withheld: float, net: float, status: string, status_label: string}>, total: int}
     */
    public function search(EgresoNoPresupuestalSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('e.estado', $search->status);
        }
        $total = (clone $query)->count();

        $query->select('e.*')
            ->selectSub(fn (Builder $q): Builder => $q->from('terceros as t')->whereColumn('t.cedulanit', 'e.tercero')->selectRaw(EgresoCatalog::THIRD_PARTY_NAME)->limit(1), 'nombre_tercero')
            ->selectSub(fn (Builder $q): Builder => $q->from('tesopagotercerosvigant_retenciones as r')->whereColumn('r.id_egreso', 'e.id_pago')->selectRaw('COALESCE(SUM(r.valor), 0)'), 'retenido')
            ->orderByDesc('e.id_pago');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }
        $cash = $this->cashAccount();

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->id_pago,
                'date' => (string) $row->fecha,
                'third_party' => (string) $row->tercero,
                'third_party_name' => trim((string) $row->nombre_tercero),
                'concept' => (string) $row->concepto,
                'account' => (string) $row->banco,
                'payment' => FormaPago::LABELS[self::paymentType($row, $cash)] ?? 'Banco',
                'document' => (string) $row->cheque.$row->transferencia,
                'value' => round((float) $row->valor, 2),
                'withheld' => round((float) $row->retenido, 2),
                'net' => round((float) $row->valor - (float) $row->retenido, 2),
                'status' => (string) $row->estado,
                'status_label' => EgresoNoPresupuestalDetail::STATUSES[$row->estado] ?? (string) $row->estado,
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(EgresoNoPresupuestalSearch $search): array
    {
        $totals = array_fill_keys(array_keys(EgresoNoPresupuestalDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('e.estado, COUNT(*) AS total, SUM(e.valor) AS amount')->groupBy('e.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->amount, 2)];
        }

        return $totals;
    }

    /**
     * Las cuentas contables de las que ha salido dinero, con su nombre, para el
     * filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        return $this->db->table('tesopagotercerosvigant')->where('banco', '<>', '')->distinct()->orderBy('banco')->pluck('banco')
            ->map(function (mixed $account): array {
                $bank = $this->bank((string) $account);

                return ['code' => (string) $account, 'name' => $bank === null ? $this->names->account((string) $account) : trim($bank['number'].' '.$bank['holder_name'])];
            })
            ->all();
    }

    /**
     * Las retenciones y los ingresos que se han pagado, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function paidConcepts(): array
    {
        $incomes = $this->db->table('tesoingresos')->pluck('nombre', 'codigo')->all();
        $concepts = [];
        foreach ($this->db->table('tesopagotercerosvigant_det as d')->join('tesopagotercerosvigant as e', 'e.id_pago', '=', 'd.id_pago')
            ->selectRaw('DISTINCT d.tipo, d.movimiento, e.fecha >= ? AS es_codigo', [RetencionGuardada::CODES_SINCE])
            ->where('d.movimiento', '<>', '')->get() as $row) {
            $movement = (string) $row->movimiento;
            if ($row->tipo === EgresoLinea::WITHHOLDING) {
                $definition = array_find($this->definitions(), static fn (RetencionDefinicion $item): bool => ($row->es_codigo ? $item->code : $item->id) === $movement);
                if ($definition !== null) {
                    $concepts['R-'.$definition->code] = $definition->name;
                }
            } elseif ($row->tipo === EgresoLinea::INCOME) {
                $concepts['I-'.$movement] = (string) ($incomes[$movement] ?? '');
            }
        }
        uksort($concepts, strnatcmp(...));

        return array_map(static fn (string $code, string $name): array => ['code' => $code, 'name' => $name], array_keys($concepts), $concepts);
    }

    /**
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesopagotercerosvigant')->where('id_pago', '<', $number)->max('id_pago');
        $next = $this->db->table('tesopagotercerosvigant')->where('id_pago', '>', $number)->min('id_pago');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    public function find(int $number): ?EgresoNoPresupuestalDetail
    {
        $header = $this->db->table('tesopagotercerosvigant')->where('id_pago', $number)->first();
        if ($header === null) {
            return null;
        }
        $type = self::paymentType($header, $this->cashAccount());
        $bank = in_array($type, [FormaPago::MEDIUM, FormaPago::CASH], true) ? null : $this->bank((string) $header->banco);
        $resolutionDate = (string) $header->fecha_resolucion;

        return new EgresoNoPresupuestalDetail(
            $number,
            (string) $header->fecha,
            (string) $header->estado,
            (string) $header->concepto,
            (string) $header->tercero,
            $this->names->thirdParty((string) $header->tercero),
            (string) $header->modopago === EgresoNoPresupuestal::WITHOUT_FUNDS ? EgresoNoPresupuestal::WITHOUT_FUNDS : EgresoNoPresupuestal::WITH_FUNDS,
            $type,
            $bank['account'] ?? (string) $header->banco,
            $bank['number'] ?? '',
            match (true) {
                $type === FormaPago::MEDIUM => (string) $this->db->table('tesomediodepago')->where('id', $header->mediopago)->value('nombre'),
                $bank !== null => $bank['holder_name'],
                default => $this->names->account((string) $header->banco),
            },
            (string) $header->cheque.$header->transferencia,
            (string) $header->mediopago,
            (string) $header->numero_resolucion,
            str_starts_with($resolutionDate, '0000') ? '' : $resolutionDate,
            (string) $header->archivo,
            round((float) $header->valor, 2),
            $this->lines($number, (string) $header->fecha, (string) $header->cc),
            $this->withholdings($number),
            (new LiquidacionRepository($this->db))->accountingEntries(EgresoNoPresupuestalRecorder::VOUCHER_TYPE, $number),
            $this->budget($number),
        );
    }

    /**
     * @return list<array{kind: string, code: string, name: string, account: string, cost_center: string, cost_center_name: string, value: float}>
     */
    private function lines(int $number, string $date, string $headerCostCenter): array
    {
        $rows = $this->db->table('tesopagotercerosvigant_det')->where('id_pago', $number)->orderBy('id')->get()->all();
        $costCenters = $this->db->table('centrocosto')->pluck('nombre', 'id_cc')->all();
        $stored = new RetencionGuardada($this->definitions(), $this->incomeAccounts());

        return array_map(function (object $row) use ($date, $headerCostCenter, $costCenters, $stored): array {
            $code = (string) $row->movimiento;
            $kind = (string) $row->tipo;
            $withholding = $kind === EgresoLinea::WITHHOLDING ? $stored->find($code, (string) $row->cuenta, $date) : null;
            $costCenter = (string) $row->cc !== '' ? (string) $row->cc : $headerCostCenter;

            return [
                'kind' => $kind,
                'code' => $withholding->code ?? $code,
                'name' => $kind === EgresoLinea::INCOME
                    ? (string) $this->db->table('tesoingresos')->where('codigo', $code)->value('nombre')
                    : ($withholding->name ?? ''),
                'account' => (string) $row->cuenta,
                'cost_center' => $costCenter,
                'cost_center_name' => (string) ($costCenters[$costCenter] ?? ''),
                'value' => (float) $row->valor,
            ];
        }, $rows);
    }

    /**
     * @return list<array{account: string, source: string, section: string, medium: string, expenseValidity: string, value: float}>
     */
    private function budget(int $number): array
    {
        return array_map(static fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'source' => (string) $row->fuente,
            'section' => (string) $row->seccion_presupuestal,
            'medium' => (string) $row->medio_pago,
            'expenseValidity' => (string) $row->vigencia_gasto,
            'value' => (float) $row->valor,
        ], $this->db->table('pptoretencionotrosegresos')->where('idrecibo', $number)->where('tipo', EgresoNoPresupuestalRecorder::BUDGET_TYPE)->orderBy('id')->get()->all());
    }

    /**
     * @return list<array{id: string, code: string, name: string, value: float, is_own: bool}>
     */
    private function withholdings(int $number): array
    {
        $definitions = array_column($this->definitions(), null, 'id');

        return array_map(static fn (object $row): array => [
            'id' => (string) $row->id_retencion,
            'code' => ($definitions[$row->id_retencion] ?? null)->code ?? (string) $row->id_retencion,
            'name' => ($definitions[$row->id_retencion] ?? null)->name ?? '',
            'value' => (float) $row->valor,
            'is_own' => ($definitions[$row->id_retencion] ?? null)?->isOwn() ?? false,
        ], $this->db->table('tesopagotercerosvigant_retenciones')->where('id_egreso', $number)->orderBy('id')->get()->all());
    }

    /**
     * Con qué se pagó. Los viejos no lo guardaban: lo dice el número que tengan.
     */
    private static function paymentType(object $row, string $cash): string
    {
        return match (true) {
            (string) $row->modopago === EgresoNoPresupuestal::WITHOUT_FUNDS => FormaPago::MEDIUM,
            (string) $row->cheque !== '' => FormaPago::CHEQUE,
            (string) $row->transferencia !== '' => FormaPago::TRANSFER,
            $cash !== '' && (string) $row->banco === $cash => FormaPago::CASH,
            default => '',
        };
    }

    /**
     * La cuenta bancaria de esa cuenta contable, aunque ya esté cerrada. Los
     * egresos de antes de 2018 la guardaron con dos dígitos menos en la última
     * parte (11100514 es 111005014).
     *
     * @return array{account: string, number: string, holder_name: string}|null
     */
    private function bank(string $account): ?array
    {
        $candidates = strlen($account) === 8 ? [$account, substr($account, 0, -2).'0'.substr($account, -2)] : [$account];
        $row = $this->db->table('tesobancosctas')->whereIn('cuenta', $candidates)->first(['cuenta', 'ncuentaban', 'tercero']);

        return $row === null ? null : ['account' => (string) $row->cuenta, 'number' => (string) $row->ncuentaban, 'holder_name' => $this->names->thirdParty((string) $row->tercero)];
    }

    private function cashAccount(): string
    {
        return trim((string) $this->db->table('tesoparametros')->value('cuentacaja'));
    }

    /**
     * Las cuentas que ha tenido cada concepto de ingreso de las retenciones.
     *
     * @return array<string, list<string>>
     */
    private function incomeAccounts(): array
    {
        $accounts = [];
        foreach ($this->db->table('conceptoscontables_det')->select('codigo', 'cuenta')->distinct()->where('modulo', '4')->where('tipo', CuentasConcepto::INCOME)->where('cuenta', '<>', '')->get() as $row) {
            $accounts[(string) $row->codigo][] = (string) $row->cuenta;
        }

        return $accounts;
    }

    /**
     * @return list<RetencionDefinicion>
     */
    private function definitions(): array
    {
        return $this->definitions ??= RetencionDefiniciones::forConnection($this->db)->all();
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(EgresoNoPresupuestalSearch $search): Builder
    {
        $query = $this->db->table('tesopagotercerosvigant as e');
        if ($search->number !== null) {
            return $query->where('e.id_pago', $search->number);
        }

        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('e.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('e.fecha', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(e.valor, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->account !== '') {
            $query->where('e.banco', $search->account);
        }
        if ($search->paid !== '') {
            $this->paying($query, $search->paid);
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any
                ->where('e.concepto', 'like', $like)
                ->orWhere('e.tercero', 'like', $like)
                ->orWhere('e.cheque', 'like', $like)
                ->orWhere('e.transferencia', 'like', $like)
                ->orWhere('e.numero_resolucion', 'like', $like)
                ->orWhereExists(static fn (Builder $q): Builder => $q->from('terceros as t')->selectRaw('1')->whereColumn('t.cedulanit', 'e.tercero')->whereRaw(EgresoCatalog::THIRD_PARTY_NAME.' LIKE ?', [$like])));
        }

        return $query;
    }

    /**
     * Los que pagan esa retención o ese ingreso. Una retención va por id en los
     * viejos y por código en los nuevos (RetencionGuardada).
     */
    private function paying(Builder $query, string $paid): void
    {
        [$kind, $code] = explode('-', $paid, 2) + ['', ''];
        $id = $kind === EgresoLinea::WITHHOLDING
            ? array_find($this->definitions(), static fn (RetencionDefinicion $definition): bool => $definition->code === $code)->id ?? ''
            : $code;
        $query->whereExists(static fn (Builder $q): Builder => $q->from('tesopagotercerosvigant_det as d')->selectRaw('1')
            ->whereColumn('d.id_pago', 'e.id_pago')
            ->where('d.tipo', $kind)
            ->whereRaw('d.movimiento = IF(e.fecha >= ?, ?, ?)', [RetencionGuardada::CODES_SINCE, $code, $id]));
    }
}
