<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use InvalidArgumentException;

/**
 * Checks an ID token from the AMS issuer (OpenID Connect Core §3.1.3.7):
 * RS256 signature by a key of the issuer's JWKS, `iss`, `aud`/`azp`, `exp`,
 * `iat`, the `nonce` of the sign-in that asked for it, and the `entity`
 * claim naming this deployment's entity.
 */
final readonly class IdTokenVerifier
{
    /** Seconds of clock difference tolerated between AMS and Financiero. */
    private const int LEEWAY = 60;

    public function __construct(private OidcClientConfig $config)
    {
    }

    /**
     * @param  list<array<string, mixed>>  $jwks  the issuer's keys (`keys` of its JWKS)
     * @return array<string, mixed> the verified claims
     *
     * @throws SignInFailed when any check fails
     */
    public function verify(string $idToken, array $jwks, string $nonce, int $now): array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw self::invalid('the ID token is not a JWT');
        }

        [$encodedHeader, $encodedClaims, $encodedSignature] = $parts;
        $header = json_decode((string) Base64Url::decode($encodedHeader), true);
        $claims = json_decode((string) Base64Url::decode($encodedClaims), true);
        $signature = Base64Url::decode($encodedSignature);

        if (! is_array($header) || ! is_array($claims) || $signature === null) {
            throw self::invalid('the ID token cannot be decoded');
        }

        if (($header['alg'] ?? null) !== 'RS256') {
            throw self::invalid('the ID token is not signed with RS256');
        }

        $key = $this->keyFor($jwks, is_string($header['kid'] ?? null) ? $header['kid'] : null);
        $publicKey = openssl_pkey_get_public($key);

        if ($publicKey === false || openssl_verify($encodedHeader.'.'.$encodedClaims, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw self::invalid('the ID token signature does not verify');
        }

        $audience = $claims['aud'] ?? null;
        $audiences = is_array($audience) ? $audience : [$audience];

        $failure = match (true) {
            ($claims['iss'] ?? null) !== $this->config->issuer => 'iss is not the configured issuer',
            ! in_array($this->config->clientId, $audiences, true) => 'aud does not name this client',
            isset($claims['azp']) && $claims['azp'] !== $this->config->clientId => 'azp is another client',
            ! is_int($claims['exp'] ?? null) || $claims['exp'] < $now - self::LEEWAY => 'the ID token expired',
            ! is_int($claims['iat'] ?? null) || $claims['iat'] > $now + self::LEEWAY => 'the ID token was issued in the future',
            ! is_string($claims['nonce'] ?? null) || ! hash_equals($nonce, $claims['nonce']) => 'nonce does not match the sign-in',
            ! is_string($claims['sub'] ?? null) || $claims['sub'] === '' => 'sub is missing',
            (($claims['entity'] ?? [])['id'] ?? null) !== $this->config->entityId => 'entity is not this deployment\'s entity',
            default => null,
        };

        if ($failure !== null) {
            throw self::invalid($failure, $failure === 'entity is not this deployment\'s entity'
                ? 'Su cuenta de IDEAL.10 no inició sesión para esta entidad.'
                : null);
        }

        return $claims;
    }

    /**
     * @param  list<array<string, mixed>>  $jwks
     */
    private function keyFor(array $jwks, ?string $kid): string
    {
        foreach ($jwks as $jwk) {
            if (! is_array($jwk) || ($jwk['kty'] ?? null) !== 'RSA' || (($jwk['use'] ?? 'sig') !== 'sig')) {
                continue;
            }
            if ($kid !== null && ($jwk['kid'] ?? null) !== $kid) {
                continue;
            }

            try {
                return RsaJwk::toPem($jwk);
            } catch (InvalidArgumentException) {
                continue;
            }
        }

        throw self::invalid('no issuer key matches the ID token');
    }

    private static function invalid(string $reason, ?string $message = null): SignInFailed
    {
        return new SignInFailed(
            $message ?? 'No fue posible validar el inicio de sesión de IDEAL.10. Intente de nuevo.',
            0,
            new InvalidArgumentException('Invalid ID token: '.$reason.'.'),
        );
    }
}
