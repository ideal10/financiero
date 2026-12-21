<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use App\Identity\Oidc\IdTokenVerifier;
use App\Identity\Oidc\SignInFailed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IdTokenVerifierTest extends TestCase
{
    private const int NOW = 1_800_000_000;

    public function test_a_valid_token_returns_its_claims(): void
    {
        $token = TestIssuer::sign(TestIssuer::claims('n-1', self::NOW));

        $claims = (new IdTokenVerifier(TestIssuer::config()))->verify($token, TestIssuer::jwks(), 'n-1', self::NOW);

        $this->assertSame('01JACCOUNT0000000000000000', $claims['sub']);
        $this->assertSame(TestIssuer::ENTITY_ID, $claims['entity']['id']);
    }

    public function test_an_audience_list_naming_the_client_is_accepted(): void
    {
        $token = TestIssuer::sign(TestIssuer::claims('n-1', self::NOW, ['aud' => ['other', TestIssuer::CLIENT_ID], 'azp' => null]));

        $this->assertIsArray((new IdTokenVerifier(TestIssuer::config()))->verify($token, TestIssuer::jwks(), 'n-1', self::NOW));
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function badClaims(): iterable
    {
        yield 'another issuer' => [['iss' => 'https://evil.test']];
        yield 'another audience' => [['aud' => 'someone-else']];
        yield 'another authorized party' => [['azp' => 'someone-else']];
        yield 'expired' => [['exp' => self::NOW - 61]];
        yield 'issued in the future' => [['iat' => self::NOW + 61]];
        yield 'another nonce' => [['nonce' => 'replayed']];
        yield 'no subject' => [['sub' => null]];
        yield 'another entity' => [['entity' => ['id' => '01JOTHERENTITY000000000000']]];
        yield 'no entity' => [['entity' => null]];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('badClaims')]
    public function test_a_token_with_bad_claims_is_refused(array $overrides): void
    {
        $token = TestIssuer::sign(TestIssuer::claims('n-1', self::NOW, $overrides));

        $this->expectException(SignInFailed::class);

        (new IdTokenVerifier(TestIssuer::config()))->verify($token, TestIssuer::jwks(), 'n-1', self::NOW);
    }

    public function test_a_token_signed_by_another_key_is_refused(): void
    {
        $other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $token = TestIssuer::sign(TestIssuer::claims('n-1', self::NOW), $other);

        $this->expectException(SignInFailed::class);

        (new IdTokenVerifier(TestIssuer::config()))->verify($token, TestIssuer::jwks(), 'n-1', self::NOW);
    }

    public function test_a_tampered_token_is_refused(): void
    {
        [$header, , $signature] = explode('.', TestIssuer::sign(TestIssuer::claims('n-1', self::NOW)));
        $forged = TestIssuer::sign(TestIssuer::claims('n-1', self::NOW, ['sub' => '01JATTACKER000000000000000']));
        $token = $header.'.'.explode('.', $forged)[1].'.'.$signature;

        $this->expectException(SignInFailed::class);

        (new IdTokenVerifier(TestIssuer::config()))->verify($token, TestIssuer::jwks(), 'n-1', self::NOW);
    }

    public function test_an_unknown_key_id_is_refused(): void
    {
        $token = TestIssuer::sign(TestIssuer::claims('n-1', self::NOW), null, 'rotated-away');

        $this->expectException(SignInFailed::class);

        (new IdTokenVerifier(TestIssuer::config()))->verify($token, TestIssuer::jwks(), 'n-1', self::NOW);
    }

    public function test_a_token_for_another_entity_says_so(): void
    {
        $token = TestIssuer::sign(TestIssuer::claims('n-1', self::NOW, ['entity' => ['id' => 'other']]));

        try {
            (new IdTokenVerifier(TestIssuer::config()))->verify($token, TestIssuer::jwks(), 'n-1', self::NOW);
            $this->fail('Expected SignInFailed.');
        } catch (SignInFailed $e) {
            $this->assertStringContainsString('esta entidad', $e->getMessage());
        }
    }
}
