<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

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

    /**
     * The auxiliary accounts the term finds, each preceded by the Mayor
     * accounts above it (those whose code starts its code), in chart order.
     * An auxiliary account under a Mayor account the term finds also shows,
     * and a Mayor account with no auxiliary account below it does not.
     *
     * @return list<array{code: string, name: string, type: string}>
     */
    public function searchAuxiliaryWithParents(string $term): array
    {
        $term = trim($term);
        $found = array_flip(array_map(
            fn (array $row): string => (string) $row['cuenta'],
            Query::select($this->connection, "SELECT cuenta FROM cuentasnicsp WHERE estado = 'S' AND (cuenta LIKE ? OR nombre LIKE ?)", [$term.'%', '%'.$term.'%']),
        ));
        $chart = Query::select($this->connection, "SELECT cuenta, nombre, tipo FROM cuentasnicsp WHERE estado = 'S' AND tipo IN ('Mayor', 'Auxiliar') ORDER BY cuenta");

        $parentCodes = [];
        foreach ($chart as $row) {
            if ($row['tipo'] === 'Mayor') {
                $parentCodes[(string) $row['cuenta']] = true;
            }
        }

        $shown = [];
        foreach ($chart as $row) {
            $code = (string) $row['cuenta'];
            if ($row['tipo'] !== 'Auxiliar') {
                continue;
            }
            $parents = array_values(array_filter(
                array_map(fn (int $length): string => substr($code, 0, $length), range(1, max(1, strlen($code) - 1))),
                fn (string $prefix): bool => $prefix !== $code && isset($parentCodes[$prefix]),
            ));
            if (! isset($found[$code]) && array_filter($parents, fn (string $parent): bool => isset($found[$parent])) === []) {
                continue;
            }
            $shown[$code] = true;
            foreach ($parents as $parent) {
                $shown[$parent] = true;
            }
        }

        return array_values(array_map(
            fn (array $row): array => ['code' => (string) $row['cuenta'], 'name' => trim((string) $row['nombre']), 'type' => (string) $row['tipo']],
            array_filter($chart, fn (array $row): bool => isset($shown[(string) $row['cuenta']])),
        ));
    }
}
