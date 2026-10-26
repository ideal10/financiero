<?php

namespace App;

use RuntimeException;

/**
 * Resolves the current tenant from the request host against the central
 * `tenants` registry (see Phase 2). Cached only for the lifetime of the
 * current request (a static property reset on every new process) —
 * deliberately not persisted in $_SESSION, to avoid a stale tenant
 * resolution leaking across requests on a shared, persistent worker.
 *
 * Not yet wired into comun.inc/Helpers.php's connection layer (Phase 3) —
 * standing up in isolation first, per the plan.
 */
class Tenancy
{
    /** @var array{base: string, host: string, port: string, user: string, password: string}|null */
    private static ?array $current = null;

    /**
     * @return array{base: string, host: string, port: string, user: string, password: string}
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
            'SELECT * FROM tenants WHERE domain = :domain AND active = 1 LIMIT 1'
        );
        $statement->execute(['domain' => $domain]);
        $tenant = $statement->fetch();

        if (! $tenant) {
            throw new RuntimeException("Unknown or inactive tenant for domain: {$domain}");
        }

        return [
            'base' => $tenant['db_database'],
            'host' => $tenant['db_host'],
            'port' => $tenant['db_port'],
            'user' => $tenant['db_username'],
            'password' => $tenant['db_password'],
        ];
    }
}
