<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Busca los actos administrativos del presupuesto, del id más reciente al
 * más antiguo, como los listaba la pantalla legacy.
 */
final readonly class BusquedaActoAdministrativoQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{rows: list<ActoAdministrativo>, total: int, pages: int}
     */
    public function search(BusquedaActoAdministrativoFilters $filters): array
    {
        $query = $this->db->table('ccpetacuerdos')->whereBetween('fecha', [$filters->dateFrom, $filters->dateTo]);
        if ($filters->text !== '') {
            $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters->text).'%';
            $query->where(function (Builder $where) use ($filters, $like): void {
                $where->where('numero_acuerdo', 'like', $like);
                if (ctype_digit($filters->text)) {
                    $where->orWhere('consecutivo', (int) $filters->text);
                }
            });
        }
        if ($filters->status !== '') {
            $query->where('estado', $filters->status);
        }

        $total = (clone $query)->count();
        $query->orderByDesc('id_acuerdo');
        if ($filters->perPage > 0) {
            $query->offset(($filters->page - 1) * $filters->perPage)->limit($filters->perPage);
        }

        return [
            'rows' => array_values($query->get()->map(fn (object $row): ActoAdministrativo => ActoAdministrativo::fromRow($row))->all()),
            'total' => $total,
            'pages' => $filters->perPage > 0 ? max(1, (int) ceil($total / $filters->perPage)) : 1,
        ];
    }
}
