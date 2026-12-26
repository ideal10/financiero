<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\Reflejo\TrasladoBancario\ContabilizacionTrasladoBancario;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;

/**
 * Lee los traslados bancarios (`tesotraslados_cab`) con sus líneas
 * (`tesotraslados`), solo de la base de la entidad.
 *
 * El movimiento 201 es el traslado; el 401, con el mismo número, su reversión.
 *
 * Diferencia deliberada: la pantalla anterior abría la base de la entidad de
 * origen para poner los nombres, y al centro de costo de otra entidad le ponía el
 * nombre del propio con ese código. Aquí el lado de la otra entidad muestra el
 * código, la cuenta y el banco, sin nombre de centro de costo.
 */
final class TrasladoRepository
{
    /**
     * @param  LegacyNames  $names  sigue en mysqli, como las transacciones de los comprobantes
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
        private readonly TrasladoNetwork $network,
        private readonly TrasladoCatalog $catalog,
    ) {
    }

    /**
     * Una página, del más nuevo al más viejo, con cuántos son.
     *
     * @return array{rows: list<array{number: int, date: string, concept: string, movement: string, transactions: string, origin: string, destination: string, value: float, status: string, status_label: string, is_pending_return: bool}>, total: int}
     */
    public function search(TrasladoSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('c.estado', $search->status);
        }
        $total = (clone $query)->count();

