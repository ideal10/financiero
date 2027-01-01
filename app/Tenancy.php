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
    /** @var array{id: string, legacy_domain_code: string|null, base: string, host: string, port: string, user: string, password: string, ams_token: string|null, ams_inbound_token: string|null, ams_inbound_token_previous?: string|null, ams_inbound_token_previous_until?: string|null, identity_client_id: string|null, identity_client_secret: string|null, identity_redirect_uri: string|null, identity_entity_id: string|null, identity_mode?: string|null}|null */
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
     * @return array{id: string, legacy_domain_code: string|null, base: string, host: string, port: string, user: string, password: string, ams_token: string|null, ams_inbound_token: string|null, ams_inbound_token_previous?: string|null, ams_inbound_token_previous_until?: string|null, identity_client_id: string|null, identity_client_secret: string|null, identity_redirect_uri: string|null, identity_entity_id: string|null, identity_mode?: string|null}
     */
    public static function current(): array
    {
        self::$current ??= self::resolve();

        return self::$current;
    }

    /**
     * One of the current tenant's own settings from its registry row (the
     * AMS bridge tokens, the SSO client, the sign-in mode), or null when it should come from
     * `.env` instead: tenancy off, no request host (the CLI has no tenant)
     * or the tenant's column empty.
     *
     * @param  'ams_token'|'ams_inbound_token'|'ams_inbound_token_previous'|'ams_inbound_token_previous_until'|'identity_client_id'|'identity_client_secret'|'identity_redirect_uri'|'identity_entity_id'|'identity_mode'  $key
     */
    public static function setting(string $key): ?string
    {
        if (Request::host() === '' || ! self::isEnabled()) {
            return null;
        }

        $value = self::current()[$key] ?? null;

        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * Binds the active session to the request's tenant: every tenant shares
     * one session store, so a session ID copied from one tenant's host must
     * not log anyone in on another's. An unbound session is bound to the
     * current tenant; one bound to another tenant is emptied and given a new
     * ID. A no-op with tenancy off, on the CLI, or before session_start().
     */
    public static function guardSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || Request::host() === '' || ! self::isEnabled()) {
            return;
        }

        $tenantId = self::current()['id'];

        if (($_SESSION['tenant_id'] ?? null) === $tenantId) {
            return;
        }

        if (isset($_SESSION['tenant_id'])) {
            $_SESSION = [];
            session_regenerate_id(true);
        }

        $_SESSION['tenant_id'] = $tenantId;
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
            throw new UnknownTenant("Unknown or inactive tenant for domain: {$domain}");
        }

        return [
            'id' => (string) $tenant['id'],
            'legacy_domain_code' => $tenant['legacy_domain_code'],
            'base' => $tenant['db_database'],
            'host' => $tenant['db_host'],
            'port' => (string) $tenant['db_port'],
            'user' => $tenant['db_username'],
            'password' => $tenant['db_password'],
            'ams_token' => $tenant['ams_token'],
            'ams_inbound_token' => $tenant['ams_inbound_token'],
            // Absent until `php central-migrate` adds them.
            'ams_inbound_token_previous' => $tenant['ams_inbound_token_previous'] ?? null,
            'ams_inbound_token_previous_until' => $tenant['ams_inbound_token_previous_until'] ?? null,
            'identity_client_id' => $tenant['identity_client_id'],
            'identity_client_secret' => $tenant['identity_client_secret'],
            'identity_redirect_uri' => $tenant['identity_redirect_uri'],
            'identity_entity_id' => $tenant['identity_entity_id'],
            // Absent until `php central-migrate` adds it.
            'identity_mode' => $tenant['identity_mode'] ?? null,
        ];
    }
}
