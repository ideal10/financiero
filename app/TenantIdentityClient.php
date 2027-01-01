<?php

declare(strict_types=1);

namespace App;

use App\Identity\IdentityConfig;
use App\Identity\IdentityMode;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * A tenant's SSO client against the AMS issuer in its central `tenants` row:
 * `identity_client_id`, `identity_client_secret`, `identity_redirect_uri` and
 * `identity_entity_id`; and how its staff sign in, `identity_mode`. Written by
 * `identity-configure --tenant` and (the client) the "Puente AMS" screen; read
 * per request through Tenancy::setting() by App\Identity\Oidc\OidcClientConfig.
 */
final class TenantIdentityClient
{
    /**
     * The columns of the client. `identity_mode` is apart: the Puente AMS
     * screen reads these by name, also before `central-migrate` adds that one.
     */
    public const array COLUMNS = ['identity_client_id', 'identity_client_secret', 'identity_redirect_uri', 'identity_entity_id'];

    /** SQLSTATE of a column that does not exist. */
    private const string UNKNOWN_COLUMN = '42S22';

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
     * empty value (or null) empties the column.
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

    /**
     * The tenant's own mode, null when it follows IDENTITY_MODE.
     *
     * @throws RuntimeException when no tenant has $tenantId, the column is missing or the mode is not a known one
     */
    public function mode(string $tenantId): ?IdentityMode
    {
        $mode = $this->savedMode($tenantId);

        return $mode === null ? null : IdentityConfig::parseMode($mode);
    }

    /**
     * The same as it is saved, also when nobody knows it, for who replaces it.
     *
     * @throws RuntimeException when no tenant has $tenantId or the column is missing
     */
    public function savedMode(string $tenantId): ?string
    {
        $statement = $this->onMode('SELECT identity_mode FROM tenants WHERE id = ? LIMIT 1', [$tenantId]);
        $mode = $statement->fetchColumn();

        if ($mode === false) {
            throw new RuntimeException("Unknown tenant: {$tenantId}");
        }

        return self::nullIfEmpty($mode);
    }

    /**
     * Takes effect on the tenant's next request; open sessions stay open.
     *
     * @param  IdentityMode|null  $mode  null to follow IDENTITY_MODE
     *
     * @throws RuntimeException when no tenant has $tenantId or the column is missing
     */
    public function saveMode(string $tenantId, ?IdentityMode $mode): void
    {
        $this->find($tenantId);
        $this->onMode('UPDATE tenants SET identity_mode = ?, updated_at = NOW() WHERE id = ?', [$mode?->value, $tenantId]);
    }

    /**
     * @return list<string>
     */
    public function activeDomains(): array
    {
        return $this->central->query('SELECT domain FROM tenants WHERE is_active = 1 ORDER BY domain')->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @param  list<string|null>  $values
     */
    private function onMode(string $sql, array $values): PDOStatement
    {
        try {
            $statement = $this->central->prepare($sql);
            $statement->execute($values);

            return $statement;
        } catch (PDOException $e) {
            throw $e->getCode() === self::UNKNOWN_COLUMN
                ? new RuntimeException('The central registry has no identity_mode yet: run `php central-migrate`.', 0, $e)
                : $e;
        }
    }

    private static function nullIfEmpty(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }
}
