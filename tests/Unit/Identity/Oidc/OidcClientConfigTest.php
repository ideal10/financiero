<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Oidc;

use App\Identity\Oidc\OidcClientConfig;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OidcClientConfigTest extends TestCase
{
    private const array NAMES = ['IDENTITY_ISSUER', 'IDENTITY_CLIENT_ID', 'IDENTITY_CLIENT_SECRET', 'IDENTITY_REDIRECT_URI', 'IDENTITY_ENTITY_ID'];

    protected function tearDown(): void
    {
        foreach (self::NAMES as $name) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        }
    }

    public function test_it_reads_the_registration_from_the_environment(): void
    {
        $values = ['https://accounts.test/', 'client', 'secret', 'https://acme.test/identity/callback', '01JENTITY00000000000000000'];
        foreach (self::NAMES as $i => $name) {
            putenv("{$name}={$values[$i]}");
        }

        $config = OidcClientConfig::fromEnv();

        $this->assertSame('https://accounts.test', $config->issuer);
        $this->assertSame('client', $config->clientId);
        $this->assertSame('01JENTITY00000000000000000', $config->entityId);
    }

    public function test_missing_settings_are_named(): void
    {
        putenv('IDENTITY_ISSUER=https://accounts.test');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('IDENTITY_CLIENT_ID, IDENTITY_CLIENT_SECRET, IDENTITY_REDIRECT_URI, IDENTITY_ENTITY_ID');

        OidcClientConfig::fromEnv();
    }
}
