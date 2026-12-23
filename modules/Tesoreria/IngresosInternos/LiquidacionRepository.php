<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;

/**
 * Lee las liquidaciones de ingresos internos o de transferencias
 * (OrigenIngreso; movimiento 101, las filas 301 son reversiones viejas) para
 * Buscar, Ver, el PDF y el Excel.
 *
 * Se conserva de la página vieja que una línea cuyo ingreso ya no existe no
 * se muestra. El tercero se nombra por su documento exacto; la página vieja
 * tomaba el primero que empezara igual.
 */
final readonly class LiquidacionRepository
{
    public const string MOVEMENT = '101';

    private const string THIRD_PARTY_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    public function __construct(private Connection $db, private OrigenIngreso $origin = OrigenIngreso::Internos)
    {
    }

    /**
     * Una página de las encontradas, de la más nueva a la más vieja, con
     * cuántas son y cuánto suman las vigentes (activas y pagadas).
     *
     * @return array{rows: list<array{number: int, date: string, concept: string, third_party: string, third_party_name: string, payment: string, value: float, status: string, status_label: string, collection: int|null}>, total: int, amount: float}
     */
    public function search(LiquidacionSearch $search): array
    {
        $totals = $this->filtered($search)->selectRaw("COUNT(*) AS total, SUM(IF(tr.estado IN ('S', 'P'), tr.valortotal, 0)) AS amount")->first();
        $query = $this->filtered($search)
            ->select('tr.id_recaudo', 'tr.fecha', 'tr.concepto', 'tr.tercero', 'tr.valortotal', 'tr.medio_pago', 'tr.estado', 'rec.recaudo')
            ->selectRaw(self::thirdPartyName().' AS nombre')
            ->orderByDesc('tr.id_recaudo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(static function (object $row): array {
                $collection = $row->recaudo === null ? null : (int) $row->recaudo;

                return [
                    'number' => (int) $row->id_recaudo,
                    'date' => (string) $row->fecha,
                    'concept' => (string) $row->concepto,
                    'third_party' => (string) $row->tercero,
                    'third_party_name' => (string) $row->nombre,
                    'payment' => Liquidacion::isWithFunds((string) $row->medio_pago) ? 'CSF' : 'SSF',
                    'value' => (float) $row->valortotal,
                    'status' => (string) $row->estado,
                    'status_label' => Liquidacion::statusLabel((string) $row->estado, $collection),
                    'collection' => $collection,
                ];
            }, $query->get()->all()),
            'total' => (int) ($totals->total ?? 0),
            'amount' => (float) ($totals->amount ?? 0),
        ];
    }

    public function find(int $number): ?Liquidacion
    {
        $row = $this->settlements()
            ->where('tr.id_recaudo', $number)
            ->select('tr.id_recaudo', 'tr.fecha', 'tr.vigencia', 'tr.concepto', 'tr.tercero', 'tr.medio_pago', 'tr.estado', 'rec.recaudo')
            ->selectRaw('CAST(tr.valortotal AS CHAR) AS total, '.self::thirdPartyName().' AS nombre')
            ->first();

        return $row === null ? null : Liquidacion::fromRow($row, $this->lines($number), $this->accountingEntries($this->origin->settlementVoucherType(), $number));
    }

    /**
     * Cuántas hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda. Una activa con recaudo cuenta como pagada.
     *
     * @return array<string, array{count: int, amount: float}> por estado, con todos los de LiquidacionSearch::STATUSES
     */
    public function statusTotals(LiquidacionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(LiquidacionSearch::STATUSES), ['count' => 0, 'amount' => 0.0]);
        $rows = $this->matching($search)
            ->selectRaw("IF(tr.estado = 'S' AND rec.recaudo IS NOT NULL, 'P', tr.estado) AS shown, COUNT(*) AS total, SUM(tr.valortotal) AS amount")
            ->groupBy('shown')->get();
        foreach ($rows as $row) {
            $totals[(string) $row->shown] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /**
     * Las liquidaciones anterior y siguiente, para las flechas de Ver.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $headers = fn (): Builder => $this->db->table($this->origin->settlementTable())->where('tipo_mov', self::MOVEMENT);
        $previous = $headers()->where('id_recaudo', '<', $number)->max('id_recaudo');
        $next = $headers()->where('id_recaudo', '>', $number)->min('id_recaudo');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * El número de la última liquidación, 0 si no hay ninguna.
     */
    public function latest(): int
    {
        return (int) $this->db->table($this->origin->settlementTable())->where('tipo_mov', self::MOVEMENT)->max('id_recaudo');
    }

    /**
     * @return list<LiquidacionLine>
     */
    private function lines(int $number): array
    {
        return array_map(
            LiquidacionLine::fromRow(...),
            $this->db->table($this->origin->settlementTable().'_det as det')
                ->join('tesoingresos as i', 'det.ingreso', '=', 'i.codigo')
                ->leftJoin($this->db->raw(CatalogoDependencias::UNA_POR_CODIGO.' as seccion'), 'det.cc', '=', 'seccion.id_seccion_presupuestal')
                ->where('det.id_recaudo', $number)
                ->orderBy('det.id_det')
                ->selectRaw("det.ingreso, i.nombre AS nombre_ingreso, det.cc, COALESCE(seccion.nombre, '') AS nombre_seccion, det.fuente,
                    COALESCE((SELECT f.nombre FROM ccpet_fuentes_cuipo f WHERE f.codigo_fuente = det.fuente ORDER BY f.id LIMIT 1), '') AS nombre_fuente,
                    CAST(det.valor AS CHAR) AS valor")
                ->get()->all(),
        );
    }

    /**
     * Las líneas de un comprobante, en el orden en que se guardaron.
     *
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    public function accountingEntries(int $voucherType, int $number): array
    {
        return array_map(static fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'name' => (string) $row->nombre !== '' ? (string) $row->nombre : 'Cuenta no creada',
            'detail' => (string) $row->detalle,
            'debit' => (float) $row->valdebito,
            'credit' => (float) $row->valcredito,
        ], $this->db->table('comprobante_det as c')
            ->select('c.cuenta', 'c.detalle', 'c.valdebito', 'c.valcredito')
            ->selectSub(fn (Builder $name): Builder => $name->from('cuentasnicsp as n')->select('n.nombre')->whereColumn('n.cuenta', 'c.cuenta')->limit(1), 'nombre')
            ->where('c.tipo_comp', $voucherType)
            ->where('c.numerotipo', $number)
            ->orderBy('c.id_det')
            ->get()->all());
    }

    private function filtered(LiquidacionSearch $search): Builder
    {
        $query = $this->matching($search);

        // Una activa con recaudo se muestra como pagada, y así se filtra.
        return match ($search->number === null ? $search->status : '') {
            '' => $query,
            Liquidacion::ACTIVE => $query->where('tr.estado', Liquidacion::ACTIVE)->whereNull('rec.recaudo'),
            Liquidacion::PAID => $query->where(fn (Builder $paid): Builder => $paid->where('tr.estado', Liquidacion::PAID)
                ->orWhere(fn (Builder $collected): Builder => $collected->where('tr.estado', Liquidacion::ACTIVE)->whereNotNull('rec.recaudo'))),
            default => $query->where('tr.estado', $search->status),
        };
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado.
     */
    private function matching(LiquidacionSearch $search): Builder
    {
        $query = $this->settlements();
        if ($search->number !== null) {
            return $query->where('tr.id_recaudo', $search->number);
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(tr.valortotal, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', fn (Builder $dates): Builder => $dates->where('tr.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', fn (Builder $dates): Builder => $dates->where('tr.fecha', '<=', $search->dateTo));
        } else {
            $text = addcslashes($search->text, '%_\\');
            $query->where(fn (Builder $match): Builder => $match
                ->where('tr.concepto', 'like', "%{$text}%")
                ->orWhere('tr.id_recaudo', 'like', "{$text}%")
                ->orWhere('tr.tercero', 'like', "{$text}%")
                ->orWhereRaw(self::thirdPartyName().' LIKE ?', ["%{$text}%"]));
        }

        return $query;
    }

    private function settlements(): Builder
    {
        // El primer recaudo activo de cada liquidación.
        $collections = sprintf("(SELECT c.%1\$s AS liquidacion, MIN(c.%2\$s) AS recaudo FROM %3\$s c WHERE c.estado = 'S' AND c.tipo_mov = '101' GROUP BY c.%1\$s) AS rec", $this->origin->collectedSettlementColumn(), $this->origin->collectionKey(), $this->origin->collectionTable());

        return $this->db->table($this->origin->settlementTable().' as tr')
            ->leftJoin($this->db->raw($collections), 'rec.liquidacion', '=', 'tr.id_recaudo')
            ->where('tr.tipo_mov', self::MOVEMENT);
    }

    /**
     * El nombre del tercero de `tr`, la liquidación: uno solo aunque el
     * documento esté repetido.
     */
    public static function thirdPartyName(): string
    {
        return '(SELECT '.self::THIRD_PARTY_NAME.' FROM terceros t WHERE t.cedulanit = tr.tercero ORDER BY t.id_tercero LIMIT 1)';
    }
}
