<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

/**
 * A tenant's SSO client against the AMS issuer in its central `tenants` row:
 * `identity_client_id`, `identity_client_secret`, `identity_redirect_uri` and
 * `identity_entity_id`. Written by `identity-configure --tenant` and the
 * "Puente AMS" screen; read per request through Tenancy::setting() by
 * App\Identity\Oidc\OidcClientConfig, which falls back to the IDENTITY_*
 * variables of `.env` while a column is empty.
 */
final class TenantIdentityClient
{
    /** The columns this class reads and writes. */
    public const array COLUMNS = ['identity_client_id', 'identity_client_secret', 'identity_redirect_uri', 'identity_entity_id'];

    public function __construct(private readonly PDO $central)
    {
    }

    /**
     * The id of the tenant registered for $domain (active or not), or null.
     */
    public function idForDomain(string $domain): ?string
    {
        $statement = $this->central->prepare('SELECT id FROM tenants WHERE domain = ? LIMIT 1');
        $statement->execute([$domain]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (string) $id;
    }

    /**
     * The tenant's own SSO client settings; null when a column is empty.
     *
     * @return array{identity_client_id: string|null, identity_client_secret: string|null, identity_redirect_uri: string|null, identity_entity_id: string|null}
     *
     * @throws RuntimeException when no tenant has $tenantId
     */
    public function find(string $tenantId): array
    {
        $statement = $this->central->prepare('SELECT '.implode(', ', self::COLUMNS).' FROM tenants WHERE id = ? LIMIT 1');
        $statement->execute([$tenantId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException("Unknown tenant: {$tenantId}");
        }

        return [
            'identity_client_id' => self::nullIfEmpty($row['identity_client_id']),
            'identity_client_secret' => self::nullIfEmpty($row['identity_client_secret']),
            'identity_redirect_uri' => self::nullIfEmpty($row['identity_redirect_uri']),
            'identity_entity_id' => self::nullIfEmpty($row['identity_entity_id']),
        ];
    }

    /**
     * Writes only the settings given; the other columns keep their value. An
     * empty value (or null) empties the column, so that setting falls back to
     * `.env` again.
     *
     * @param  array{identity_client_id?: string|null, identity_client_secret?: string|null, identity_redirect_uri?: string|null, identity_entity_id?: string|null}  $settings
     *
     * @throws RuntimeException when no tenant has $tenantId
     */
    public function save(string $tenantId, array $settings): void
    {
        $settings = array_intersect_key($settings, array_flip(self::COLUMNS));
        if ($settings === []) {
            return;
        }

        $this->find($tenantId);

        $assignments = implode(', ', array_map(fn (string $column): string => "{$column} = ?", array_keys($settings)));
        $this->central->prepare("UPDATE tenants SET {$assignments}, updated_at = NOW() WHERE id = ?")
            ->execute([...array_map(self::nullIfEmpty(...), array_values($settings)), $tenantId]);
    }

    private static function nullIfEmpty(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }
}
