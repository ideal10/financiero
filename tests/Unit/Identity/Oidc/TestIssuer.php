<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use App\Identity\Oidc\Base64Url;
use App\Identity\Oidc\OidcClientConfig;
use OpenSSLAsymmetricKey;

/**
 * A stand-in for the AMS issuer in tests: its configuration, an RSA key
 * pair (made once per process), its JWKS and signed ID tokens.
 */
final class TestIssuer
{
    public const string ISSUER = 'https://accounts.test';

    public const string CLIENT_ID = '01JCLIENT00000000000000000';

    public const string ENTITY_ID = '01JENTITY00000000000000000';

    public const string KID = 'test-key';

    public const string SUBJECT = '01JACCOUNT0000000000000000';

    private static ?OpenSSLAsymmetricKey $key = null;

    public static function config(): OidcClientConfig
    {
        return new OidcClientConfig(self::ISSUER, self::CLIENT_ID, 'secret', 'https://acme.financiero.test/identity/callback', self::ENTITY_ID);
    }

    public static function key(): OpenSSLAsymmetricKey
    {
        return self::$key ??= openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    }

    /**
     * @return list<array<string, string>>
     */
    public static function jwks(): array
    {
        $rsa = openssl_pkey_get_details(self::key())['rsa'];

        return [['kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => self::KID, 'n' => Base64Url::encode($rsa['n']), 'e' => Base64Url::encode($rsa['e'])]];
    }

    /**
     * @return array<string, mixed>
     */
    public static function metadata(): array
    {
        return [
            'issuer' => self::ISSUER,
            'authorization_endpoint' => self::ISSUER.'/oauth/authorize',
            'token_endpoint' => self::ISSUER.'/oauth/token',
            'jwks_uri' => self::ISSUER.'/oauth/jwks',
            'end_session_endpoint' => self::ISSUER.'/oauth/logout',
            'claims_supported' => ['sub', 'email', 'entity', 'financiero_user', 'support'],
        ];
    }

    /**
     * Claims AMS issues for this deployment's entity and a person linked to user
     * 7 (InMemoryUserDirectory::user()), with $overrides merged in (a null
     * override removes the claim).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function claims(string $nonce, int $now, array $overrides = []): array
    {
        $claims = array_merge([
            'iss' => self::ISSUER,
            'aud' => self::CLIENT_ID,
            'azp' => self::CLIENT_ID,
            'sub' => self::SUBJECT,
            'iat' => $now,
            'exp' => $now + 3600,
            'nonce' => $nonce,
            'email' => 'ana@acme.test',
            'email_verified' => true,
            'name' => 'Ana Pérez',
            'entity' => ['id' => self::ENTITY_ID, 'slug' => 'acme', 'subdomain' => 'acme', 'name' => 'Acme'],
            'financiero_user' => self::financieroUser(7, '1007'),
        ], $overrides);

        return array_filter($claims, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * The `financiero_user` claim, with the hash as the contract with AMS
     * writes it.
     *
     * @return array{id: int, document_hash: string}
     */
    public static function financieroUser(int $id, string $document): array
    {
        return ['id' => $id, 'document_hash' => hash('sha256', self::SUBJECT.':'.$document)];
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    public static function sign(array $claims, ?OpenSSLAsymmetricKey $key = null, string $kid = self::KID): string
    {
        $input = Base64Url::encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $kid]))
            .'.'.Base64Url::encode((string) json_encode($claims));
        openssl_sign($input, $signature, $key ?? self::key(), OPENSSL_ALGO_SHA256);

        return $input.'.'.Base64Url::encode($signature);
    }
}
