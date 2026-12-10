<?php

declare(strict_types=1);

namespace App\Accounting;

use App\Query;
use mysqli;

/**
 * Finds accounts of the NICSP chart (`cuentasnicsp`) by the start of their
 * code or a word of their name, for the account pickers of the reports. An
 * empty term lists the whole chart, as the legacy pickers did.
 */
final class AccountSearch
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  bool  $auxiliaryOnly  only the accounts that take vouchers (`tipo = 'Auxiliar'`)
     * @return list<array{code: string, name: string, type: string}>
     */
    public function search(string $term, bool $auxiliaryOnly = false): array
    {
        $term = trim($term);
        $auxiliary = $auxiliaryOnly ? "AND tipo = 'Auxiliar'" : '';

        return array_map(
            fn (array $row): array => ['code' => (string) $row['cuenta'], 'name' => trim((string) $row['nombre']), 'type' => (string) $row['tipo']],
            Query::select(
                $this->connection,
                "SELECT cuenta, nombre, tipo FROM cuentasnicsp
                  WHERE estado = 'S' {$auxiliary} AND (cuenta LIKE ? OR nombre LIKE ?)
                  ORDER BY cuenta",
                [$term.'%', '%'.$term.'%'],
            ),
        );
    }
}
