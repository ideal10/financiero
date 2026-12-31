<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

/**
 * A tenant's AMS bridge tokens in its central `tenants` row: `ams_token`,
 * the bearer financiero presents to AMS, and `ams_inbound_token`, the one
 * AMS presents to financiero's api/*.php. Written by `ams-configure
 * --tenant` and the "Puente AMS" screen; read per request through
 * Tenancy::setting(), which falls back to `.env` while a column is empty.
 * A replaced inbound token stays accepted for PREVIOUS_TOKEN_HOURS, so AMS
 * is not refused while it still has the old one.
 */
final class TenantAmsTokens
{
    private const int PREVIOUS_TOKEN_HOURS = 24;

    /** MariaDB's SQLSTATE for a column that is not there. */
    private const string UNKNOWN_COLUMN = '42S22';

    /** The columns this class reads and writes. */
    private const array COLUMNS = ['ams_token', 'ams_inbound_token'];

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
     * The tenant's own tokens; null when its column is empty.
     *
     * @return array{ams_token: string|null, ams_inbound_token: string|null}
     *
     * @throws RuntimeException when no tenant has $tenantId
     */
    public function find(string $tenantId): array
    {
        $statement = $this->central->prepare('SELECT ams_token, ams_inbound_token FROM tenants WHERE id = ? LIMIT 1');
        $statement->execute([$tenantId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException("Unknown tenant: {$tenantId}");
        }

        return [
            'ams_token' => self::nullIfEmpty($row['ams_token']),
            'ams_inbound_token' => self::nullIfEmpty($row['ams_inbound_token']),
        ];
    }

    /**
     * Writes only the tokens given; the other column keeps its value.
     *
     * @param  array{ams_token?: string, ams_inbound_token?: string}  $tokens
     *
     * @throws RuntimeException when no tenant has $tenantId
     */
    public function save(string $tenantId, array $tokens): void
    {
        $tokens = array_intersect_key($tokens, array_flip(self::COLUMNS));
        if ($tokens === []) {
            return;
        }

        $this->find($tenantId);

        if (isset($tokens['ams_inbound_token'])) {
            $this->keepInboundToken($tenantId, $tokens['ams_inbound_token']);
        }

        $assignments = implode(', ', array_map(fn (string $column): string => "{$column} = ?", array_keys($tokens)));
        $this->central->prepare("UPDATE tenants SET {$assignments}, updated_at = NOW() WHERE id = ?")
            ->execute([...array_values($tokens), $tenantId]);
    }

    /**
     * Keeps the inbound token $next replaces, until its hours run out. Nothing
     * to keep in a central DB that `php central-migrate` has not updated yet.
     */
    private function keepInboundToken(string $tenantId, string $next): void
    {
        try {
            $this->central->prepare(
                "UPDATE tenants SET ams_inbound_token_previous = ams_inbound_token, ams_inbound_token_previous_until = ?
                 WHERE id = ? AND ams_inbound_token <> '' AND ams_inbound_token <> ?"
            )->execute([gmdate('Y-m-d H:i:s', time() + self::PREVIOUS_TOKEN_HOURS * 3600), $tenantId, $next]);
        } catch (PDOException $e) {
            if ($e->getCode() !== self::UNKNOWN_COLUMN) {
                throw $e;
            }
        }
    }

    /**
     * A new random inbound token, as `ams-configure` has always minted them.
     */
    public static function newInboundToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    private static function nullIfEmpty(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }
}
