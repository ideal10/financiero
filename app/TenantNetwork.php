<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;

/**
 * The current tenant's network: the tenants (usually including itself)
 * whose DBs its consolidated budget, CUIPO and accounting reports read
 * from. With the tenant registry in use it comes from the central
 * `tenant_network_members` table; otherwise (single-tenant DB_* or zxy
 * config, and the CLI) from the tenant DB's own legacy `redglobal` table.
 *
 * A compatibility adapter: members() returns rows in the legacy `redglobal`
 * shape, so the legacy pages can swap their query for it without touching
 * how they read the rows.
 *
 * @phpstan-type Filters array{type?: 'internal'|'external', in_consolidated_report?: bool, in_cuipo_report?: bool, in_accounting_consolidation?: bool, code?: string, database?: string}
 * @phpstan-type LegacyRow array{id: int, codigo: string, base: string, usuario: string, nombre: string, tipo: string, unirreporte: string, cuipo: string, contabilidad: string}
 */
final class TenantNetwork
{
    /** Central flag column => legacy `redglobal` column. */
    private const array FLAGS = [
        'in_consolidated_report' => 'unirreporte',
        'in_cuipo_report' => 'cuipo',
        'in_accounting_consolidation' => 'contabilidad',
    ];

    private const array TYPES = ['internal' => 'IN', 'external' => 'EX'];

    /** @var array<string, array{host: string, port: int, database: string, username: string, password: string, source: 'network'}|null> */
    private static array $credentials = [];

    /**
     * Whether the network comes from the central registry, i.e. this request
     * is connected to its tenant DB through it (see Database::config()).
     */
    public static function isCentral(): bool
    {
        return Database::config()['source'] === 'tenant';
    }

    /**
     * The network members matching every given filter, in their legacy order.
     *
     * @param  Filters  $filters
     * @return list<LegacyRow>
     */
    public static function members(array $filters = []): array
    {
        if (! self::isCentral()) {
            [$where, $params] = self::legacyWhere($filters);
            $rows = Database::mysqli()->execute_query("SELECT * FROM redglobal{$where} ORDER BY id ASC", $params)->fetch_all(MYSQLI_ASSOC);

            return array_map(self::normalizeLegacyRow(...), $rows);
        }

        return array_map(self::toLegacyRow(...), self::centralRows($filters));
    }

    /**
     * The full credentials of the network member whose DB is $database, or
     * null when it is not in the current tenant's network. Central registry
     * only: legacy members share the current tenant's host and password.
     *
     * @return array{host: string, port: int, database: string, username: string, password: string, source: 'network'}|null
     */
    public static function credentialsFor(string $database): ?array
    {
        if (! array_key_exists($database, self::$credentials)) {
            $row = self::centralRows(['database' => $database])[0] ?? null;

            self::$credentials[$database] = $row === null ? null : [
                'host' => $row['db_host'],
                'port' => (int) $row['db_port'],
                'database' => $row['db_database'],
                'username' => $row['db_username'],
                'password' => $row['db_password'],
                'source' => 'network',
            ];
        }

        return self::$credentials[$database];
    }

    /**
     * @param  array<string, mixed>  $row  a tenant_network_members row joined with its member's tenants row
     * @return LegacyRow
     */
    public static function toLegacyRow(array $row): array
    {
        $legacy = [
            'id' => (int) $row['position'],
            'codigo' => (string) $row['code'],
            'base' => (string) $row['db_database'],
            'usuario' => (string) $row['db_username'],
            'nombre' => (string) $row['name'],
            'tipo' => self::TYPES[$row['type']],
        ];

        foreach (self::FLAGS as $column => $legacyColumn) {
            $legacy[$legacyColumn] = (bool) $row[$column] ? 'S' : 'N';
        }

        return $legacy;
    }

