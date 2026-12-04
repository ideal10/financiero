<?php

declare(strict_types=1);

namespace App\Accounting;

use App\Query;
use mysqli;

/**
 * Reads cost centers (`centrocosto`).
 */
final class CostCenterRepository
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
}
