<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;

/**
 * Reads unclassified collections (`tesosinidentificar`, movement 201) as
 * teso-buscasinidentificar.php and teso-editasinidentificar.php did.
 */
final class RecaudoRepository
{
    /** El estado que se muestra, como RecaudoDetail::shownStatus(). */
    private const string SHOWN_STATUS = "IF(t.estado IN ('S', 'P'), IF(i.active IS NULL, 'S', 'I'), t.estado)";

    private const string THIRD_PARTY_NAME = "CONCAT_WS(' ', NULLIF(p.nombre1, ''), NULLIF(p.nombre2, ''), NULLIF(p.apellido1, ''), NULLIF(p.apellido2, ''), NULLIF(p.razonsocial, ''))";

    /**
     * @param  LegacyNames  $names  and $catalog stay on mysqli, as the voucher transactions use them
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
        private readonly RecaudoCatalog $catalog,
    ) {
    }

    /**
     * Una página de los recaudos, del número más nuevo al más viejo, con
     * cuántos son en total. Solo los del movimiento 201: uno reversado sale una
     * vez.
     *
     * @return array{rows: list<array{number: string, date: string, concept: string, third_party: string, third_party_name: string, bank_account_number: string, identification: string, value: float, status: string, status_label: string}>, total: int, amount: float}
     */
    public function search(RecaudoSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->whereRaw(self::SHOWN_STATUS.' = ?', [$search->status]);
        }
        $totals = (array) (clone $query)->selectRaw('COUNT(*) AS total, SUM(IF('.self::SHOWN_STATUS." IN ('S', 'I'), t.valortotal, 0)) AS amount")->get()->first();

