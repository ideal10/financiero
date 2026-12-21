<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the liquidations the reversal screens list: the pending ones Crear
 * offers, as the legacy Reversion*Model::getAllLiquidacionesPendientes() did,
 * and the reversed ones of Buscar and Ver.
 *
 * Kept on purpose, each with a test:
 * - Crear offers the liquidations in S joined to `terceros` with an inner
 *   join, so one whose third party does not exist is not offered;
 * - a transfer liquidation with any row in `tesorecaudotransferencia`
 *   (whatever its state) is not offered;
 * - the liquidation's lines are joined to `tesoingresos` with an inner join,
 *   so a line whose code does not exist is not shown.
 *
 * A reversal made before this screen keeps its date and concept in the 301
 * row of the liquidation (ingresos internos and transferencia); Buscar and
 * Ver read them from there when the 101 row has none.
 */
final class ReversionRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * One page of the liquidations Crear may reverse, newest first, and how
     * many there are.
     *
     * @return array{rows: list<Liquidacion>, total: int}
     */
    public function pending(TipoLiquidacion $type, ReversionSearch $search): array
    {
        $query = $this->db->table($type->table().' as l')
            ->join('terceros as t', 'l.tercero', '=', 't.cedulanit')
            ->where('l.estado', 'S');
        if ($type->hasMovementType()) {
            $query->where('l.tipo_mov', '101');
        }
        if ($type->excludesCollected()) {
            $query->whereNotExists(fn (Builder $collection): Builder => $collection->from('tesorecaudotransferencia as c')->whereColumn('c.idcomp', 'l.id_recaudo'));
        }
        $this->filterByText($query, $search->text, 'l.concepto');

        $total = (int) (clone $query)->count();
        $query->select('l.id_recaudo', 'l.fecha', 'l.tercero', 'l.valortotal', 'l.concepto')
            ->selectRaw(self::thirdPartyName('t').' AS nombre_tercero')
            ->orderByDesc('l.id_recaudo');
        $this->paginate($query, $search);

        return [
            'rows' => array_map(Liquidacion::fromRow(...), $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * The liquidation's lines in the order they were saved, with the name of
     * their income code.
     *
     * @return list<array{code: string, name: string, value: float}>
     */
    public function lines(TipoLiquidacion $type, int $number): array
    {
        $rows = $this->db->table($type->linesTable().' as d')
            ->join('tesoingresos as i', 'd.ingreso', '=', 'i.codigo')
            ->select('d.ingreso', 'i.nombre', 'd.valor')
            ->where('d.id_recaudo', $number)
            ->orderBy('d.id_det')
            ->get()->all();

        return array_map(fn (object $row): array => [
            'code' => (string) $row->ingreso,
            'name' => (string) $row->nombre,
            'value' => (float) $row->valor,
        ], $rows);
    }

    /**
     * One page of the reversed liquidations, newest first, and how many
     * there are. The dates filter the reversal's date.
     *
     * @return array{rows: list<array{number: int, date: string, third_party: string, third_party_name: string, value: float, concept: string, reversal_date: string, reversal_concept: string}>, total: int}
     */
    public function search(TipoLiquidacion $type, ReversionSearch $search): array
    {
        $query = $this->reversed($type);
        if ($search->filtersByDate()) {
            $query->whereRaw($this->reversalDate($type).' BETWEEN ? AND ?', [$search->dateFrom, $search->dateTo]);
        }
        $this->filterByText($query, $search->text, 'l.concepto', $this->reversalConcept($type));

        $total = (int) (clone $query)->count();
        $this->selectReversal($query, $type)->orderByDesc('l.id_recaudo');
        $this->paginate($query, $search);

        return [
            'rows' => array_map(fn (object $row): array => [
                ...Liquidacion::fromRow($row)->toArray(),
                'reversal_date' => (string) ($row->fecha_reversion_vista ?? ''),
                'reversal_concept' => (string) ($row->concepto_reversion_vista ?? ''),
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * The reversed liquidation, or null when it does not exist or is not
     * reversed.
     */
    public function find(TipoLiquidacion $type, int $number): ?Reversion
    {
        $row = $this->selectReversal($this->reversed($type), $type)->where('l.id_recaudo', $number)->first();
        if ($row === null) {
            return null;
        }

        return new Reversion(
            Liquidacion::fromRow($row),
            (string) ($row->fecha_reversion_vista ?? ''),
            (string) ($row->concepto_reversion_vista ?? ''),
            $this->lines($type, $number),
            $this->accountingEntries($type, $number),
        );
    }

    /**
     * The reversed liquidations before and after this one, for Ver's arrows.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(TipoLiquidacion $type, int $number): array
    {
        $previous = $this->reversed($type)->where('l.id_recaudo', '<', $number)->max('l.id_recaudo');
        $next = $this->reversed($type)->where('l.id_recaudo', '>', $number)->min('l.id_recaudo');

        return [
            'previous' => $previous === null ? null : (int) $previous,
            'next' => $next === null ? null : (int) $next,
        ];
    }

    /**
     * The reversal voucher's lines, with the NICSP name of each account or
     * "Cuenta no creada".
     *
     * @return list<array{account: string, name: string, third_party: string, cost_center: string, detail: string, debit: float, credit: float}>
     */
    private function accountingEntries(TipoLiquidacion $type, int $number): array
    {
        $rows = $this->db->table('comprobante_det as c')
            ->select('c.cuenta', 'c.tercero', 'c.centrocosto', 'c.detalle', 'c.valdebito', 'c.valcredito')
            ->selectSub(fn (Builder $name): Builder => $name->from('cuentasnicsp as n')->select('n.nombre')->whereColumn('n.cuenta', 'c.cuenta')->limit(1), 'nombre')
            ->where('c.tipo_comp', $type->reversalVoucherType())
            ->where('c.numerotipo', $number)
            ->orderBy('c.id_det')
            ->get()->all();

        return array_map(fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'name' => (string) $row->nombre !== '' ? (string) $row->nombre : 'Cuenta no creada',
            'third_party' => (string) $row->tercero,
            'cost_center' => (string) $row->centrocosto,
            'detail' => (string) $row->detalle,
            'debit' => (float) $row->valdebito,
            'credit' => (float) $row->valcredito,
        ], $rows);
    }

    /**
     * The liquidations in R (their 101 row), with the legacy 301 row of the
     * same number when there is one.
     */
    private function reversed(TipoLiquidacion $type): Builder
    {
        $query = $this->db->table($type->table().' as l')->where('l.estado', 'R');
        if ($type->hasMovementType()) {
            $query->where('l.tipo_mov', '101')
                ->leftJoin($type->table().' as r', function ($join): void {
                    $join->on('r.id_recaudo', '=', 'l.id_recaudo')->where('r.tipo_mov', '=', '301');
                });
        }

        return $query;
    }

    private function selectReversal(Builder $query, TipoLiquidacion $type): Builder
    {
        return $query->select('l.id_recaudo', 'l.fecha', 'l.tercero', 'l.valortotal', 'l.concepto')
            ->selectSub(
                fn (Builder $name): Builder => $name->from('terceros as t')->selectRaw(self::thirdPartyName('t'))->whereColumn('t.cedulanit', 'l.tercero')->limit(1),
                'nombre_tercero',
            )
            ->selectRaw($this->reversalDate($type).' AS fecha_reversion_vista')
            ->selectRaw($this->reversalConcept($type).' AS concepto_reversion_vista');
    }

    private function reversalDate(TipoLiquidacion $type): string
    {
        return $type->hasMovementType() ? 'COALESCE(l.fecha_reversion, r.fecha)' : 'l.fecha_reversion';
    }

    private function reversalConcept(TipoLiquidacion $type): string
    {
        return $type->hasMovementType() ? 'COALESCE(l.concepto_reversion, r.concepto)' : 'l.concepto_reversion';
    }

    /**
     * The text finds the liquidation by number, by the start of the third
     * party's document or by a piece of the concept columns given.
     */
    private function filterByText(Builder $query, string $text, string ...$concepts): void
    {
        if ($text === '') {
            return;
        }

        $like = '%'.addcslashes($text, '%_\\').'%';
        $query->where(function (Builder $where) use ($text, $like, $concepts): void {
            if (preg_match('/^\d+$/', $text) === 1) {
                $where->orWhere('l.id_recaudo', (int) $text);
            }
            $where->orWhere('l.tercero', 'like', addcslashes($text, '%_\\').'%');
            foreach ($concepts as $concept) {
                $where->orWhereRaw($concept.' LIKE ?', [$like]);
            }
        });
    }

    private function paginate(Builder $query, ReversionSearch $search): void
    {
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }
    }

    /**
     * The company name, or the joined names when it has none, as the legacy query built it.
     */
    private static function thirdPartyName(string $alias): string
    {
        return "CASE WHEN {$alias}.razonsocial IS NULL OR {$alias}.razonsocial = '' THEN CONCAT({$alias}.nombre1, ' ', {$alias}.nombre2, ' ', {$alias}.apellido1, ' ', {$alias}.apellido2) ELSE {$alias}.razonsocial END";
    }
}
