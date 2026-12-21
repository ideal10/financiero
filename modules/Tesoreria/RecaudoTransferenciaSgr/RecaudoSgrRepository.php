<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the SGR transfer collections (movement 101) as
 * teso-buscarecaudotransferenciasgr.php and teso-editarecaudotransferenciasgr.php
 * did.
 *
 * Kept on purpose, each with a test: the search lists every collection
 * whatever its state, newest first, with the header's `valortotal`; Ver
 * totals the income lines; a withholding that is no longer active shows no
 * name (buscaretencion() read active ones only); the budget tab
 * (`pptoingtranpptosgr`, which the current screen no longer writes) lists
 * the rows of the USER's fiscal year, not the collection's, and names each
 * account from `pptocuentas` of that year.
 */
final class RecaudoSgrRepository
{
    private const string THIRD_PARTY_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return array{rows: list<array{number: int, concept: string, date: string, third_party: string, third_party_name: string, value: float, status: string, status_label: string}>, total: int}
     */
    public function search(RecaudoSgrSearch $search): array
    {
        $total = (int) $this->filtered($search)->count();
        $query = $this->filtered($search)
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'r.tercero')
            ->select('r.id_recaudo', 'r.concepto', 'r.fecha', 'r.tercero', 'r.valortotal', 'r.estado')
            ->selectRaw("COALESCE(".self::THIRD_PARTY_NAME.", '') AS nombre_tercero")
            ->orderByDesc('r.id_recaudo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(fn (object $row): array => [
                'number' => (int) $row->id_recaudo,
                'concept' => (string) $row->concepto,
                'date' => (string) $row->fecha,
                'third_party' => (string) $row->tercero,
                'third_party_name' => (string) $row->nombre_tercero,
                'value' => (float) $row->valortotal,
                'status' => (string) $row->estado,
                'status_label' => RecaudoSgrDetail::STATUSES[(string) $row->estado] ?? (string) $row->estado,
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * @param  string  $userFiscalYear  the fiscal year the budget tab is read for
     */
    public function find(int $number, string $userFiscalYear): ?RecaudoSgrDetail
    {
        $header = $this->db->table('tesorecaudotransferenciasgr as r')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'r.tercero')
            ->leftJoin('centrocosto as cc', 'cc.id_cc', '=', 'r.cc')
            ->select('r.*')
            ->selectRaw("COALESCE(".self::THIRD_PARTY_NAME.", '') AS nombre_tercero, COALESCE(cc.nombre, '') AS nombre_cc")
            ->where('r.id_recaudo', $number)->where('r.tipo_mov', RecaudoSgrRecorder::MOVEMENT)->first();
        if ($header === null) {
            return null;
        }

        $account = $this->db->table('tesobancosctas')->where('ncuentaban', (string) $header->ncuentaban)->orderByDesc('cuenta')->value('cuenta');
        $holderName = $this->db->table('terceros as t')->where('t.cedulanit', (string) $header->banco)->selectRaw("COALESCE(".self::THIRD_PARTY_NAME.", '') AS nombre")->value('nombre');

        $lines = $this->db->table('tesorecaudotransferenciasgr_det as d')
            ->leftJoin('tesomediodepago as m', 'm.id', '=', 'd.ingreso')
            ->select('d.ingreso', 'd.valor')->selectRaw("COALESCE(m.nombre, '') AS nombre")
            ->where('d.id_recaudo', $number)->orderBy('d.id_det')->get()->all();

        $discounts = $this->db->table('tesorecaudotransferenciaretencionsgr as r')
            ->leftJoin('tesoretenciones as w', function ($join): void {
                $join->on('w.id', '=', 'r.descuento')->where('w.estado', '=', 'S');
            })
            ->select('r.descuento', 'r.valor')->selectRaw("COALESCE(w.nombre, '') AS nombre")
            ->where('r.id_recaudo', $number)->orderBy('r.id')->get()->all();

        $budget = $this->db->table('pptoingtranpptosgr')->select('cuenta', 'valor')
            ->where('idrecibo', $number)->where('vigencia', $userFiscalYear)->where('cuenta', '!=', '')
            ->orderBy('id')->get()->all();

        return new RecaudoSgrDetail(
            $number,
            (string) $header->fecha,
            (string) $header->vigencia,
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
                'holder_name' => (string) ($holderName ?? ''),
            ],
            array_map(fn (object $line): array => ['code' => (string) $line->ingreso, 'name' => (string) $line->nombre, 'value' => (float) $line->valor], $lines),
            array_map(fn (object $row): array => ['code' => (string) $row->descuento, 'name' => (string) $row->nombre, 'value' => (float) $row->valor], $discounts),
            array_map(fn (object $row): array => [
                'account' => (string) $row->cuenta,
                'name' => $this->budgetAccountName((string) $row->cuenta, $userFiscalYear),
                'value' => (float) $row->valor,
            ], $budget),
        );
    }

    /**
     * The closest collections before and after.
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
     * buscacuentapres(): the name of the last `pptocuentas` row of the
     * account in the fiscal year (as its start or end year).
     */
    private function budgetAccountName(string $account, string $fiscalYear): string
    {
        $names = $this->db->table('pptocuentas')->where('cuenta', $account)
            ->where(fn (Builder $query): Builder => $query->where('vigencia', $fiscalYear)->orWhere('vigenciaf', $fiscalYear))
            ->pluck('nombre')->all();

        return $names === [] ? '' : (string) end($names);
    }

    private function filtered(RecaudoSgrSearch $search): Builder
    {
        $query = $this->db->table('tesorecaudotransferenciasgr as r')->where('r.id_recaudo', '>', -1)->where('r.tipo_mov', RecaudoSgrRecorder::MOVEMENT);
        if ($search->number !== '') {
            $query->where('r.id_recaudo', 'like', '%'.$search->number.'%');
        }
        if ($search->concept !== '') {
            $query->where('r.concepto', 'like', '%'.$search->concept.'%');
        }
        if ($search->from !== '') {
            $query->whereBetween('r.fecha', [$search->from, $search->to]);
        }

        return $query;
    }
}