        $query->select('t.id_recaudo', 't.fecha', 't.concepto', 't.tercero', 't.ncuentaban', 'i.active', 'i.latest')
            ->selectRaw('CAST(t.valortotal AS CHAR) AS valortotal')
            ->selectRaw(self::SHOWN_STATUS.' AS shown')
            ->orderByDesc('t.id_recaudo');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => array_map(fn (array $row): array => [
                'number' => $this->number($row['id_recaudo']),
                'date' => (string) $row['fecha'],
                'concept' => (string) $row['concepto'],
                'third_party' => (string) $row['tercero'],
                'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
                'bank_account_number' => (string) $row['ncuentaban'],
                // Uno pendiente puede tener una identificación anulada: no se muestra.
                'identification' => $row['shown'] === RecaudoDetail::IDENTIFIED ? (string) ($row['active'] ?? $row['latest'] ?? '') : '',
                'value' => (float) $row['valortotal'],
                'status' => (string) $row['shown'],
                'status_label' => RecaudoDetail::STATUSES[$row['shown']] ?? (string) $row['shown'],
            ], $this->rows($query)),
            'total' => (int) $totals['total'],
            'amount' => (float) ($totals['amount'] ?? 0),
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
        $totals = array_fill_keys(array_keys(RecaudoDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        $rows = $this->rows($this->matching($search)->selectRaw(self::SHOWN_STATUS.' AS shown, COUNT(*) AS total, SUM(t.valortotal) AS amount')->groupBy('shown'));
        foreach ($rows as $row) {
            $totals[(string) $row['shown']] = ['count' => (int) $row['total'], 'amount' => (float) $row['amount']];
        }

        return $totals;
    }

    /**
     * Las cuentas bancarias que tienen recaudos, con el nombre de su titular,
     * para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        $rows = $this->rows($this->db->table('tesosinidentificar as t')
            ->leftJoin('tesobancosctas as b', 'b.ncuentaban', '=', 't.ncuentaban')
            ->where('t.tipo_mov', '201')
            ->where('t.ncuentaban', '<>', '')
            ->selectRaw('t.ncuentaban, MIN(b.tercero) AS holder')
            ->groupBy('t.ncuentaban')
            ->orderBy('t.ncuentaban'));

        return array_map(fn (array $row): array => ['code' => (string) $row['ncuentaban'], 'name' => $this->names->thirdParty((string) $row['holder'])], $rows);
    }

    /**
     * El número del último recaudo, que abre Ver sin número; 0 si no hay.
     */
    public function latest(): int
    {
        return (int) $this->db->table('tesosinidentificar')->where('tipo_mov', '201')->max('id_recaudo');
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado, cada uno con el ingreso
     * identificado activo y el último que tuvo.
     */
    private function matching(RecaudoSearch $search): Builder
    {
        $identifications = $this->db->table('tesoidentificar')
            ->selectRaw("idcomp, MAX(IF(estado IN ('S', 'P'), id, NULL)) AS active, MAX(id) AS latest")
            ->where('tipo_mov', '201')
            ->groupBy('idcomp');
        $query = $this->db->table('tesosinidentificar as t')->leftJoinSub($identifications, 'i', 'i.idcomp', '=', 't.id_recaudo')->where('t.tipo_mov', '201');
        if ($search->number !== null) {
            return $query->where('t.id_recaudo', $search->number);
        }

        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('t.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('t.fecha', '<=', $search->dateTo));
        }
        if ($search->identification !== null) {
            $query->whereExists(static fn (Builder $q): Builder => $q->from('tesoidentificar as x')->selectRaw('1')->whereColumn('x.idcomp', 't.id_recaudo')->where('x.tipo_mov', '201')->where('x.id', $search->identification));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(t.valortotal, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->account !== '') {
            $query->where('t.ncuentaban', $search->account);
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static function (Builder $any) use ($search, $like): void {
                $any->where('t.concepto', 'like', $like)
                    ->orWhere('t.tercero', 'like', $like)
                    ->orWhereExists(static fn (Builder $q): Builder => $q->from('terceros as p')->selectRaw('1')->whereColumn('p.cedulanit', 't.tercero')->whereRaw(self::THIRD_PARTY_NAME.' LIKE ?', [$like]));
                if (ctype_digit($search->text)) {
                    $any->orWhere('t.id_recaudo', $search->text)->orWhere('i.active', $search->text);
                }
            });
        }

        return $query;
    }

    /**
     * The collections before and after this number, for the arrows of the
     * Ver screen, or null at either end.
     *
     * @return array{previous: ?string, next: ?string}
     */
    public function neighbors(string $number): array
    {
        $row = (array) $this->db->query()
            ->selectSub(fn (Builder $previous): Builder => $previous->from('tesosinidentificar')->selectRaw('MAX(id_recaudo)')->where('tipo_mov', '201')->where('id_recaudo', '<', $number), 'previous')
            ->selectSub(fn (Builder $next): Builder => $next->from('tesosinidentificar')->selectRaw('MIN(id_recaudo)')->where('tipo_mov', '201')->where('id_recaudo', '>', $number), 'next')
            ->get()
            ->first();

        return [
            'previous' => $row['previous'] === null ? null : $this->number($row['previous']),
            'next' => $row['next'] === null ? null : $this->number($row['next']),
        ];
    }

    /**
     * The collection as the Ver screen showed it, or null when it does not
     * exist. The bank is read from the active account with its number, as
     * the screen did; the vigencia is the collection's own, not the user's.
     * The identification of the collection is added, to link to it.
     */
    public function find(string $number): ?RecaudoDetail
    {
        $header = $this->first($this->db->table('tesosinidentificar')
            ->select('id_recaudo', 'fecha', 'vigencia', 'ncuentaban', 'concepto', 'tercero', 'cc', 'estado')
            ->where('id_recaudo', $number)
            ->where('tipo_mov', '201')
            ->limit(1));
        if ($header === null) {
            return null;
        }

        $bank = $this->first($this->db->table('terceros as TB1')
            ->select('TB3.nombre', 'TB2.cuenta')
            ->join('tesobancosctas as TB2', 'TB2.tercero', '=', 'TB1.cedulanit')
            ->join('cuentasnicsp as TB3', 'TB3.cuenta', '=', 'TB2.cuenta')
            ->where('TB2.estado', 'S')
            ->where('TB2.ncuentaban', (string) $header['ncuentaban'])
            ->limit(1)) ?? [];

        $lines = array_map(fn (array $row): array => [
            'code' => (string) $row['ingreso'],
            'name' => $this->catalog->incomeName((string) $row['ingreso']),
            'value' => (string) $row['valor'],
        ], $this->rows($this->db->table('tesosinidentificar_det')
            ->select('ingreso')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->where('id_recaudo', $number)
            ->where('tipo_mov', '201')
            ->orderBy('id_det')));

        $costCenter = (string) $header['cc'];
        $voucher = $this->first($this->db->table('tesoidentidicadoscont')->select('comprobante')->where('id_identificado', $number))['comprobante'] ?? null;
        $manual = RecaudoDetail::manualState((string) $header['estado'], $voucher === null ? null : (string) $voucher);
        $thirdParty = (string) $header['tercero'];
        $identification = $this->first($this->db->table('tesoidentificar')
            ->select('id')
            ->selectRaw("estado IN ('S', 'P') AS is_active")
            ->where('idcomp', $number)
            ->where('tipo_mov', '201')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->limit(1));

        return new RecaudoDetail(
            $this->number($header['id_recaudo']),
            (string) $header['fecha'],
            (string) $header['vigencia'],
            (string) $header['estado'],
            (string) $header['concepto'],
            $thirdParty,
            $this->names->thirdParty($thirdParty),
            $costCenter,
            (string) ($this->first($this->db->table('centrocosto')->select('nombre')->where('id_cc', $costCenter)->limit(1))['nombre'] ?? ''),
            (string) $header['ncuentaban'],
            (string) ($bank['nombre'] ?? ''),
            (string) ($bank['cuenta'] ?? ''),
            $lines,
            $manual['mode'],
            $manual['voucher'],
            $identification === null ? null : (string) $identification['id'],
            (bool) ($identification['is_active'] ?? false),
            (new LiquidacionRepository($this->db))->accountingEntries(RecaudoRecorder::VOUCHER_TYPE, (int) $number),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function first(Builder $query): ?array
    {
        $row = $query->get()->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * The FLOAT ids as the legacy screens printed them (1 rather than 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
