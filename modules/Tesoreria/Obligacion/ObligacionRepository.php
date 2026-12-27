<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Presupuesto\Rp\LineaRp;
use Modules\Tesoreria\Egreso\PagosSql;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;

/**
 * Lee las obligaciones (`tesoordenpago`, movimiento 201). Su reversión, que
 * solo hace la pantalla anterior, es otra fila con el mismo número (401) y no
 * sale: la obligación queda como reversada.
 *
 * Un tercero que ya no existe no la esconde, como pasaba antes en Buscar.
 */
final readonly class ObligacionRepository
{
    public function __construct(
        private Connection $db,
        private LegacyNames $names,
    ) {
    }

    /**
     * El estado que se muestra: el guardado o, en una pendiente que ya tiene
     * egresos y le queda saldo, A (pago parcial).
     */
    private static function status(): string
    {
        return "CASE WHEN o.estado = 'S' AND EXISTS (SELECT 1 FROM tesoegresos AS pago WHERE pago.id_orden = o.id_orden AND pago.tipo_mov = '201' AND pago.estado NOT IN ('N', 'R')) AND ".PagosSql::saldo('o')." > 0 THEN 'A'"
            ." WHEN o.estado IN ('S', 'P', 'R') THEN o.estado ELSE 'N' END";
    }

    /**
     * Una página, de la más nueva a la más vieja, y cuántas son.
     *
     * @return array{rows: list<array{number: int, date: string, rp: int, third_party: string, third_party_name: string, concept: string, value: float, withheld: float, net: float, payment: string, balance: float, status: string, status_label: string}>, total: int}
     */
    public function search(ObligacionSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->whereRaw(self::status().' = ?', [$search->status]);
        }
        $total = (clone $query)->count();
        $query->select('o.id_orden', 'o.fecha', 'o.id_rp', 'o.tercero', 'o.conceptorden', 'o.valorpagar', 'o.valorretenciones')
            ->selectRaw(self::status().' AS estado')
            ->selectSub(static fn (Builder $q): Builder => $q->from('terceros as t')->selectRaw(TerceroRecord::nameSql('t'))->whereColumn('t.cedulanit', 'o.tercero')->limit(1), 'nombre')
            ->selectSub(self::payments(...), 'egreso')
            ->selectRaw(PagosSql::saldoNeto('o').' AS saldo')
            ->orderByDesc('o.id_orden');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->id_orden,
                'date' => (string) $row->fecha,
                'rp' => (int) $row->id_rp,
                'third_party' => (string) $row->tercero,
                'third_party_name' => (string) $row->nombre,
                'concept' => (string) $row->conceptorden,
                'value' => round((float) $row->valorpagar, 2),
                'withheld' => round((float) $row->valorretenciones, 2),
                'net' => round((float) $row->valorpagar - (float) $row->valorretenciones, 2),
                'payment' => $row->egreso === null ? '' : (string) (int) $row->egreso,
                'balance' => in_array($row->estado, ['S', 'A'], true) ? max(0.0, (float) $row->saldo) : 0.0,
                'status' => (string) $row->estado,
                'status_label' => ObligacionDetail::STATUSES[$row->estado],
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
    public function statusTotals(ObligacionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(ObligacionDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw(self::status().' AS visible, COUNT(*) AS total, SUM(o.valorpagar) AS amount')->groupBy('visible')->get() as $row) {
            $totals[(string) $row->visible] = ['count' => (int) $row->total, 'amount' => round((float) $row->amount, 2)];
        }

        return $totals;
    }

    public function find(int $number): ?ObligacionDetail
    {
        $row = $this->db->table('tesoordenpago as o')->where('o.id_orden', $number)->where('o.tipo_mov', '201')->select('o.*')->selectRaw(self::status().' AS estado, '.PagosSql::saldoNeto('o').' AS saldo')->first();
        if ($row === null) {
            return null;
        }
        $entries = (new LiquidacionRepository($this->db))->accountingEntries(ObligacionRecorder::VOUCHER_TYPE, $number);
        $vatEntry = array_values(array_filter($entries, static fn (array $entry): bool => $entry['debit'] > 0 && str_starts_with($entry['detail'], 'Iva descontable')))[0] ?? null;
        $login = (string) $row->user;

        return new ObligacionDetail(
            $number,
            (string) $row->fecha,
            (string) $row->vigencia,
            (int) $row->id_rp,
            (string) $row->tercero,
            $this->names->thirdParty((string) $row->tercero),
            (string) $row->conceptorden,
            round((float) $row->valorpagar, 2),
            round((float) $row->valorretenciones, 2),
            round((float) $row->base, 2),
            round((float) $row->iva, 2),
            $vatEntry['account'] ?? '',
            (string) $row->medio_pago === '2' ? 'SSF' : 'CSF',
            $row->anticipo === 'S',
            $this->db->table('tesoordenpago_comision')->where('orden_id', $number)->orderByDesc('id')->value('comision') === 'S',
            (string) $row->estado,
            $login === '' ? '' : (string) ($this->db->table('usuarios')->where('usu_usu', $login)->value('nom_usu') ?? $login),
            $this->lines($number),
            $this->withholdings($number),
            $this->db->table('tesoordenpago_bases')->where('id_orden', $number)->orderBy('id_ordenbase')->get()
                ->map(static fn (object $base): array => ['order' => (int) $base->id_ordenbase, 'value' => (float) $base->valor])->all(),
            $entries,
            $this->documents($number),
            in_array($row->estado, ['S', 'A'], true) ? max(0.0, (float) $row->saldo) : 0.0,
        );
    }

    /**
     * Los números más cercanos, antes y después.
     *
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $query = fn (): Builder => $this->db->table('tesoordenpago')->where('tipo_mov', '201');
        $previous = $query()->where('id_orden', '<', $number)->max('id_orden');
        $next = $query()->where('id_orden', '>', $number)->min('id_orden');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * Lo que conviene saber del tercero antes de obligar; no impide guardar.
     *
     * @return list<string>
     */
    public function embargoNotices(string $thirdParty): array
    {
        return $this->db->table('teso_notificacion_embargo')->where('cedula', $thirdParty)->where('estado', 'S')->orderByDesc('id')->pluck('concepto')
            ->map(static fn (mixed $concept): string => 'Observaciones asociadas al tercero: '.$concept)->all();
    }

    /**
     * @return list<array{line: LineaRp, account_name: string, debit: string, credit: string}>
     */
    private function lines(int $number): array
    {
        $accounts = [];
        // La pantalla anterior no guardaba aquí el detalle sectorial: van en el mismo orden de los rubros.
        foreach ($this->db->table('tesoordenpago_cuenta')->where('id_orden', $number)->where('tipo_mov', '201')->orderBy('id')->get() as $account) {
            $accounts[RubroRp::accountKey(['cuenta' => $account->rubro] + (array) $account)][] = $account;
        }

        return $this->db->table('tesoordenpago_det')->where('id_orden', $number)->where('tipo_mov', '201')->orderBy('id_det')->get()
            ->map(function (object $row) use (&$accounts): array {
                $line = LineaRp::fromRow(['id_cdpdetalle' => $row->id_det, 'cuenta' => $row->cuentap] + (array) $row);
                $key = RubroRp::accountKey(['cuenta' => $row->cuentap] + (array) $row);
                $account = isset($accounts[$key]) ? array_shift($accounts[$key]) : null;

                return [
                    'line' => $line,
                    'account_name' => (string) $this->db->table('cuentasccpet')->where('codigo', $line->account)->orderByDesc('version')->value('nombre'),
                    'debit' => (string) ($account->cuenta_deb ?? ''),
                    'credit' => (string) ($account->cuenta_cred ?? ''),
                ];
            })->all();
    }

    /**
     * @return list<array{id: string, code: string, name: string, percentage: float, base: float, value: float, on_vat: bool, written: bool}>
     */
    private function withholdings(int $number): array
    {
        $isRoundedToThousands = $this->db->table('configbasica')->value('redondeo_miles') === 'S';

        return $this->db->table('tesoordenpago_retenciones as r')->leftJoin('tesoretenciones as t', 't.id', '=', 'r.id_retencion')
            ->where('r.id_orden', $number)->orderBy('t.codigo')
            ->get(['r.id_retencion', 'r.porcentaje', 'r.base', 'r.valor', 't.codigo', 't.nombre', 't.iva'])
            ->map(static function (object $row) use ($isRoundedToThousands): array {
                // La marca de manual o automático que se guardaba no es de fiar: se compara con el cálculo.
                $calculated = round((float) $row->base * (float) $row->porcentaje / 100, 0);
                $calculated = $isRoundedToThousands ? round($calculated, -3) : $calculated;

                return [
                    'id' => (string) $row->id_retencion,
                    'code' => (string) $row->codigo,
                    'name' => (string) $row->nombre,
                    'percentage' => (float) $row->porcentaje,
                    'base' => round((float) $row->base, 2),
                    'value' => round((float) $row->valor, 2),
                    'on_vat' => (string) $row->iva === '1',
                    'written' => abs($calculated - (float) $row->valor) > 0.004,
                ];
            })->all();
    }

    /**
     * @return list<array{name: string, number: int, date: string, value: float|null}>
     */
    private function documents(int $number): array
    {
        $documents = [];
        foreach ([
            ['Egreso', $this->db->table('tesoegresos')->where('id_orden', $number)->where('tipo_mov', '201')->whereNotIn('estado', ['N', 'R'])->orderBy('id_egreso')->get(['id_egreso as numero', 'fecha', 'valorpago as valor'])],
            ['Legalización de comisión', $this->db->table('teso_legalizacion')->where('cod_obligacion', $number)->where('estado', 'S')->orderBy('consecutivo')->get(['consecutivo as numero', 'fecha'])],
            ['Devolución de comisión', $this->db->table('teso_devolucion_comision')->where('cod_obligacion', $number)->where('estado', 'S')->orderBy('id')->get(['id as numero', 'fecha'])],
        ] as [$name, $rows]) {
            foreach ($rows as $row) {
                $documents[] = ['name' => $name, 'number' => (int) $row->numero, 'date' => (string) $row->fecha, 'value' => isset($row->valor) ? round((float) $row->valor, 2) : null];
            }
        }

        return $documents;
    }

    /** El último egreso vigente que la pagó. */
    private static function payments(Builder $query): Builder
    {
        return $query->from('tesoegresos as e')->selectRaw('MAX(e.id_egreso)')->whereColumn('e.id_orden', 'o.id_orden')->where('e.tipo_mov', '201')->whereNotIn('e.estado', ['N', 'R']);
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado.
     */
    private function matching(ObligacionSearch $search): Builder
    {
        $query = $this->db->table('tesoordenpago as o')->where('o.tipo_mov', '201');
        if ($search->number !== null) {
            return $query->where('o.id_orden', $search->number);
        }

        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('o.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('o.fecha', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw('(ROUND(o.valorpagar, 2) = ROUND(?, 2) OR ROUND(o.valorpagar - o.valorretenciones, 2) = ROUND(?, 2))', [$search->value, $search->value]);
        }
        if ($search->rp !== null) {
            $query->where('o.id_rp', $search->rp);
        }
        if ($search->payment !== null) {
            $query->whereIn('o.id_orden', static fn (Builder $q): Builder => $q->from('tesoegresos')->select('id_orden')->where('id_egreso', $search->payment)->where('tipo_mov', '201'));
        }
        match ($search->kind) {
            'anticipo' => $query->where('o.anticipo', 'S'),
            'comision' => $query->whereIn('o.id_orden', static fn (Builder $q): Builder => $q->from('tesoordenpago_comision')->select('orden_id')->where('comision', 'S')),
            'ssf' => $query->where('o.medio_pago', 2),
            default => null,
        };
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any
                ->where('o.conceptorden', 'like', $like)
                ->orWhere('o.tercero', 'like', $like)
                ->orWhereIn('o.tercero', static fn (Builder $q): Builder => $q->from('terceros as t')->select('t.cedulanit')->whereRaw(TerceroRecord::nameSql('t').' LIKE ?', [$like])));
        }

        return $query;
    }
}
