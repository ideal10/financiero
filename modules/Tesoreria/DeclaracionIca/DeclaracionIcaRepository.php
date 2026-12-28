<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionIca;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee las declaraciones de ICA (`tesoindustria`) y sus recibos de caja. La
 * fila '401' de una reversión no es otra declaración: se deja por fuera.
 */
final readonly class DeclaracionIcaRepository
{
    /** Los recibos de caja que pagan una declaración de ICA (`tesoreciboscaja.tipo`). */
    public const string RECEIPT_TYPE = '2';

    /** Los recibos que no cuentan: anulados y reversados. */
    public const array VOID_STATUSES = ['N', 'R'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página, de la última a la primera, y cuántas son.
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function search(DeclaracionIcaSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->whereRaw(EstadoDeclaracion::SQL.' = ?', [$search->status]);
        }
        $total = (clone $query)->count();

        $query->select('i.id_industria', 'i.fecha', 'i.ageliquidado', 'i.tercero', 'i.valortotal', 'i.ncuotas', 'p.recibido', 'p.recibos')
            ->selectRaw(TerceroRecord::nameSql('t').' AS nombre_tercero, '.EstadoDeclaracion::SQL.' AS estado_pago')
            ->orderByDesc('i.id_industria');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }
        $rows = $query->get();
        $activities = (new ActividadesIca($this->db))->of($rows->map(static fn (object $row): int => (int) $row->id_industria)->all());

        return [
            'rows' => array_values($rows->map(static fn (object $row): array => [
                'number' => (int) $row->id_industria,
                'date' => (string) $row->fecha,
                'tax_year' => (string) $row->ageliquidado,
                'third_party' => (string) $row->tercero,
                'third_party_name' => trim((string) $row->nombre_tercero),
                'activities' => implode(' - ', array_column($activities[(int) $row->id_industria] ?? [], 'code')),
                'value' => (float) $row->valortotal,
                'received' => round((float) $row->recibido, 2),
                'receipts' => (string) $row->recibos,
                'installments' => (int) $row->ncuotas,
                'status' => (string) $row->estado_pago,
                'status_label' => EstadoDeclaracion::from((string) $row->estado_pago)->label(),
            ])->all()),
            'total' => $total,
        ];
    }

    /**
     * Cuántas hay en cada estado, con los demás filtros de la búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(DeclaracionIcaSearch $search): array
    {
        $totals = array_fill_keys(array_keys(EstadoDeclaracion::labels()), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw(EstadoDeclaracion::SQL.' AS estado_pago, COUNT(*) AS total, SUM(i.valortotal) AS valor')->groupBy('estado_pago')->get() as $row) {
            $totals[(string) $row->estado_pago] = ['count' => (int) $row->total, 'amount' => round((float) $row->valor, 2)];
        }

        return $totals;
    }

    /**
     * Los años gravables que se han declarado, del último al primero.
     *
     * @return list<string>
     */
    public function taxYears(): array
    {
        return $this->db->table('tesoindustria')->where('ageliquidado', '<>', '')->distinct()->orderByDesc('ageliquidado')->pluck('ageliquidado')->map(strval(...))->all();
    }

    /**
     * La declaración completa, para Ver.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $number): ?array
    {
        $row = $this->declarations()->where('i.id_industria', $number)->select('i.*', 'p.recibido')
            ->selectRaw(TerceroRecord::nameSql('t').' AS nombre_tercero, '.EstadoDeclaracion::SQL.' AS estado_pago')->first();
        if ($row === null) {
            return null;
        }
        $status = EstadoDeclaracion::from((string) $row->estado_pago);
        $document = (string) $row->tercero;
        $receipts = $this->receipts($number);
        $activities = new ActividadesIca($this->db);
        $own = $activities->of([$number])[$number] ?? [];
        $names = $activities->names(array_column($own, 'code'));
        $received = round((float) $row->recibido, 2);

        return [
            'number' => $number,
            'date' => (string) $row->fecha,
            'tax_year' => (string) $row->ageliquidado,
            'status' => $status->value,
            'status_label' => $status->label(),
            'kind' => match ((string) $row->tipo) {
                '2' => 'Declaración',
                '3' => trim("Corrección {$row->numcorreccion}"),
                '4' => 'Clausura',
                '5' => 'Vigencia anterior',
                '6' => 'Declaración inicial',
                default => '',
            },
            'income_type' => ['01' => 'Actividades comerciales', '02' => 'Actividades industriales', '03' => 'Actividades de servicio'][(string) $row->tipoingreso] ?? '',
            'third_party' => $document,
            'third_party_name' => trim((string) $row->nombre_tercero),
            'contact' => (new ContribuyentesIca($this->db))->of([$document])[$document] ?? ContribuyentesIca::NO_DATA,
            'is_consortium' => $row->consorciounion === 'S',
            'is_trust' => $row->actividadespat === 'S',
            'establishments' => (int) $row->nestablecimientos,
            'installments' => (int) $row->ncuotas,
            'value' => (float) $row->valortotal,
            'received' => $received,
            'balance' => $status === EstadoDeclaracion::Anulada ? 0.0 : max(0.0, round((float) $row->valortotal - $received, 2)),
            'reversal_date' => (string) ($row->fecha_reversion ?? ''),
            'reversal_reason' => trim((string) ($row->concepto_reversion ?? '')),
            'base' => RenglonesDeclaracion::base($this->db->table('tesoindustria_gra')->where('id_industria', $number)->first()),
            'activities' => array_map(static fn (array $activity): array => [...$activity, 'name' => $names[$activity['code']] ?? ''], $own),
            'settlement' => RenglonesDeclaracion::settlement($this->db->table('tesoindustria_det')->where('id_industria', $number)->first(), (float) $row->valortotal),
            'penalties' => array_values($this->db->table('tesoindustria_san')->where('id_industria', $number)->orderBy('idsanciones')->get()
                ->map(static fn (object $penalty): array => ['name' => trim((string) $penalty->dndescuentos), 'rate' => (float) $penalty->dporcentajes, 'value' => (float) $penalty->ddesvalores])->all()),
            'receipts' => $receipts,
            'notices' => $this->notices((string) $row->estado, $status, array_filter($receipts, static fn (array $receipt): bool => $receipt['is_active'])),
        ];
    }

    /**
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesoindustria')->where('id_industria', '<', $number)->max('id_industria');
        $next = $this->db->table('tesoindustria')->where('id_industria', '>', $number)->min('id_industria');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * @return list<array{number: int, date: string, value: float, is_active: bool}>
     */
    private function receipts(int $number): array
    {
        return array_values($this->db->table('tesoreciboscaja')->where('tipo', self::RECEIPT_TYPE)->where('id_recaudo', $number)->orderBy('id_recibos')->get()
            ->map(static fn (object $row): array => [
                'number' => (int) $row->id_recibos,
                'date' => (string) $row->fecha,
                'value' => (float) $row->valor,
                'is_active' => ! in_array($row->estado, self::VOID_STATUSES, true),
            ])->all());
    }

    /**
     * Lo que no cuadra entre la declaración y sus recibos.
     *
     * @param  array<int, array{number: int, date: string, value: float, is_active: bool}>  $receipts  los activos
     * @return list<string>
     */
    private function notices(string $stored, EstadoDeclaracion $status, array $receipts): array
    {
        $numbers = implode(', ', array_column($receipts, 'number'));

        return match (true) {
            $receipts === [] => [],
            $status === EstadoDeclaracion::Anulada => ["La declaración está anulada, pero sigue activo su recibo de caja {$numbers}."],
            $stored === 'S' && $status === EstadoDeclaracion::Pagada => ["Ya está pagada con el recibo de caja {$numbers}, pero el sistema la guarda como pendiente y Recibo de Caja la vuelve a ofrecer. No la cobre otra vez."],
            default => [],
        };
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado.
     */
    private function matching(DeclaracionIcaSearch $search): Builder
    {
        $query = $this->declarations();
        if ($search->number !== null) {
            return $query->where('i.id_industria', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('i.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('i.fecha', '<=', $search->dateTo));
        }
        if ($search->receipt !== null) {
            $query->whereExists(static fn (Builder $receipt): Builder => $receipt->from('tesoreciboscaja as r')->selectRaw('1')
                ->whereColumn('r.id_recaudo', 'i.id_industria')->where('r.tipo', self::RECEIPT_TYPE)->where('r.id_recibos', $search->receipt));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(i.valortotal, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->taxYear !== '') {
            $query->where('i.ageliquidado', $search->taxYear);
        }
        if ($search->activity !== '') {
            $query->whereExists(static fn (Builder $activity): Builder => $activity->from('tesoindustria_ciiu as c')->selectRaw('1')
                ->whereColumn('c.id_industria', 'i.id_industria')->where('c.codigociiu', $search->activity));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any->where('i.tercero', 'like', $like)->orWhereRaw(TerceroRecord::nameSql('t').' LIKE ?', [$like]));
        }

        return $query;
    }

    /**
     * Las declaraciones con su tercero y lo recibido en sus recibos activos.
     */
    private function declarations(): Builder
    {
        $paid = $this->db->table('tesoreciboscaja')->where('tipo', self::RECEIPT_TYPE)->whereNotIn('estado', self::VOID_STATUSES)
            ->selectRaw("id_recaudo, SUM(valor) AS recibido, GROUP_CONCAT(id_recibos ORDER BY id_recibos SEPARATOR ', ') AS recibos")->groupBy('id_recaudo');

        return $this->db->table('tesoindustria as i')
            ->leftJoinSub($paid, 'p', 'p.id_recaudo', '=', 'i.id_industria')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'i.tercero')
            ->where('i.tipo_mov', '<>', '401');
    }
}
