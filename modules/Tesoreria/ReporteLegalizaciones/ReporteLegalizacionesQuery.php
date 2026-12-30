<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReporteLegalizaciones;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Las obligaciones de comisión (`tesoordenpago`, movimiento 201, marcadas en
 * `tesoordenpago_comision`) con lo legalizado y lo devuelto. El saldo es el mismo de
 * las pantallas de legalización y devolución: valor − retenciones − legalizaciones −
 * devoluciones, sin contar las anuladas.
 *
 * Cada obligación sale una vez. El reporte anterior solo quitaba las anuladas (N):
 * una reversada (R) salía dos veces, por ella y por su reversión (movimiento 401).
 */
final readonly class ReporteLegalizacionesQuery
{
    private const string BALANCE = 'ROUND(c.neto - c.legalizado - c.devuelto, 2)';

    /** Las claves son las de Comision::STATUSES. */
    private const string STATUS = 'CASE WHEN '.self::BALANCE." < 0 THEN 'EXCEDIDA' WHEN ".self::BALANCE." = 0 THEN 'CERRADA' WHEN c.legalizado = 0 AND c.devuelto = 0 THEN 'PENDIENTE' ELSE 'PARCIAL' END";

    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página, de la obligación más nueva a la más vieja.
     *
     * @return list<Comision>
     */
    public function rows(ReporteLegalizacionesSearch $search): array
    {
        $query = $this->filtered($search)
            ->select('c.*')
            ->selectRaw(self::BALANCE.' AS saldo, '.self::STATUS.' AS estado')
            ->orderByDesc('c.numero');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }
        $rows = $query->get();
        $numbers = $rows->map(static fn (object $row): int => (int) $row->numero)->all();
        $settlements = $this->documents('teso_legalizacion', 'consecutivo', 'valor_legalizacion', $numbers);
        $refunds = $this->documents('teso_devolucion_comision', 'id', 'valor_devolucion', $numbers);

        return array_map(static fn (object $row): Comision => new Comision(
            (int) $row->numero,
            (string) $row->fecha,
            (string) $row->tercero,
            (string) $row->nombre,
            (string) $row->concepto,
            (float) $row->neto,
            (float) $row->legalizado,
            (float) $row->devuelto,
            (float) $row->saldo,
            (string) $row->estado,
            $settlements[(int) $row->numero] ?? [],
            $refunds[(int) $row->numero] ?? [],
        ), $rows->all());
    }

    /**
     * Cuántas cumplen los filtros y cuánto suman, en todas las páginas.
     *
     * @return array{count: int, net: float, settled: float, refunded: float, balance: float}
     */
    public function totals(ReporteLegalizacionesSearch $search): array
    {
        $row = $this->filtered($search)
            ->selectRaw('COUNT(*) AS total, SUM(c.neto) AS neto, SUM(c.legalizado) AS legalizado, SUM(c.devuelto) AS devuelto, SUM('.self::BALANCE.') AS saldo')
            ->first();

        return [
            'count' => (int) $row->total,
            'net' => round((float) $row->neto, 2),
            'settled' => round((float) $row->legalizado, 2),
            'refunded' => round((float) $row->devuelto, 2),
            'balance' => round((float) $row->saldo, 2),
        ];
    }

    /**
     * Cuántas hay en cada estado y su saldo, con los demás filtros.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(ReporteLegalizacionesSearch $search): array
    {
        $totals = array_fill_keys(array_keys(Comision::STATUSES), ['count' => 0, 'amount' => 0.0]);
        $rows = $this->matching($search)
            ->selectRaw(self::STATUS.' AS situacion, COUNT(*) AS total, SUM('.self::BALANCE.') AS saldo')
            ->groupBy('situacion')
            ->get();
        foreach ($rows as $row) {
            $totals[(string) $row->situacion] = ['count' => (int) $row->total, 'amount' => round((float) $row->saldo, 2)];
        }

        return $totals;
    }

    private function filtered(ReporteLegalizacionesSearch $search): Builder
    {
        return $this->matching($search)
            ->when($search->status !== '' && $search->number === null, static fn (Builder $q): Builder => $q->whereRaw(self::STATUS.' = ?', [$search->status]));
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado.
     */
    private function matching(ReporteLegalizacionesSearch $search): Builder
    {
        $query = $this->db->query()->fromSub($this->commissions($search), 'c');
        if ($search->number === null && $search->value !== null) {
            $query->whereRaw('c.neto = ROUND(?, 2)', [$search->value]);
        }

        return $query;
    }

    private function commissions(ReporteLegalizacionesSearch $search): Builder
    {
        $query = $this->db->table('tesoordenpago as o')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'o.tercero')
            ->leftJoinSub($this->sums('teso_legalizacion', 'valor_legalizacion'), 'l', 'l.cod_obligacion', '=', 'o.id_orden')
            ->leftJoinSub($this->sums('teso_devolucion_comision', 'valor_devolucion'), 'd', 'd.cod_obligacion', '=', 'o.id_orden')
            ->select('o.id_orden as numero', 'o.fecha', 'o.tercero', 'o.conceptorden as concepto')
            ->selectRaw(TerceroRecord::nameSql('t').' AS nombre')
            ->selectRaw('ROUND(o.valorpagar - o.valorretenciones, 2) AS neto, ROUND(COALESCE(l.valor, 0), 2) AS legalizado, ROUND(COALESCE(d.valor, 0), 2) AS devuelto')
            ->where('o.tipo_mov', '201')
            ->whereNotIn('o.estado', ['N', 'R'])
            ->whereExists(static fn (Builder $q): Builder => $q->from('tesoordenpago_comision as m')->whereColumn('m.orden_id', 'o.id_orden')->where('m.comision', 'S'));
        if ($search->number !== null) {
            return $query->where('o.id_orden', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('o.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('o.fecha', '<=', $search->dateTo));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any
                ->where('o.conceptorden', 'like', $like)
                ->orWhere('o.tercero', 'like', $like)
                ->orWhereRaw(TerceroRecord::nameSql('t').' LIKE ?', [$like]));
        }

        return $query
            ->when($search->settlement !== null, fn (Builder $q): Builder => $q->whereIn('o.id_orden', $this->active('teso_legalizacion')->where('consecutivo', $search->settlement)->select('cod_obligacion')))
            ->when($search->refund !== null, fn (Builder $q): Builder => $q->whereIn('o.id_orden', $this->active('teso_devolucion_comision')->where('id', $search->refund)->select('cod_obligacion')));
    }

    private function sums(string $table, string $valueColumn): Builder
    {
        return $this->active($table)->select('cod_obligacion')->selectRaw("SUM({$valueColumn}) AS valor")->groupBy('cod_obligacion');
    }

    /**
     * @param  list<int>  $obligations
     * @return array<int, list<array{number: int, date: string, value: float}>> por obligación
     */
    private function documents(string $table, string $numberColumn, string $valueColumn, array $obligations): array
    {
        $documents = [];
        foreach ($this->active($table)->whereIn('cod_obligacion', $obligations)->orderBy($numberColumn)->get(['cod_obligacion', $numberColumn, 'fecha', $valueColumn]) as $row) {
            $documents[(int) $row->cod_obligacion][] = ['number' => (int) $row->{$numberColumn}, 'date' => (string) $row->fecha, 'value' => (float) $row->{$valueColumn}];
        }

        return $documents;
    }

    private function active(string $table): Builder
    {
        return $this->db->table($table)->where('estado', '<>', 'N');
    }
}
