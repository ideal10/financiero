<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Query;
use mysqli;

/**
 * Reads cost centers (`centrocosto`).
 */
final class CentroCostoRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The name of the active cost center with this id, or null when there is
     * none.
     */
    public function activeName(string $id): ?string
    {
        $rows = Query::select(
            $this->connection,
            "SELECT nombre FROM centrocosto WHERE estado = 'S' AND id_cc = ? LIMIT 1",
            [$id],
        );

        return isset($rows[0]) ? trim((string) $rows[0]['nombre']) : null;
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
        $ownEntity = $ownEntityOnly ? " AND entidad = 'S'" : '';

        return array_map(
            fn (array $row): array => ['code' => (string) $row['id_cc'], 'name' => trim((string) $row['nombre'])],
            Query::select($this->connection, "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S'{$ownEntity} ORDER BY id_cc"),
        );
    }
}
