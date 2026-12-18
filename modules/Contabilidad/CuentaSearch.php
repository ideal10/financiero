<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Finds accounts of the NICSP chart (`cuentasnicsp`) by the start of their
 * code or a word of their name, for the account pickers of the reports. An
 * empty term lists the whole chart, as the legacy pickers did.
 */
final class CuentaSearch
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param  bool  $auxiliaryOnly  only the accounts that take vouchers (`tipo = 'Auxiliar'`)
     * @return list<array{code: string, name: string, type: string}>
     */
    public function search(string $term, bool $auxiliaryOnly = false): array
    {
        $term = trim($term);

        return $this->db->table('cuentasnicsp')
            ->select('cuenta', 'nombre', 'tipo')
            ->where('estado', 'S')
            ->when($auxiliaryOnly, fn (Builder $query): Builder => $query->where('tipo', 'Auxiliar'))
            ->where(fn (Builder $match): Builder => $match->where('cuenta', 'like', $term.'%')->orWhere('nombre', 'like', '%'.$term.'%'))
            ->orderBy('cuenta')
            ->get()
            ->map(fn (object $row): array => ['code' => (string) $row->cuenta, 'name' => trim((string) $row->nombre), 'type' => (string) $row->tipo])
            ->all();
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
            fn (object $row): string => (string) $row->cuenta,
            $this->db->table('cuentasnicsp')
                ->select('cuenta')
                ->where('estado', 'S')
                ->where(fn (Builder $match): Builder => $match->where('cuenta', 'like', $term.'%')->orWhere('nombre', 'like', '%'.$term.'%'))
                ->get()
                ->all(),
        ));
        $chart = $this->db->table('cuentasnicsp')
            ->select('cuenta', 'nombre', 'tipo')
            ->where('estado', 'S')
            ->whereIn('tipo', ['Mayor', 'Auxiliar'])
            ->orderBy('cuenta')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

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
