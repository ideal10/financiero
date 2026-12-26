<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee las liquidaciones de las pantallas de reversión: las pendientes que
 * ofrece Crear y las reversadas de Buscar y Ver.
 *
 * Las reversiones hechas antes de estas pantallas guardan su fecha y su
 * concepto en la fila 301 de la liquidación (ingresos internos y
 * transferencia): se toman de allí cuando la fila 101 no los tiene.
 */
final class ReversionRepository
{
    /** Cuántas liquidaciones muestra como máximo la ventana de Crear. */
    public const int PENDING_LIMIT = 100;

    /** La razón social o, si no tiene, sus nombres y apellidos. */
    private const string THIRD_PARTY_NAME = "IF(COALESCE(t.razonsocial, '') = '', TRIM(REGEXP_REPLACE(CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2), ' +', ' ')), t.razonsocial)";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Las liquidaciones que se pueden reversar, de la más nueva a la más
     * vieja: en S y sin un cobro vigente. El texto busca por número o por
     * tercero y concepto.
     *
     * @return list<Liquidacion>
     */
    public function pending(TipoLiquidacion $type, string $text = ''): array
    {
        $query = $this->pendingOf($type);
        $this->filterByText($query, $text, 'l.concepto');

        return array_map(Liquidacion::fromRow(...), $this->selectLiquidation($query)->orderByDesc('l.id_recaudo')->limit(self::PENDING_LIMIT)->get()->all());
    }

    /**
     * La liquidación, si se puede reversar.
     */
    public function pendingLiquidation(TipoLiquidacion $type, int $number): ?Liquidacion
    {
        $row = $this->selectLiquidation($this->pendingOf($type))->where('l.id_recaudo', $number)->first();

        return $row === null ? null : Liquidacion::fromRow($row);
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
            ->select('d.ingreso', 'd.valor')
            ->selectSub(fn (Builder $name): Builder => $name->from('tesoingresos as i')->select('i.nombre')->whereColumn('i.codigo', 'd.ingreso')->limit(1), 'nombre')
            ->where('d.id_recaudo', $number)
            ->orderBy('d.id_det')
            ->get()->all();

        return array_map(fn (object $row): array => [
            'code' => (string) $row->ingreso,
            'name' => (string) ($row->nombre ?? 'Ingreso no creado'),
            'value' => (float) $row->valor,
        ], $rows);
    }

    /**
     * Una página de las reversadas, de la más nueva a la más vieja, con
     * cuántas hay y cuánto suman.
     *
     * @return array{rows: list<array{number: int, date: string, third_party: string, third_party_name: string, value: float, concept: string, reversal_date: string, reversal_concept: string}>, total: int, amount: float}
     */
    public function search(TipoLiquidacion $type, ReversionSearch $search): array
    {
        $query = $this->reversed($type);
        if ($search->number !== null) {
            $query->where('l.id_recaudo', $search->number);
        } else {
            $this->filterByText($query, $search->text, 'l.concepto', $this->reversalConcept($type));
            if ($search->value !== null) {
                $query->whereRaw('ROUND(l.valortotal, 2) = ROUND(?, 2)', [$search->value]);
            }
            if ($search->fiscalYear !== null) {
                $query->whereRaw('YEAR(l.fecha) = ?', [$search->fiscalYear]);
            }
            if ($search->isDateRangeApplied()) {
                if ($search->dateFrom !== '') {
                    $query->whereRaw($this->reversalDate($type).' >= ?', [$search->dateFrom]);
                }
                if ($search->dateTo !== '') {
                    $query->whereRaw($this->reversalDate($type).' <= ?', [$search->dateTo]);
                }
            }
        }

        $totals = (clone $query)->selectRaw('COUNT(*) AS total, SUM(l.valortotal) AS valor')->first();
        $this->selectReversal($query, $type)->orderByDesc('l.id_recaudo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(fn (object $row): array => [
                ...Liquidacion::fromRow($row)->toArray(),
                'reversal_date' => (string) ($row->fecha_reversion_vista ?? ''),
                'reversal_concept' => (string) ($row->concepto_reversion_vista ?? ''),
            ], $query->get()->all()),
            'total' => (int) $totals->total,
            'amount' => round((float) ($totals->valor ?? 0), 2),
        ];
    }

    /**
     * Los años de las liquidaciones reversadas, para el filtro de Buscar.
     *
     * @return list<array{code: string, name: string}>
     */
    public function fiscalYears(TipoLiquidacion $type): array
    {
        $rows = $this->reversed($type)->selectRaw('DISTINCT YEAR(l.fecha) AS vigencia')->orderByDesc('vigencia')->get()->all();

        return array_map(fn (object $row): array => ['code' => (string) $row->vigencia, 'name' => ''], $rows);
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
            $this->db->table('comprobante_cab')->where('tipo_comp', $type->reversalVoucherType())->where('numerotipo', $number)->where('estado', '1')->exists(),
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

    /**
     * Las liquidaciones en S (su fila 101) sin un cobro vigente.
     */
    private function pendingOf(TipoLiquidacion $type): Builder
    {
        $query = $this->db->table($type->table().' as l')->where('l.estado', 'S');
        if ($type->hasMovementType()) {
            $query->where('l.tipo_mov', '101');
        }
        $collections = $type->collections();

        return $query->whereNotExists(fn (Builder $collection): Builder => $collection->from($collections['table'].' as c')
            ->whereColumn('c.'.$collections['column'], 'l.id_recaudo')
            ->whereRaw($collections['condition']));
    }

    private function selectLiquidation(Builder $query): Builder
    {
        return $query->select('l.id_recaudo', 'l.fecha', 'l.tercero', 'l.valortotal', 'l.concepto')
            ->selectSub(
                fn (Builder $name): Builder => $name->from('terceros as t')->selectRaw(self::THIRD_PARTY_NAME)->whereColumn('t.cedulanit', 'l.tercero')->limit(1),
                'nombre_tercero',
            );
    }

    private function selectReversal(Builder $query, TipoLiquidacion $type): Builder
    {
        return $this->selectLiquidation($query)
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
     * El texto busca la liquidación por su número, por el inicio del documento
     * del tercero, por su nombre o por una parte de los conceptos dados.
     */
    private function filterByText(Builder $query, string $text, string ...$concepts): void
    {
        if ($text === '') {
            return;
        }

        $escaped = addcslashes($text, '%_\\');
        $query->where(function (Builder $where) use ($text, $escaped, $concepts): void {
            if (ctype_digit($text)) {
                $where->orWhere('l.id_recaudo', (int) $text);
            }
            $where->orWhere('l.tercero', 'like', $escaped.'%')
                ->orWhereExists(fn (Builder $thirdParty): Builder => $thirdParty->from('terceros as t')->whereColumn('t.cedulanit', 'l.tercero')->whereRaw(self::THIRD_PARTY_NAME.' LIKE ?', ["%{$escaped}%"]));
            foreach ($concepts as $concept) {
                $where->orWhereRaw($concept.' LIKE ?', ["%{$escaped}%"]);
            }
        });
    }
}
