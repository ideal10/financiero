<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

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
 * client, so the last four come from the tenant's central registry row
 * (identity_client_id, identity_client_secret, identity_redirect_uri,
 * identity_entity_id) when set, each falling back to its `.env` variable
 * while the column is empty. The issuer is one for the whole ecosystem and
 * always comes from `.env`.
 */
final readonly class OidcClientConfig
{
    /** Each per-tenant variable and the `tenants` column that overrides it. */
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
     * The registration from `.env`, with the current tenant's own client
     * settings taking precedence when tenancy is on (see the class docblock).
     *
     * @throws RuntimeException naming the missing variables
     */
    public static function fromEnv(): self
    {
        return self::build(Tenancy::setting(...));
    }

    /**
     * The registration of a tenant that is not the request's, for the command
     * line: its own columns, each falling back to `.env` as fromEnv() does.
     *
     * @param  array<string, string|null>  $row  as TenantIdentityClient::find() gives it
     *
     * @throws RuntimeException naming the missing variables
     */
    public static function forTenant(array $row): self
    {
        return self::build(static fn (string $column): ?string => $row[$column] ?? null);
    }

    /**
     * @param  Closure(string): ?string  $tenantValue  the tenant's value of a column, null when it has none
     */
    private static function build(Closure $tenantValue): self
    {
        $values = [];
        $missing = [];

        foreach (['IDENTITY_ISSUER', 'IDENTITY_CLIENT_ID', 'IDENTITY_CLIENT_SECRET', 'IDENTITY_REDIRECT_URI', 'IDENTITY_ENTITY_ID'] as $name) {
            $column = self::TENANT_COLUMNS[$name] ?? null;
            $value = trim(($column === null ? null : $tenantValue($column)) ?? (string) env($name));
            if ($value === '') {
                $missing[] = $name;
            }
            $values[] = $value;
        }

        if ($missing !== []) {
            throw new RuntimeException('IDENTITY_MODE=idp needs '.implode(', ', $missing).'.');
        }

        return new self(rtrim($values[0], '/'), $values[1], $values[2], $values[3], $values[4]);
    }
}