    /**
     * The tenant_network_members columns for a legacy `redglobal` row of
     * $tenantId pointing at $memberTenantId: the inverse of toLegacyRow().
     * A missing flag column, or any value but 'S', reads as off; any `tipo`
     * but 'EX' as internal, as the legacy queries only ever match 'IN'/'EX'.
     *
     * @param  array<string, mixed>  $row
     * @return array{tenant_id: int, member_tenant_id: int, code: string, name: string, type: 'internal'|'external', in_consolidated_report: int, in_cuipo_report: int, in_accounting_consolidation: int, position: int}
     */
    public static function fromLegacyRow(array $row, int $tenantId, int $memberTenantId): array
    {
        $member = [
            'tenant_id' => $tenantId,
            'member_tenant_id' => $memberTenantId,
            'code' => (string) $row['codigo'],
            'name' => (string) $row['nombre'],
            'type' => ($row['tipo'] ?? '') === 'EX' ? 'external' : 'internal',
        ];

        foreach (self::FLAGS as $column => $legacyColumn) {
            $member[$column] = ($row[$legacyColumn] ?? '') === 'S' ? 1 : 0;
        }

        return [...$member, 'position' => (int) $row['id']];
    }

    /**
     * The WHERE clause (with a leading space, or empty) and its parameters
     * selecting $filters from tenant_network_members `m` joined with tenants `t`.
     *
     * @param  Filters  $filters
     * @return array{0: string, 1: list<string|int>}
     */
    public static function centralWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        foreach (self::validated($filters) as $filter => $value) {
            [$conditions[], $param] = match ($filter) {
                'type' => ['m.type = ?', $value],
                'code' => ['m.code = ?', $value],
                'database' => ['t.db_database = ?', $value],
                default => ["m.{$filter} = ?", $value ? 1 : 0],
            };
            $params[] = $param;
        }

        return [$conditions === [] ? '' : ' AND '.implode(' AND ', $conditions), $params];
    }

    /**
     * The WHERE clause (with a leading space, or empty) and its parameters
     * selecting $filters from the legacy `redglobal` table.
     *
     * @param  Filters  $filters
     * @return array{0: string, 1: list<string>}
     */
    public static function legacyWhere(array $filters): array
    {
        $conditions = [];
        $params = [];

        foreach (self::validated($filters) as $filter => $value) {
            if (isset(self::FLAGS[$filter])) {
                $column = self::FLAGS[$filter];
                $conditions[] = $value ? "{$column} = 'S'" : "({$column} IS NULL OR {$column} <> 'S')";

                continue;
            }

            [$conditions[], $params[]] = match ($filter) {
                'type' => ['tipo = ?', self::TYPES[$value]],
                'code' => ['codigo = ?', $value],
                'database' => ['base = ?', $value],
            };
        }

        return [$conditions === [] ? '' : ' WHERE '.implode(' AND ', $conditions), $params];
    }

    /**
     * @param  Filters  $filters
     * @return list<array<string, mixed>>
     */
    private static function centralRows(array $filters): array
    {
        [$where, $params] = self::centralWhere($filters);

        $statement = CentralDatabase::connection()->prepare(
            'SELECT m.*, t.db_host, t.db_port, t.db_database, t.db_username, t.db_password
            FROM tenant_network_members m
            JOIN tenants t ON t.id = m.member_tenant_id
            WHERE m.tenant_id = ? AND t.is_active = 1'.$where.'
            ORDER BY m.position, m.id'
        );
        $statement->execute([Tenancy::current()['id'], ...$params]);

        return $statement->fetchAll();
    }

    /**
     * Keeps the row's values as they are, only filling the columns an older
     * `redglobal` lacks with an empty string.
     *
     * @param  array<string, mixed>  $row
     * @return LegacyRow
     */
    public static function normalizeLegacyRow(array $row): array
    {
        $legacy = ['id' => (int) $row['id']];

        foreach (['codigo', 'base', 'usuario', 'nombre', 'tipo', ...array_values(self::FLAGS)] as $column) {
            $legacy[$column] = (string) ($row[$column] ?? '');
        }

        return $legacy;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private static function validated(array $filters): array
    {
        $unknown = array_diff(array_keys($filters), ['type', 'code', 'database', ...array_keys(self::FLAGS)]);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown network filter: '.implode(', ', $unknown));
        }

        if (isset($filters['type']) && ! isset(self::TYPES[$filters['type']])) {
            throw new InvalidArgumentException("Unknown network member type: {$filters['type']}");
        }

        return $filters;
    }
}
