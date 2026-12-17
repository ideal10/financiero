<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Query;
use mysqli;

/**
 * Reads the months (`meses`) the legacy screens offered in their month
 * selects.
 */
final class MonthRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The active months (`estado = 'S'`), in the order the table returns
     * them.
     *
     * @return list<array{number: int, name: string}>
     */
    public function active(): array
    {
        return array_map(
            fn (array $row): array => ['number' => (int) $row['id'], 'name' => trim((string) $row['nombre'])],
            Query::select($this->connection, "SELECT id, nombre FROM meses WHERE estado = 'S'"),
        );
    }
}
