<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los superávit (`tesosuperavit`) para Buscar, Ver, el PDF y el Excel.
 */
final class SuperavitRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Una página de los encontrados, del más nuevo al más viejo, y cuántos son.
     *
     * @return array{rows: list<array{number: int, agreement_label: string, agreement_name: string, concept: string, date: string, value: float, status: string, status_label: string}>, total: int}
     */
    public function search(SuperavitSearch $search): array
    {
        $query = $this->filtered($search)
            ->select('s.id', 's.concepto', 's.fecha', 's.valor', 's.estado', 'a.consecutivo', 'a.numero_acuerdo', 'a.tipo_acto_adm', 'a.vigencia as vigencia_acto')
            ->orderByDesc('s.id');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => $query->get()->map(static fn (object $row): array => [
                'number' => (int) $row->id,
                'agreement_label' => $row->consecutivo === null ? '' : ActoAdicion::labelOf((int) $row->tipo_acto_adm, (string) $row->consecutivo, (string) $row->vigencia_acto),
                'agreement_name' => (string) $row->numero_acuerdo,
                'concept' => (string) $row->concepto,
                'date' => (string) $row->fecha,
                'value' => (float) $row->valor,
                'status' => (string) $row->estado,
                'status_label' => SuperavitDetail::statusLabel((string) $row->estado),
            ])->all(),
            'total' => $this->filtered($search)->count(),
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros de la búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(SuperavitSearch $search): array
    {
        $totals = array_fill_keys(array_keys(SuperavitDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('s.estado, COUNT(*) AS total, SUM(s.valor) AS amount')->groupBy('s.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /**
     * Las fuentes que se han recaudado, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function sources(): array
    {
        return $this->db->table('tesosuperavit_det as d')
            ->selectRaw('DISTINCT d.fuente, (SELECT MAX(f.nombre) FROM ccpet_fuentes_cuipo f WHERE f.codigo_fuente = d.fuente) AS nombre')
            ->where('d.fuente', '!=', '')->orderBy('d.fuente')->get()
            ->map(static fn (object $row): array => ['code' => (string) $row->fuente, 'name' => (string) $row->nombre])->all();
    }

    public function find(int $number): ?SuperavitDetail
    {
        $row = $this->joined()->where('s.id', $number)
            ->first(['s.id', 's.fecha', 's.vigencia', 's.id_acuerdo', 's.concepto', 's.valor', 's.estado', 'a.consecutivo', 'a.numero_acuerdo', 'a.tipo_acto_adm', 'a.fecha as fecha_acto', 'a.vigencia as vigencia_acto']);
        if ($row === null) {
            return null;
        }

        return new SuperavitDetail(
            (int) $row->id,
            (string) $row->fecha,
            (string) $row->vigencia,
            (int) $row->id_acuerdo,
            $row->consecutivo === null ? '' : ActoAdicion::labelOf((int) $row->tipo_acto_adm, (string) $row->consecutivo, (string) $row->vigencia_acto),
            (string) $row->numero_acuerdo,
            (string) $row->fecha_acto,
            (string) $row->concepto,
            (float) $row->valor,
            (string) $row->estado,
            $this->db->table('tesosuperavit_det')->where('id_tesosuperavit', $number)->orderBy('id')->get()->map(static fn (object $line): array => [
                'id' => (int) $line->id,
                'account' => (string) $line->rubro,
                'source' => (string) $line->fuente,
                'section' => (string) $line->seccion_presupuestal,
                'payment_method' => (string) $line->medio_pago,
                'expense_validity' => (string) $line->vigencia_gasto,
                'classifier' => (string) $line->clasificador,
                'surplus_classifier' => (string) $line->clasificador_superavit,
                'value' => (float) $line->valor,
            ])->all(),
        );
    }

    /**
     * Los superávit anterior y siguiente, para las flechas de Ver; null si no hay.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesosuperavit')->where('id', '<', $number)->max('id');
        $next = $this->db->table('tesosuperavit')->where('id', '>', $number)->min('id');

        return [
            'previous' => $previous === null ? null : (int) $previous,
            'next' => $next === null ? null : (int) $next,
        ];
    }

    /**
     * Quién lo creó, según la auditoría; vacío en los guardados antes de que existiera.
     */
    public function createdBy(int $number): string
    {
        return (string) ($this->db->table('auditoria as a')
            ->join('usuarios as u', 'a.usuario_id', '=', 'u.id_usu')
            ->where('a.nombre_funcion', SuperavitRecorder::AUDIT_FUNCTION)
            ->where('a.accion', AuditAction::Create->value)
            ->where('a.consecutivo', (string) $number)
            ->orderBy('a.id')
            ->value('u.nom_usu') ?? '');
    }

    private function filtered(SuperavitSearch $search): Builder
    {
        $query = $this->matching($search);

        return $search->status === '' || $search->number !== null ? $query : $query->where('s.estado', $search->status);
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(SuperavitSearch $search): Builder
    {
        $query = $this->joined();
        if ($search->number !== null) {
            return $query->where('s.id', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', fn (Builder $dates): Builder => $dates->where('s.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', fn (Builder $dates): Builder => $dates->where('s.fecha', '<=', $search->dateTo));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(fn (Builder $match): Builder => $match->where('s.concepto', 'like', $like)->orWhere('a.numero_acuerdo', 'like', $like));
        }

        return $query->when($search->agreement !== null, fn (Builder $by): Builder => $by->where('a.consecutivo', $search->agreement))
            ->when($search->value !== null, fn (Builder $by): Builder => $by->whereRaw('ROUND(s.valor, 2) = ROUND(?, 2)', [$search->value]))
            ->when($search->source !== '', fn (Builder $by): Builder => $by->whereExists(fn (Builder $line): Builder => $line->from('tesosuperavit_det as d')->whereColumn('d.id_tesosuperavit', 's.id')->where('d.fuente', $search->source)));
    }

    private function joined(): Builder
    {
        return $this->db->table('tesosuperavit as s')->leftJoin('ccpetacuerdos as a', 'a.id_acuerdo', '=', 's.id_acuerdo');
    }
}
