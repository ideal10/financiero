<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee las distribuciones CONPES como ccp-buscadistribucionconpes.php y
 * ccp-editadistribucionconpes.php.
 *
 * Se conserva a propósito, con su test: las líneas salen en el orden en que
 * se guardaron. Cambia: la búsqueda lista también los anulados (con su
 * estado) y el valor de cada documento; el número se busca exacto (la
 * legacy buscaba "contiene", y 1 traía 1, 10, 21…).
 */
final class DistribucionConpesRepository
{
    private const string THIRD_PARTY_NAME = "COALESCE(NULLIF(t.razonsocial, ''), CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, '')), '')";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return array{rows: list<array{number: int, date: string, concept: string, value: float, status: string, status_label: string}>, total: int}
     */
    public function search(DistribucionConpesSearch $search): array
    {
        $total = (int) $this->filtered($search)->count();
        $query = $this->filtered($search)
            ->select('c.id_conpes', 'c.fecha', 'c.nombre_conpes', 'c.estado')
            ->selectSub(fn (Builder $sum): Builder => $sum->from('presuconpes_det as d')->selectRaw('COALESCE(SUM(d.valor), 0)')->whereColumn('d.id_conpes', 'c.id_conpes'), 'valor')
            ->orderByDesc('c.id_conpes');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(fn (object $row): array => [
                'number' => (int) $row->id_conpes,
                'date' => (string) $row->fecha,
                'concept' => (string) $row->nombre_conpes,
                'value' => (float) $row->valor,
                'status' => (string) $row->estado,
                'status_label' => DistribucionConpesDetail::STATUSES[(string) $row->estado] ?? 'Anulado',
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    public function find(int $number): ?DistribucionConpesDetail
    {
        $header = $this->db->table('presuconpes')->where('id_conpes', $number)->first();
        if ($header === null) {
            return null;
        }

        $lines = $this->db->table('presuconpes_det as d')
            ->leftJoin('tesoingresos as i', 'i.codigo', '=', 'd.codigo')
            ->leftJoin('centrocosto as cc', 'cc.id_cc', '=', 'd.cc')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'd.tercero')
            ->select('d.tipomov', 'd.codigo', 'd.tercero', 'd.cc', 'd.valor')
            ->selectRaw("COALESCE(i.nombre, '') AS nombre_ingreso, COALESCE(cc.nombre, '') AS nombre_cc")
            ->selectRaw(self::THIRD_PARTY_NAME.' AS nombre_tercero')
            ->where('d.id_conpes', $number)->orderBy('d.id_det')->get()->all();

        $entries = $this->db->table('comprobante_det as d')
            ->leftJoin('cuentasnicsp as n', 'n.cuenta', '=', 'd.cuenta')
            ->select('d.cuenta', 'd.tercero', 'd.centrocosto', 'd.detalle', 'd.valdebito', 'd.valcredito')
            ->selectRaw("COALESCE(n.nombre, '') AS nombre")
            ->where('d.tipo_comp', DistribucionConpesRecorder::VOUCHER_TYPE)->where('d.numerotipo', $number)->orderBy('d.id_det')->get()->all();

        return new DistribucionConpesDetail(
            $number,
            (string) $header->fecha,
            (string) $header->vigencia,
            (string) $header->nombre_conpes,
            (string) $header->estado,
            array_map(fn (object $line): array => [
                'movement' => (string) $line->tipomov,
                'movement_label' => NuevaDistribucionConpes::MOVEMENTS[(string) $line->tipomov] ?? (string) $line->tipomov,
                'income' => (string) $line->codigo,
                'income_name' => (string) $line->nombre_ingreso,
                'third_party' => (string) $line->tercero,
                'third_party_name' => (string) $line->nombre_tercero,
                'cost_center' => (string) $line->cc,
                'cost_center_name' => (string) $line->nombre_cc,
                'value' => (float) $line->valor,
            ], $lines),
            array_map(fn (object $entry): array => [
                'account' => (string) $entry->cuenta,
                'name' => (string) $entry->nombre,
                'third_party' => (string) $entry->tercero,
                'cost_center' => (string) $entry->centrocosto,
                'detail' => (string) $entry->detalle,
                'debit' => (float) $entry->valdebito,
                'credit' => (float) $entry->valcredito,
            ], $entries),
        );
    }

    /**
     * Los números existentes más cercanos, antes y después.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('presuconpes')->where('id_conpes', '<', $number)->max('id_conpes');
        $next = $this->db->table('presuconpes')->where('id_conpes', '>', $number)->min('id_conpes');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    private function filtered(DistribucionConpesSearch $search): Builder
    {
        $query = $this->db->table('presuconpes as c');
        if ($search->number !== '') {
            $query->where('c.id_conpes', $search->number);
        }
        if ($search->text !== '') {
            $query->where('c.nombre_conpes', 'like', '%'.$search->text.'%');
        }
        if ($search->filtersByDate()) {
            $query->whereBetween('c.fecha', [$search->from, $search->to]);
        }
        if ($search->status !== '') {
            $query->where('c.estado', $search->status);
        }

        return $query;
    }
}
