<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use RuntimeException;

/**
 * This deployment's registration with the central AMS issuer, from the
 * environment. AMS prints the values when the client is registered
 * (`php artisan identity:client {entity}` on AMS):
 *
 * - IDENTITY_ISSUER: the issuer URL (`iss`), e.g. https://accounts.ideal-10.com
 * - IDENTITY_CLIENT_ID, IDENTITY_CLIENT_SECRET
 * - IDENTITY_REDIRECT_URI: this deployment's `/identity/callback`
 * - IDENTITY_ENTITY_ID: the AMS entity ULID this deployment serves; the ID
 *   token's `entity.id` must match it
 */
final readonly class OidcClientConfig
{
    public function __construct(
        public string $issuer,
        public string $clientId,
        public string $clientSecret,
        public string $redirectUri,
        public string $entityId,
    ) {
    }

    /**
     * @throws RuntimeException naming the missing variables
     */
    public static function fromEnv(): self
    {
        $values = [];
        $missing = [];

        foreach (['IDENTITY_ISSUER', 'IDENTITY_CLIENT_ID', 'IDENTITY_CLIENT_SECRET', 'IDENTITY_REDIRECT_URI', 'IDENTITY_ENTITY_ID'] as $name) {
            $value = trim((string) env($name));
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
