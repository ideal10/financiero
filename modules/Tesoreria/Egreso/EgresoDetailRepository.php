<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads disbursements (`tesoegresos`, movement 201) for Buscar and Ver.
 */
final class EgresoDetailRepository
{
    public function __construct(
        private readonly Connection $db,
        private readonly EgresoRepository $pdfData,
    ) {
    }

    /**
     * One page of disbursements, newest first, and how many match.
     *
     * @return array{rows: list<array{number: string, order: string, name: string, date: string, value: float, concept: string, payment: string, status: string, status_label: string}>, total: int}
     */
    public function search(EgresoSearch $search): array
    {
        $query = $this->db->table('tesoegresos as e')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'e.tercero')
            ->where('e.tipo_mov', '201');
        if ($search->from !== '') {
            $query->whereBetween('e.fecha', [$search->from, $search->to]);
        }
        if ($search->text !== '') {
            $like = '%'.$search->text.'%';
            $query->where(fn (Builder $q) => $q->where('e.id_egreso', 'like', $like)->orWhere('e.concepto', 'like', $like));
        }
        if ($search->thirdParty !== '') {
            $query->where(fn (Builder $q) => $q->where('e.tercero', 'like', '%'.$search->thirdParty.'%')
                ->orWhereRaw(TerceroRecord::nameSql('t').' LIKE ?', ['%'.$search->thirdParty.'%']));
        }
        if ($search->order !== '') {
            $query->where('e.id_orden', 'like', '%'.$search->order.'%');
        }
        if ($search->status !== '') {
            $query->where('e.estado', $search->status);
        }
        $total = (clone $query)->count();
        $query->selectRaw('e.id_egreso, e.id_orden, e.fecha, e.valorpago, e.concepto, e.pago, e.tipo_propa, e.estado, '.TerceroRecord::nameSql('t').' AS nombre')
            ->orderByDesc('e.id_egreso');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(fn (object $row): array => [
                'number' => EgresoCatalog::number($row->id_egreso),
                'order' => EgresoCatalog::number($row->id_orden),
                'name' => (string) $row->nombre,
                'date' => (string) $row->fecha,
                'value' => (float) $row->valorpago,
                'concept' => (string) $row->concepto,
                'payment' => FormaPago::label((string) $row->pago, (string) $row->tipo_propa),
                'status' => (string) $row->estado,
                'status_label' => EgresoDetail::STATUSES[(string) $row->estado] ?? 'Desconocido',
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    public function find(int $number): ?EgresoDetail
    {
        $row = $this->db->table('tesoegresos as e')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'e.tercero')
            ->where('e.id_egreso', $number)->where('e.tipo_mov', '201')
            ->selectRaw('e.*, '.TerceroRecord::nameSql('t').' AS nombre')
            ->first();
        if ($row === null) {
            return null;
        }
        $order = EgresoCatalog::number($row->id_orden);
        $orderRow = $this->db->table('tesoordenpago')->where('id_orden', $order)->where('tipo_mov', '201')->first(['vigencia', 'id_rp']);
        $reversal = $this->db->table('tesoegresos')->where('id_egreso', $number)->where('tipo_mov', '401')->first(['fecha', 'concepto']);
        $bank = $this->db->table('tesobancosctas as b')
            ->leftJoin('cuentasnicsp as c', 'c.cuenta', '=', 'b.cuenta')
            ->where('b.cuenta', (string) $row->banco)
            ->when((string) $row->cuentabanco !== '', fn (Builder $q) => $q->where('b.ncuentaban', (string) $row->cuentabanco))
            ->first(['c.nombre', 'b.tipo']);
        $mediumId = (string) $row->tipo_propa;

        return new EgresoDetail(
            $number,
            $order,
            (string) $row->fecha,
            (string) $row->vigencia,
            (string) ($orderRow->vigencia ?? ''),
            (string) ($orderRow->id_rp ?? ''),
            (string) $row->tercero,
            (string) $row->nombre,
            (string) $row->concepto,
            (float) $row->valortotal,
            (float) $row->retenciones,
            (float) $row->valorpago,
            (string) $row->pago,
            (string) $row->cheque,
            $mediumId,
            $mediumId === '' ? '' : (string) $this->db->table('tesomediodepago')->where('id', $mediumId)->value('nombre'),
            [
                'account' => (string) $row->banco,
                'name' => (string) ($bank->nombre ?? $this->db->table('cuentasnicsp')->where('cuenta', (string) $row->banco)->value('nombre') ?? ''),
                'number' => (string) $row->cuentabanco,
                'type' => (string) ($bank->tipo ?? ''),
            ],
            (string) $row->estado,
            (string) $row->user,
            $reversal === null ? null : ['date' => (string) $reversal->fecha, 'concept' => (string) $reversal->concepto],
            $this->lines($order),
            $this->withholdings($order),
            $this->budgetWithholdings($number),
            $this->pdfData->accountingEntries((string) $number),
        );
    }

    /**
     * The disbursements before and after, by number.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $base = fn (): Builder => $this->db->table('tesoegresos')->where('tipo_mov', '201');
        $previous = $base()->where('id_egreso', '<', $number)->max('id_egreso');
        $next = $base()->where('id_egreso', '>', $number)->min('id_egreso');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * The order's budget lines (movement 201, any state), as Ver listed them.
     *
     * @return list<array{account: string, name: string, source: string, source_name: string, value: float}>
     */
    private function lines(string $order): array
    {
        $version = $this->db->table('cuentasccpet')->max('version');

        return array_map(fn (object $row): array => [
            'account' => (string) $row->cuentap,
            'name' => (string) $this->db->table('cuentasccpet')->where('codigo', $row->cuentap)->where('version', $version)->value('nombre'),
            'source' => (string) $row->fuente,
            'source_name' => (string) ($this->db->table('ccpet_fuentes')->where('id_fuente', $row->fuente)->value('fuente_financiacion')
                ?: $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $row->fuente)->value('nombre')),
            'value' => (float) $row->valor,
        ], $this->db->table('tesoordenpago_det')->where('id_orden', $order)->where('tipo_mov', '201')->orderBy('id_det')->get(['cuentap', 'fuente', 'valor'])->all());
    }

    /**
     * @return list<array{code: string, name: string, percentage: float, value: float}>
     */
    private function withholdings(string $order): array
    {
        return array_map(fn (object $row): array => [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
            'percentage' => (float) $row->porcentaje,
            'value' => (float) $row->valor,
        ], $this->db->table('tesoordenpago_retenciones as r')
            ->join('tesoretenciones as t', 't.id', '=', 'r.id_retencion')
            ->where('r.id_orden', $order)->where('r.estado', 'S')
            ->orderBy('t.id')->get(['t.codigo', 't.nombre', 'r.porcentaje', 'r.valor'])->all());
    }

    /**
     * The budget withholdings the disbursement recorded (`pptoretencionpago`,
     * tipo egreso), named from the income budget chart as Ver did.
     *
     * @return list<array{account: string, name: string, value: float}>
     */
    private function budgetWithholdings(int $number): array
    {
        $version = $this->db->table('cuentasingresosccpet')->max('version');

        return array_map(fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'name' => (string) $this->db->table('cuentasingresosccpet')->where('codigo', $row->cuenta)->where('version', $version)->value('nombre'),
            'value' => (float) $row->valor,
        ], $this->db->table('pptoretencionpago')->where('idrecibo', $number)->where('tipo', 'egreso')->where('cuenta', '!=', '')->orderBy('id')->get(['cuenta', 'valor'])->all());
    }
}