        $query->select('c.id_consignacion', 'c.fecha', 'c.concepto', 'c.estado', 'c.origen', 'd.tipo', 'd.destino', 'd.valor', 'd.origenes', 'd.destinos', 'd.transacciones', 'd.ssf')
            ->orderByDesc('c.id_consignacion');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }
        $rows = $query->get()->all();
        $pending = array_flip(array_column($this->catalog->pendingReturns(), 'number'));

        return [
            'rows' => array_map(fn (object $row): array => [
                'number' => (int) $row->id_consignacion,
                'date' => (string) $row->fecha,
                'concept' => (string) $row->concepto,
                'movement' => $this->movement((string) $row->tipo, (string) $row->origen, (string) $row->destino),
                'transactions' => (string) $row->transacciones,
                'origin' => (string) $row->origenes,
                'destination' => (string) $row->destinos,
                'value' => round((float) $row->valor, 2),
                'status' => (string) $row->estado,
                'status_label' => TrasladoDetail::STATUSES[$row->estado] ?? (string) $row->estado,
                'is_pending_return' => isset($pending[(int) $row->id_consignacion]),
            ], $rows),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(TrasladoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(TrasladoDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('c.estado, COUNT(*) AS total, SUM(d.valor) AS amount')->groupBy('c.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->amount, 2)];
        }

        return $totals;
    }

    /**
     * Las cuentas bancarias que tienen traslados, de origen o de destino, con el
     * nombre del banco, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        $banks = [];
        foreach ([['ncuentaban1', 'tercero1'], ['ncuentaban2', 'tercero2']] as [$account, $holder]) {
            $banks += $this->db->table('tesotraslados')->selectRaw("{$account} AS cuenta, MIN({$holder}) AS tercero")->where($account, '<>', '')->groupBy($account)->pluck('tercero', 'cuenta')->all();
        }
        ksort($banks, SORT_STRING);

        return array_map(
            fn (int|string $number, string $holder): array => ['code' => (string) $number, 'name' => $this->names->thirdParty($holder)],
            array_keys($banks),
            $banks,
        );
    }

    /**
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        // Un traslado viejo quedó con el número 0, que no se puede abrir.
        $previous = $this->db->table('tesotraslados_cab')->where('id_consignacion', '<', $number)->where('id_consignacion', '>', 0)->max('id_consignacion');
        $next = $this->db->table('tesotraslados_cab')->where('id_consignacion', '>', $number)->min('id_consignacion');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    public function find(int $number): ?TrasladoDetail
    {
        $movements = $this->db->table('tesotraslados_cab')->where('id_consignacion', $number)->get()->keyBy('medio_pago');
        $header = $movements->get('201');
        if ($header === null) {
            return null;
        }
        $reversal = $movements->get('401');
        $rows = $this->db->table('tesotraslados')->where('id_trasladocab', $number)->orderBy('id_traslado')->get();
        $type = (string) ($rows->first()?->tipo_traslado ?? '');
        $originCode = (string) $header->origen;
        $isExternal = $type === 'EXT';
        $isIncoming = $isExternal && $this->isForeign($originCode);

        $costCenters = $this->db->table('centrocosto')->pluck('nombre', 'id_cc')->all();
        $accounts = $this->db->table('tesobancosctas')->where('estado', 'S')->pluck('cuenta', 'ncuentaban')->all();
        $side = fn (string $costCenter, string $bankNumber, string $holder, bool $isOwn): array => [
            'cost_center' => $costCenter,
            'cost_center_name' => $isOwn ? (string) ($costCenters[$costCenter] ?? '') : '',
            'account' => $isOwn ? (string) ($accounts[$bankNumber] ?? '') : '',
            'number' => $bankNumber,
            'holder' => $holder,
            'holder_name' => $this->names->thirdParty($holder),
        ];

        return new TrasladoDetail(
            number: $number,
            date: (string) $header->fecha,
            fiscalYear: (string) $header->vigencia,
            status: (string) $header->estado,
            concept: (string) $header->concepto,
            movement: $this->movement($type, $originCode, (string) ($rows->first()?->destino_ext ?? '')),
            isInternal: $rows->isNotEmpty() && $rows->every(static fn (object $row): bool => $row->tipo_traslado === 'INT'),
            counterpart: $isExternal ? (string) $header->descripcion_rev : '',
            userName: (string) $header->user,
            lines: $rows->map(static function (object $row) use ($side, $isExternal, $isIncoming): array {
                $funds = Fondos::fromRow((string) $row->tipo_pago, (string) $row->trasladoSSF);

                return [
                    'transaction' => (string) $row->ntransaccion,
                    'origin' => $side((string) $row->cco, (string) $row->ncuentaban1, (string) $row->tercero1, ! $isIncoming),
                    'destination' => $side((string) $row->ccd, (string) $row->ncuentaban2, (string) $row->tercero2, ! $isExternal || $isIncoming),
                    'funds' => $funds->value,
                    'funds_label' => $funds->label(),
                    // Hay devoluciones viejas que no dicen cuál devuelven.
                    'returns' => $funds === Fondos::Devolucion && (int) $row->idSSF > 0 ? (int) $row->idSSF : null,
                    'value' => (float) $row->valor,
                ];
            })->all(),
            returnedBy: $rows->contains('tipo_pago', 'SSF') ? $this->catalog->returnedBy($number) : null,
            reversal: $reversal === null ? null : ['date' => (string) $reversal->fecha, 'concept' => (string) $reversal->concepto, 'user_name' => (string) $reversal->user],
            accountingEntries: (new LiquidacionRepository($this->db))->accountingEntries(ContabilizacionTrasladoBancario::VOUCHER_TYPE, $number),
        );
    }

    private function movement(string $type, string $originCode, string $destinationCode): string
    {
        return match (true) {
            $type === 'EXT' && $this->isForeign($originCode) => 'De '.$this->network->label($originCode),
            $type === 'EXT' => 'A '.$this->network->label($destinationCode),
            $type === 'INT' => 'Interno',
            // Los anteriores a que se guardara el tipo.
            default => 'Sin definir',
        };
    }

    /**
     * Si salió de otra entidad. Los códigos se comparan como los comparaba la
     * pantalla ("01" y "1" son el mismo).
     */
    private function isForeign(string $originCode): bool
    {
        return $originCode !== '' && $originCode != $this->network->localCode();
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado, con lo que suman sus
     * líneas.
     */
    private function matching(TrasladoSearch $search): Builder
    {
        $lines = $this->db->table('tesotraslados')
            ->selectRaw(
                "id_trasladocab, MAX(tipo_traslado) AS tipo, MAX(destino_ext) AS destino, SUM(valor) AS valor, MAX(tipo_pago = 'SSF') AS ssf, MAX(trasladoSSF = 'S') AS devuelve, "
                ."GROUP_CONCAT(DISTINCT ncuentaban1 ORDER BY id_traslado SEPARATOR ', ') AS origenes, GROUP_CONCAT(DISTINCT ncuentaban2 ORDER BY id_traslado SEPARATOR ', ') AS destinos, GROUP_CONCAT(DISTINCT ntransaccion ORDER BY id_traslado SEPARATOR ', ') AS transacciones",
            )
            ->groupBy('id_trasladocab');
        $query = $this->db->table('tesotraslados_cab as c')->where('c.medio_pago', '201')->leftJoinSub($lines, 'd', 'd.id_trasladocab', '=', 'c.id_consignacion');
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
            $query->whereExists(static fn (Builder $q): Builder => $q->from('tesotraslados as x')->selectRaw('1')->whereColumn('x.id_trasladocab', 'c.id_consignacion')
                ->where(static fn (Builder $any): Builder => $any->where('x.ncuentaban1', $search->account)->orWhere('x.ncuentaban2', $search->account)));
        }
        $this->filterKind($query, $search->kind);
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any
                ->where('c.concepto', 'like', $like)
                ->orWhereExists(static fn (Builder $q): Builder => $q->from('tesotraslados as x')
                    ->selectRaw('1')
                    ->whereColumn('x.id_trasladocab', 'c.id_consignacion')
                    ->where(static fn (Builder $line): Builder => $line->where('x.ntransaccion', 'like', $like)->orWhere('x.ncuentaban1', 'like', $like)->orWhere('x.ncuentaban2', 'like', $like)
                        ->orWhereIn('x.tercero1', static fn (Builder $bank): Builder => $bank->from('terceros')->select('cedulanit')->where('razonsocial', 'like', $like))
                        ->orWhereIn('x.tercero2', static fn (Builder $bank): Builder => $bank->from('terceros')->select('cedulanit')->where('razonsocial', 'like', $like)))));
        }

        return $query;
    }

    private function filterKind(Builder $query, string $kind): void
    {
        $local = $this->network->localCode();
        match ($kind) {
            'interno' => $query->where('d.tipo', 'INT'),
            'salida' => $query->where('d.tipo', 'EXT')->whereIn('c.origen', ['', $local]),
            'entrada' => $query->where('d.tipo', 'EXT')->whereNotIn('c.origen', ['', $local]),
            'ssf' => $query->where('d.ssf', 1),
            'pendiente' => $query->whereIn('c.id_consignacion', array_column($this->catalog->pendingReturns(), 'number')),
            'devolucion' => $query->where('d.devuelve', 1),
            // Como los llama movement(): los que quedaron sin tipo o sin líneas.
            'antiguo' => $query->where(static fn (Builder $any): Builder => $any->where('d.tipo', 'SDF')->orWhereNull('d.tipo')),
            default => null,
        };
    }
}
