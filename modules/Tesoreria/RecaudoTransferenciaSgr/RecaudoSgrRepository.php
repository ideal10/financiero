<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;

/**
 * Lee los recaudos por transferencia SGR (movimiento 101).
 *
 * La afectación presupuestal (`pptoingtranpptosgr`) la escribe Contabilidad ›
 * Reflejar, no el recaudo. Se muestra la de la vigencia del recaudo; la página
 * vieja buscaba la del usuario, así que en un recaudo de otro año no salía.
 */
final class RecaudoSgrRepository
{
    private const string THIRD_PARTY_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Una página de los recaudos, del más nuevo al más viejo, con cuántos son
     * en total.
     *
     * @return array{rows: list<array{number: int, date: string, concept: string, third_party: string, third_party_name: string, bank_account_number: string, destination_label: string, value: float, withheld: float, status: string, status_label: string}>, total: int}
     */
    public function search(RecaudoSgrSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('r.estado', $search->status);
        }
        $total = $query->count();
        $query->select('r.id_recaudo', 'r.concepto', 'r.fecha', 'r.tercero', 'r.ncuentaban', 'r.destino', 'r.valortotal', 'r.estado')
            ->selectRaw(self::thirdPartyName('r.tercero').' AS nombre_tercero')
            ->selectRaw('(SELECT COALESCE(SUM(w.valor), 0) FROM tesorecaudotransferenciaretencionsgr w WHERE w.id_recaudo = r.id_recaudo) AS retenido')
            ->orderByDesc('r.id_recaudo');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->id_recaudo,
                'date' => (string) $row->fecha,
                'concept' => (string) $row->concepto,
                'third_party' => (string) $row->tercero,
                'third_party_name' => (string) $row->nombre_tercero,
                'bank_account_number' => (string) $row->ncuentaban,
                'destination_label' => NuevoRecaudoSgr::DESTINATIONS[(string) $row->destino] ?? '',
                'value' => (float) $row->valortotal,
                'withheld' => (float) $row->retenido,
                'status' => (string) $row->estado,
                'status_label' => RecaudoSgrDetail::STATUSES[(string) $row->estado] ?? (string) $row->estado,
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
    public function statusTotals(RecaudoSgrSearch $search): array
    {
        $totals = array_fill_keys(array_keys(RecaudoSgrSearch::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('r.estado, COUNT(*) AS cantidad, SUM(r.valortotal) AS valor')->groupBy('r.estado')->get()->all() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->cantidad, 'amount' => (float) $row->valor];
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
        return array_map(static fn (object $row): array => ['code' => (string) $row->ncuentaban, 'name' => (string) $row->titular], $this->db->table('tesorecaudotransferenciasgr as r')
            ->where('r.tipo_mov', RecaudoSgrRecorder::MOVEMENT)->where('r.ncuentaban', '<>', '')
            ->selectRaw('r.ncuentaban, MAX('.self::thirdPartyName('r.banco').') AS titular')
            ->groupBy('r.ncuentaban')->orderBy('r.ncuentaban')->get()->all());
    }

    public function find(int $number): ?RecaudoSgrDetail
    {
        $header = $this->db->table('tesorecaudotransferenciasgr as r')
            ->select('r.*')
            ->selectRaw(self::thirdPartyName('r.tercero').' AS nombre_tercero')
            ->selectRaw(self::thirdPartyName('r.banco').' AS nombre_banco')
            ->selectRaw("COALESCE((SELECT cc.nombre FROM centrocosto cc WHERE cc.id_cc = r.cc LIMIT 1), '') AS nombre_cc")
            ->where('r.id_recaudo', $number)->where('r.tipo_mov', RecaudoSgrRecorder::MOVEMENT)->first();
        if ($header === null) {
            return null;
        }
        $fiscalYear = (string) $header->vigencia;
        $account = $this->db->table('tesobancosctas')->where('ncuentaban', (string) $header->ncuentaban)->orderByDesc('cuenta')->value('cuenta');

        $lines = $this->db->table('tesorecaudotransferenciasgr_det as d')
            ->leftJoin('tesomediodepago as m', 'm.id', '=', 'd.ingreso')
            ->select('d.ingreso', 'd.valor')->selectRaw("COALESCE(m.nombre, '') AS nombre")
            ->where('d.id_recaudo', $number)->orderBy('d.id_det')->get()->all();

        $discounts = $this->db->table('tesorecaudotransferenciaretencionsgr as r')
            ->leftJoin('tesoretenciones as w', 'w.id', '=', 'r.descuento')
            ->select('r.valor')->selectRaw("COALESCE(w.codigo, r.descuento) AS codigo, COALESCE(w.nombre, '') AS nombre")
            ->where('r.id_recaudo', $number)->orderBy('r.id')->get()->all();

        $budget = $this->db->table('pptoingtranpptosgr')->select('cuenta', 'valor')
            ->where('idrecibo', $number)->where('vigencia', $fiscalYear)->where('cuenta', '!=', '')
            ->orderBy('id')->get()->all();

        return new RecaudoSgrDetail(
            $number,
            (string) $header->fecha,
            $fiscalYear,
            (string) $header->concepto,
            (string) $header->destino,
            (string) $header->cc,
            (string) $header->nombre_cc,
            (string) $header->tercero,
            (string) $header->nombre_tercero,
            (string) $header->estado,
            [
                'number' => (string) $header->ncuentaban,
                'account' => (string) ($account ?? ''),
                'holder' => (string) $header->banco,
                'holder_name' => (string) $header->nombre_banco,
            ],
            array_map(fn (object $line): array => ['code' => (string) $line->ingreso, 'name' => (string) $line->nombre, 'value' => (float) $line->valor], $lines),
            array_map(fn (object $row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->nombre, 'value' => (float) $row->valor], $discounts),
            array_map(fn (object $row): array => [
                'account' => (string) $row->cuenta,
                'name' => $this->budgetAccountName((string) $row->cuenta, $fiscalYear),
                'value' => (float) $row->valor,
            ], $budget),
            (new LiquidacionRepository($this->db))->accountingEntries(RecaudoSgrRecorder::VOUCHER_TYPE, $number),
        );
    }

    /**
     * El recaudo anterior y el siguiente, para las flechas de Ver.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $headers = fn (): Builder => $this->db->table('tesorecaudotransferenciasgr')->where('tipo_mov', RecaudoSgrRecorder::MOVEMENT);
        $previous = $headers()->where('id_recaudo', '<', $number)->max('id_recaudo');
        $next = $headers()->where('id_recaudo', '>', $number)->min('id_recaudo');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * El nombre de la última fila de `pptocuentas` de la cuenta en esa vigencia
     * (como inicial o final), igual que buscacuentapres().
     */
    private function budgetAccountName(string $account, string $fiscalYear): string
    {
        $names = $this->db->table('pptocuentas')->where('cuenta', $account)
            ->where(fn (Builder $query): Builder => $query->where('vigencia', $fiscalYear)->orWhere('vigenciaf', $fiscalYear))
            ->pluck('nombre')->all();

        return $names === [] ? '' : (string) end($names);
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(RecaudoSgrSearch $search): Builder
    {
        $query = $this->db->table('tesorecaudotransferenciasgr as r')->where('r.tipo_mov', RecaudoSgrRecorder::MOVEMENT);
        if ($search->number !== null) {
            return $query->where('r.id_recaudo', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('r.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('r.fecha', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(r.valortotal, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->destination !== '') {
            $query->where('r.destino', $search->destination);
        }
        if ($search->account !== '') {
            $query->where('r.ncuentaban', $search->account);
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any->where('r.concepto', 'like', $like)
                ->orWhere('r.tercero', 'like', $like)
                ->orWhereRaw(self::thirdPartyName('r.tercero').' LIKE ?', [$like]));
        }

        return $query;
    }

    /**
     * El nombre del tercero de esa columna: uno solo aunque el documento esté
     * repetido, y '' si no está.
     */
    private static function thirdPartyName(string $column): string
    {
        return 'COALESCE((SELECT '.self::THIRD_PARTY_NAME." FROM terceros t WHERE t.cedulanit = {$column} LIMIT 1), '')";
    }
}
