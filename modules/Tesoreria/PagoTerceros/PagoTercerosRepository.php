<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;

/**
 * Lee los pagos de recaudo a terceros (`tesopagoterceros` y `…_det`).
 *
 * Hasta julio de 2026, un pago ajustado a miles guardó en `valor` lo liquidado
 * y no lo pagado: por eso el valor se redondea al leerlo. En los que ya lo
 * guardan ajustado no cambia nada.
 */
final class PagoTercerosRepository
{
    private const string PAID = "ROUND(IF(p.ajuste = '1', ROUND(p.valor, -3), p.valor), 2)";

    /** @var list<array{code: string, name: string}>|null */
    private ?array $paidConcepts = null;

    /**
     * @param  LegacyNames  $names  sigue en mysqli, como las transacciones de los comprobantes
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
        private readonly PagoTercerosCatalog $catalog,
        private readonly PagoTercerosLiquidacion $settlement,
    ) {
    }

    /**
     * Una página, del más nuevo al más viejo, y cuántos son.
     *
     * @return array{rows: list<array{number: int, date: string, from: string, to: string, third_party: string, third_party_name: string, concept: string, account: string, payment: string, document: string, value: float, status: string, status_label: string}>, total: int}
     */
    public function search(PagoTercerosSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('p.estado', $search->status);
        }
        $total = (clone $query)->count();

        $query->select('p.*')
            ->selectRaw(self::PAID.' AS pagado')
            ->selectSub(fn (Builder $q): Builder => $q->from('terceros as t')->whereColumn('t.cedulanit', 'p.tercero')->selectRaw(EgresoCatalog::THIRD_PARTY_NAME)->limit(1), 'nombre_tercero')
            ->orderByDesc('p.id_pago');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }
        $cash = $this->catalog->cashAccount();

        return [
            'rows' => array_map(static function (object $row) use ($cash): array {
                $period = PeriodoPagado::fromRow((array) $row);

                return [
                    'number' => (int) $row->id_pago,
                    'date' => (string) $row->fecha,
                    'from' => $period->from,
                    'to' => $period->to,
                    'third_party' => (string) $row->tercero,
                    'third_party_name' => trim((string) $row->nombre_tercero),
                    'concept' => (string) $row->concepto,
                    'account' => (string) $row->banco,
                    'payment' => FormaPago::LABELS[self::paymentType($row, $cash)] ?? 'Banco',
                    'document' => (string) $row->cheque.$row->transferencia,
                    'value' => (float) $row->pagado,
                    'status' => (string) $row->estado,
                    'status_label' => PagoTercerosDetail::STATUSES[$row->estado] ?? (string) $row->estado,
                ];
            }, $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(PagoTercerosSearch $search): array
    {
        $totals = array_fill_keys(array_keys(PagoTercerosDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('p.estado, COUNT(*) AS total, SUM('.self::PAID.') AS amount')->groupBy('p.estado')->get() as $row) {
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
        return $this->db->table('tesopagoterceros')->where('banco', '<>', '')->distinct()->orderBy('banco')->pluck('banco')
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
        if ($this->paidConcepts !== null) {
            return $this->paidConcepts;
        }
        $concepts = [];
        foreach ($this->db->table('tesopagoterceros_det')->select('tipo', 'movimiento')->distinct()->get() as $row) {
            $concept = $this->catalog->concept((string) $row->tipo, (string) $row->movimiento);
            if ($concept !== null) {
                $concepts[] = ['code' => "{$concept->kind}-{$concept->movement}", 'name' => $concept->label()];
            }
        }
        usort($concepts, static fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return $this->paidConcepts = $concepts;
    }

    /**
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesopagoterceros')->where('id_pago', '<', $number)->max('id_pago');
        $next = $this->db->table('tesopagoterceros')->where('id_pago', '>', $number)->min('id_pago');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * El último número; 0 si no hay ninguno.
     */
    public function latest(): int
    {
        return (int) $this->db->table('tesopagoterceros')->max('id_pago');
    }

    public function find(int $number): ?PagoTercerosDetail
    {
        $row = $this->db->table('tesopagoterceros as p')->where('p.id_pago', $number)->select('p.*')->selectRaw(self::PAID.' AS pagado')->first();
        if ($row === null) {
            return null;
        }
        $type = self::paymentType($row, $this->catalog->cashAccount());
        $bank = $type === FormaPago::CASH ? null : $this->bank((string) $row->banco);

        return new PagoTercerosDetail(
            $number,
            (string) $row->fecha,
            (string) $row->estado,
            (string) $row->concepto,
            (string) $row->tercero,
            $this->names->thirdParty((string) $row->tercero),
            PeriodoPagado::fromRow((array) $row),
            $type,
            $bank['account'] ?? (string) $row->banco,
            $bank['number'] ?? '',
            $bank['holder_name'] ?? $this->names->account((string) $row->banco),
            (string) $row->cheque.$row->transferencia,
            (string) $row->ajuste === '1',
            (float) $row->pagado,
            $this->settlement->stored($number),
            (new LiquidacionRepository($this->db))->accountingEntries(PagoTercerosRecorder::VOUCHER_TYPE, $number),
        );
    }

    /**
     * Con qué se pagó: lo dice el número que tenga. Los de julio a diciembre de
     * 2026 no lo guardaron.
     */
    private static function paymentType(object $row, string $cash): string
    {
        return match (true) {
            (string) $row->cheque !== '' => FormaPago::CHEQUE,
            (string) $row->transferencia !== '' => FormaPago::TRANSFER,
            $cash !== '' && (string) $row->banco === $cash => FormaPago::CASH,
            default => '',
        };
    }

    /**
     * La cuenta bancaria de esa cuenta contable, aunque ya esté cerrada. Los
     * pagos de antes de 2018 la guardaron con un dígito menos en la última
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

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(PagoTercerosSearch $search): Builder
    {
        $query = $this->db->table('tesopagoterceros as p');
        if ($search->number !== null) {
            return $query->where('p.id_pago', $search->number);
        }

        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('p.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('p.fecha', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw(self::PAID.' = ROUND(?, 2)', [$search->value]);
        }
        if ($search->account !== '') {
            $query->where('p.banco', $search->account);
        }
        if ($search->paid !== '') {
            [$kind, $movement] = explode('-', $search->paid, 2) + ['', ''];
            $query->whereExists(static fn (Builder $q): Builder => $q->from('tesopagoterceros_det as d')->selectRaw('1')
                ->whereColumn('d.id_pago', 'p.id_pago')->where('d.tipo', $kind)->where('d.movimiento', $movement));
        }
        if ($search->document !== null) {
            $query->whereExists(static fn (Builder $q): Builder => $q->from('tesopagoterceros_det as d')->selectRaw('1')
                ->whereColumn('d.id_pago', 'p.id_pago')->where('d.consecutivo', $search->document));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any
                ->where('p.concepto', 'like', $like)
                ->orWhere('p.tercero', 'like', $like)
                ->orWhere('p.cheque', 'like', $like)
                ->orWhere('p.transferencia', 'like', $like)
                ->orWhereExists(static fn (Builder $q): Builder => $q->from('terceros as t')->selectRaw('1')->whereColumn('t.cedulanit', 'p.tercero')->whereRaw(EgresoCatalog::THIRD_PARTY_NAME.' LIKE ?', [$like])));
        }

        return $query;
    }
}
