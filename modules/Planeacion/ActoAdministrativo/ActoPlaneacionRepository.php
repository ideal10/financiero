<?php

declare(strict_types=1);

namespace Modules\Planeacion\ActoAdministrativo;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativo;

/**
 * Busca los actos administrativos de Planeación (`plan_acuerdos`). Uno se lee
 * con ActoAdministrativoRepository y se escribe con ActoAdministrativoRecorder,
 * los de Presupuesto, con OrigenActo::Planeacion.
 */
final readonly class ActoPlaneacionRepository
{
    private const string VALOR = '(valoradicion + valorreduccion + valortraslado)';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Todos los actos, para pasar de uno a otro.
     *
     * @return list<array{id: int}>
     */
    public function ids(): array
    {
        return $this->db->table('plan_acuerdos')->orderBy('id_acuerdo')->pluck('id_acuerdo')->map(static fn (mixed $id): array => ['id' => (int) $id])->all();
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int}  del más reciente al más antiguo
     */
    public function search(ActoPlaneacionSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('estado', $search->status);
        }
        $total = (clone $query)->count();
        $query->orderByDesc('id_acuerdo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => $query->get()->map(static function (\stdClass $fila): array {
                $act = ActoAdministrativo::fromRow($fila);

                return [
                    'id' => $act->id,
                    'number' => $act->number,
                    'year' => $act->fiscalYear,
                    'date' => $act->date,
                    'act_type' => $act->actTypeName(),
                    'concept' => $act->description,
                    'addition' => $act->addition,
                    'reduction' => $act->reduction,
                    'transfer' => $act->transfer,
                    'file' => $act->file,
                    'status' => $act->status,
                    'status_label' => ActoPlaneacionSearch::ESTADOS[$act->status] ?? $act->status,
                ];
            })->all(),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado con los demás filtros, y cuánto suman.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(ActoPlaneacionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(ActoPlaneacionSearch::ESTADOS), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('estado, COUNT(*) AS total, SUM('.self::VALOR.') AS valor')->groupBy('estado')->get() as $fila) {
            $totals[(string) $fila->estado] = ['count' => (int) $fila->total, 'amount' => (float) $fila->valor];
        }

        return $totals;
    }

    /** Los filtros, menos el estado. */
    private function matching(ActoPlaneacionSearch $search): Builder
    {
        $query = $this->db->table('plan_acuerdos');
        if ($search->number !== null) {
            return $query->where('consecutivo', $search->number);
        }
        if ($search->text !== '') {
            $query->where('numero_acuerdo', 'like', '%'.addcslashes($search->text, '%_\\').'%');
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND('.self::VALOR.', 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->kind !== '') {
            $query->where($search->kind, '>', 0);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('fecha', '<=', $search->dateTo));
        }

        return $query;
    }
}
