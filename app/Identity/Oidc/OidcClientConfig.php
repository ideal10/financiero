<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use App\Request;
use App\Tenancy;
use Closure;
use RuntimeException;

/**
 * This deployment's registration with the central AMS issuer. AMS prints the
 * values when the client is registered (`php artisan identity:client {entity}`
 * on AMS):
 *
 * - IDENTITY_ISSUER: the issuer URL (`iss`), e.g. https://accounts.ideal-10.com
 * - IDENTITY_CLIENT_ID, IDENTITY_CLIENT_SECRET
 * - IDENTITY_REDIRECT_URI: this deployment's `/identity/callback`
 * - IDENTITY_ENTITY_ID: the AMS entity ULID this deployment serves; the ID
 *   token's `entity.id` must match it
 *
 * With TENANCY_ENABLED=true each tenant is its own AMS entity with its own
 * client, so the last four come only from the tenant's central registry row
 * (identity_client_id, identity_client_secret, identity_redirect_uri,
 * identity_entity_id). An empty column is a missing setting: the `.env`
 * variable would be the client of another entity, whose secret would then
 * open this one. The issuer is one for the whole ecosystem and always comes
 * from `.env`.
 */
final readonly class OidcClientConfig
{
    /** Each per-tenant variable and the `tenants` column that holds it with tenancy on. */
    private const array TENANT_COLUMNS = [
        'IDENTITY_CLIENT_ID' => 'identity_client_id',
        'IDENTITY_CLIENT_SECRET' => 'identity_client_secret',
        'IDENTITY_REDIRECT_URI' => 'identity_redirect_uri',
        'IDENTITY_ENTITY_ID' => 'identity_entity_id',
    ];

    public function __construct(
        public string $issuer,
        public string $clientId,
        public string $clientSecret,
        public string $redirectUri,
        public string $entityId,
    ) {
    }

    /**
     * The registration from `.env`, or the current tenant's with tenancy on
     * (see the class docblock).
     *
     * @throws RuntimeException naming the missing variables or columns
     */
    public static function fromEnv(): self
    {
        return self::build(Request::host() !== '' && Tenancy::isEnabled() ? Tenancy::setting(...) : null);
    }

    /**
     * The registration of a tenant that is not the request's, for the command
     * line.
     *
     * @param  array<string, string|null>  $row  as TenantIdentityClient::find() gives it
     *
     * @throws RuntimeException naming the missing variables or columns
     */
    public static function forTenant(array $row): self
    {
        return self::build(static fn (string $column): ?string => $row[$column] ?? null);
    }

    /**
     * @param  Closure(string): ?string|null  $tenantValue  the tenant's value of a column; null without a tenant
     */
    private static function build(?Closure $tenantValue): self
    {
        $values = [];
        $missing = [];

        foreach (['IDENTITY_ISSUER', 'IDENTITY_CLIENT_ID', 'IDENTITY_CLIENT_SECRET', 'IDENTITY_REDIRECT_URI', 'IDENTITY_ENTITY_ID'] as $name) {
            $column = $tenantValue === null ? null : self::TENANT_COLUMNS[$name] ?? null;
            $value = trim((string) ($column === null ? env($name) : $tenantValue($column)));
            if ($value === '') {
                $missing[] = $column ?? $name;
            }
            $values[] = $value;
        }

        if ($missing !== []) {
            throw new RuntimeException('IDENTITY_MODE=idp needs '.implode(', ', $missing).'.');
        }

        return new self(rtrim($values[0], '/'), $values[1], $values[2], $values[3], $values[4]);
    }
}
