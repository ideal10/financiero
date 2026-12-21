<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use App\Identity\Oidc\RsaJwk;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RsaJwkTest extends TestCase
{
    public function test_the_pem_is_the_public_key_of_the_jwk(): void
    {
        $expected = openssl_pkey_get_details(TestIssuer::key())['key'];

        $this->assertSame($expected, RsaJwk::toPem(TestIssuer::jwks()[0]));
    }

    public function test_a_non_rsa_jwk_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        RsaJwk::toPem(['kty' => 'EC', 'x' => 'a', 'y' => 'b']);
    }
}
