<?php

namespace App;

use RuntimeException;

/**
 * Resolves the current tenant from the request host against the central
 * `tenants` registry (Database/Central). Cached only for the lifetime of the
 * current request (a static property reset on every new process) —
 * deliberately not persisted in $_SESSION, to avoid a stale tenant
 * resolution leaking across requests on a shared, persistent worker.
 */
class Tenancy
{
    /** @var array{id: int, base: string, host: string, port: string, user: string, password: string}|null */
    private static ?array $current = null;

    /**
     * @return array{id: int, base: string, host: string, port: string, user: string, password: string}
     */
    public static function current(): array
    {
        self::$current ??= self::resolve();

        return self::$current;
    }

    private static function resolve(): array
    {
        $domain = Request::tenantSubdomain();

        $statement = CentralDatabase::connection()->prepare(
            'SELECT * FROM tenants WHERE domain = :domain AND is_active = 1 LIMIT 1'
        );
        $statement->execute(['domain' => $domain]);
        $tenant = $statement->fetch();

        if (! $tenant) {
            throw new RuntimeException("Unknown or inactive tenant for domain: {$domain}");
        }

        return [
            'id' => (int) $tenant['id'],
            'base' => $tenant['db_database'],
            'host' => $tenant['db_host'],
            'port' => (string) $tenant['db_port'],
            'user' => $tenant['db_username'],
            'password' => $tenant['db_password'],
        ];
    }
}
