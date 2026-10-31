<?php

namespace App;

use RuntimeException;

/**
 * Resolves the current tenant from the request host against the central
 * `tenants` registry (Database/Central). Cached only for the lifetime of the
 * current request (a static property reset on every new process) —
 * deliberately not persisted in $_SESSION, to avoid a stale tenant
 * resolution leaking across requests on a shared, persistent worker.
 *
 * Only in use with TENANCY_ENABLED=true (see isEnabled()); otherwise the app
 * runs single-tenant, as it did before the registry existed.
 */
class Tenancy
{
    /** @var array{id: string, legacy_domain_code: string|null, base: string, host: string, port: string, user: string, password: string}|null */
    private static ?array $current = null;

    /**
     * Whether TENANCY_ENABLED turns multi-tenancy on, which changes what DB_*
     * point at: the central registry instead of the one tenant DB. Unset
     * means off; an unrecognized value throws rather than reading as off, so
     * a typo cannot run the legacy pages against the central DB.
     *
     * @throws RuntimeException when TENANCY_ENABLED is not a boolean
     */
    public static function isEnabled(): bool
    {
        $value = env('TENANCY_ENABLED', 'false');

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            ?? throw new RuntimeException("TENANCY_ENABLED must be true or false, got: {$value}");
    }

    /**
     * @return array{id: string, legacy_domain_code: string|null, base: string, host: string, port: string, user: string, password: string}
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
            'id' => (string) $tenant['id'],
            'legacy_domain_code' => $tenant['legacy_domain_code'],
            'base' => $tenant['db_database'],
            'host' => $tenant['db_host'],
            'port' => (string) $tenant['db_port'],
            'user' => $tenant['db_username'],
            'password' => $tenant['db_password'],
        ];
    }
}
