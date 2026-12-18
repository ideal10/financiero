<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads cost centers (`centrocosto`).
 */
final class CentroCostoRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The name of the active cost center with this id, or null when there is
     * none.
     */
    public function activeName(string $id): ?string
    {
        $row = $this->db->table('centrocosto')
            ->select('nombre')
            ->where('estado', 'S')
            ->where('id_cc', $id)
            ->limit(1)
            ->get()
            ->first();

        return $row === null ? null : trim((string) $row->nombre);
    }

    /**
     * The active cost centers in code order; with $ownEntityOnly, only the
     * entity's own (`entidad = 'S'`), leaving out those of the other
     * entities it consolidates.
     *
     * @return list<array{code: string, name: string}>
     */
    public function active(bool $ownEntityOnly = false): array
    {
        return $this->db->table('centrocosto')
            ->select('id_cc', 'nombre')
            ->where('estado', 'S')
            ->when($ownEntityOnly, fn (Builder $query): Builder => $query->where('entidad', 'S'))
            ->orderBy('id_cc')
            ->get()
            ->map(fn (object $row): array => ['code' => (string) $row->id_cc, 'name' => trim((string) $row->nombre)])
            ->all();
    }
}
