<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee las legalizaciones de comisión para Buscar, Ver, el PDF y el Excel. Cada
 * una sale una vez, unida a su obligación (movimiento 201) y no a su reversión, que
 * la pantalla anterior podía mostrar en Ver.
 */
final readonly class LegalizacionComisionRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página, de la más nueva a la más vieja, y cuántas son.
     *
     * @return array{rows: list<array{number: int, date: string, obligation: string, third_party: string, third_party_name: string, settleable: float, value: float, detail: string, attachments: int, status: string}>, total: int}
     */
    public function search(LegalizacionComisionSearch $search): array
    {
        $query = $this->filtered($search);
        $total = $query->clone()->count();
        $query->select('l.consecutivo', 'l.fecha', 'l.cod_obligacion', 'orden.tercero', 'l.valor_obligacion', 'l.valor_legalizacion', 'l.detalle', 'l.estado')
            ->selectRaw(TerceroRecord::nameSql('t').' AS nombre')
            ->selectSub(static fn (Builder $q): Builder => $q->from('teso_legalizacion_anexos as a')->selectRaw('COUNT(*)')->whereColumn('a.consec_legalizacion', 'l.consecutivo'), 'anexos')
            ->orderByDesc('l.consecutivo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->consecutivo,
                'date' => (string) $row->fecha,
                'obligation' => (string) $row->cod_obligacion,
                'third_party' => (string) $row->tercero,
                'third_party_name' => (string) $row->nombre,
                'settleable' => (float) $row->valor_obligacion,
                'value' => (float) $row->valor_legalizacion,
                'detail' => (string) $row->detalle,
                'attachments' => (int) $row->anexos,
                'status' => (string) $row->estado,
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * Cuántas hay en cada estado y cuánto suman, con los demás filtros.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(LegalizacionComisionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(LegalizacionComisionDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('l.estado, COUNT(*) AS total, SUM(l.valor_legalizacion) AS amount')->groupBy('l.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /**
     * Los conceptos que tienen legalizaciones, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function usedConcepts(): array
    {
        return $this->db->table('teso_legalizacion_det as d')
            ->leftJoin('conceptoscontables as c', self::onConcept(...))
            ->selectRaw("d.concepto, COALESCE(MAX(c.nombre), '') AS nombre")
            ->groupBy('d.concepto')
            ->orderByRaw('CAST(d.concepto AS UNSIGNED)')
            ->get()
            ->map(static fn (object $row): array => ['code' => (string) $row->concepto, 'name' => (string) $row->nombre])
            ->all();
    }

    public function find(int $number): ?LegalizacionComisionDetail
    {
        $row = $this->joined()
            ->select('l.*', 'orden.tercero', 'orden.conceptorden')
            ->selectRaw("COALESCE(orden.fecha, '') AS fecha_obligacion, COALESCE(orden.valorpagar - orden.valorretenciones, 0) AS neto")
            ->selectRaw(TerceroRecord::nameSql('t').' AS nombre')
            ->where('l.consecutivo', $number)
            ->first();
        if ($row === null) {
            return null;
        }

        return new LegalizacionComisionDetail(
            $number,
            (string) $row->fecha,
            (string) $row->cod_obligacion,
            (string) $row->fecha_obligacion,
            (string) $row->conceptorden,
            (string) $row->tercero,
            (string) $row->nombre,
            round((float) $row->neto, 2),
            round((float) $this->db->table('teso_devolucion_comision')->where('cod_obligacion', $row->cod_obligacion)->where('estado', '<>', 'N')->sum('valor_devolucion'), 2),
            (float) $row->valor_obligacion,
            (float) $row->valor_legalizacion,
            (string) $row->detalle,
            (string) $row->estado,
            $this->expenses($number),
            $this->db->table('teso_legalizacion_anexos')->where('consec_legalizacion', $number)->orderBy('id')->get()
                ->map(static fn (object $attachment): array => ['id' => (int) $attachment->id, 'name' => (string) $attachment->descripcion, 'path' => (string) $attachment->anexo])->all(),
            $this->accountingEntries($number),
        );
    }

    /**
     * La anterior y la siguiente, para las flechas de Ver.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('teso_legalizacion')->where('consecutivo', '<', $number)->max('consecutivo');
        $next = $this->db->table('teso_legalizacion')->where('consecutivo', '>', $number)->min('consecutivo');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * El usuario de la primera auditoría de la legalización (quien la hizo), o ''.
     */
    public function createdBy(int $number): string
    {
        return (string) ($this->db->table('teso_auditoria as a')
            ->join('teso_funciones as f', 'a.teso_funciones_id', '=', 'f.id')
            ->where('f.nombre', LegalizacionComisionRecorder::AUDIT_FUNCTION)
            ->where('a.consecutivo', (string) $number)
            ->orderBy('a.id')
            ->value('a.usuario') ?? '');
    }

    /**
     * @return list<array{third_party: string, third_party_name: string, concept: string, concept_name: string, account: string, value: float}>
     */
    private function expenses(int $number): array
    {
        $rows = $this->db->table('teso_legalizacion_det as d')
            ->leftJoin('conceptoscontables as c', self::onConcept(...))
            ->select('d.tercero', 'd.concepto', 'c.nombre as nombre_concepto', 'd.cuenta_contable', 'd.valor')
            ->where('d.consec_legalizacion', $number)
            ->orderBy('d.id')
            ->get();
        $names = [];
        foreach ($this->thirdParties($rows->pluck('tercero')->all())->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS]) as $row) {
            $names[(string) $row->cedulanit] ??= TerceroRecord::name($row);
        }

        return $rows
            ->map(static fn (object $row): array => [
                'third_party' => (string) $row->tercero,
                'third_party_name' => $names[(string) $row->tercero] ?? '',
                'concept' => (string) $row->concepto,
                'concept_name' => (string) $row->nombre_concepto,
                'account' => (string) $row->cuenta_contable,
                'value' => (float) $row->valor,
            ])
            ->all();
    }

    /**
     * Los `terceros` con esos documentos. Se buscan aparte y no con un JOIN: la
     * collation de `terceros` cambia de una entidad a otra, y con algunas la
     * base rechaza compararla con la de los gastos.
     *
     * @param  array<int, int|string>  $documents
     */
    private function thirdParties(array $documents): Builder
    {
        return $this->db->table('terceros')->whereIn('cedulanit', array_values(array_unique(array_map(strval(...), $documents))));
    }

    /**
     * @return list<array{account: string, name: string, third_party: string, detail: string, debit: float, credit: float}>
     */
    private function accountingEntries(int $number): array
    {
        return $this->db->table('comprobante_det as c')
            ->select('c.cuenta', 'c.tercero', 'c.detalle', 'c.valdebito', 'c.valcredito')
            ->selectSub(static fn (Builder $name): Builder => $name->from('cuentasnicsp as n')->select('n.nombre')->whereColumn('n.cuenta', 'c.cuenta')->limit(1), 'nombre')
            ->where('c.tipo_comp', (string) LegalizacionComisionRecorder::VOUCHER_TYPE)
            ->where('c.numerotipo', (string) $number)
            ->orderBy('c.id_det')
            ->get()
            ->map(static fn (object $row): array => [
                'account' => (string) $row->cuenta,
                'name' => (string) $row->nombre !== '' ? (string) $row->nombre : 'Cuenta no creada',
                'third_party' => (string) $row->tercero,
                'detail' => (string) $row->detalle,
                'debit' => (float) $row->valdebito,
                'credit' => (float) $row->valcredito,
            ])
            ->all();
    }

    private function filtered(LegalizacionComisionSearch $search): Builder
    {
        $query = $this->matching($search);

        return $search->status === '' || $search->number !== null ? $query : $query->where('l.estado', $search->status);
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado.
     */
    private function matching(LegalizacionComisionSearch $search): Builder
    {
        $query = $this->joined();
        if ($search->number !== null) {
            return $query->where('l.consecutivo', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('l.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('l.fecha', '<=', $search->dateTo));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $spenders = $this->thirdParties($this->db->table('teso_legalizacion_det')->distinct()->pluck('tercero')->all())
                ->whereRaw(TerceroRecord::nameSql().' LIKE ?', [$like])
                ->pluck('cedulanit')->all();
            $query->where(static fn (Builder $any): Builder => $any
                ->where('l.detalle', 'like', $like)
                ->orWhere('orden.tercero', 'like', $like)
                ->orWhereRaw(TerceroRecord::nameSql('t').' LIKE ?', [$like])
                ->orWhereExists(static fn (Builder $q): Builder => $q->from('teso_legalizacion_det as g')
                    ->selectRaw('1')
                    ->whereColumn('g.consec_legalizacion', 'l.consecutivo')
                    ->where(static fn (Builder $who): Builder => $who->where('g.tercero', 'like', $like)->orWhereIn('g.tercero', $spenders))));
        }

        return $query->when($search->obligation !== null, static fn (Builder $q): Builder => $q->where('l.cod_obligacion', $search->obligation))
            ->when($search->value !== null, static fn (Builder $q): Builder => $q->whereRaw('ROUND(l.valor_legalizacion, 2) = ROUND(?, 2)', [$search->value]))
            ->when($search->concept !== '', static fn (Builder $q): Builder => $q->whereExists(static fn (Builder $d): Builder => $d->from('teso_legalizacion_det as g')
                ->selectRaw('1')->whereColumn('g.consec_legalizacion', 'l.consecutivo')->where('g.concepto', $search->concept)));
    }

    /**
     * Cada legalización una vez, con su obligación y su beneficiario cuando existen.
     */
    private function joined(): Builder
    {
        return $this->db->table('teso_legalizacion as l')
            ->leftJoin('tesoordenpago as orden', static fn ($join) => $join->on('l.cod_obligacion', '=', 'orden.id_orden')->where('orden.tipo_mov', '201'))
            ->leftJoin('terceros as t', 'orden.tercero', '=', 't.cedulanit');
    }

    private static function onConcept(Builder $join): void
    {
        $join->on('c.codigo', '=', 'd.concepto')->where('c.modulo', '4')->where('c.tipo', LegalizacionComisionCatalog::CONCEPT_TYPE);
    }
}
