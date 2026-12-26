<?php

declare(strict_types=1);

namespace Tests\Unit;

/** Bridge settings for the tests that call AMS as the tenant "castillo". */
trait ConfiguresAmsBridge
{
    private const array AMS_BRIDGE = ['AMS_SCHEME' => 'http', 'AMS_HOST' => 'ams.test', 'AMS_PORT' => '80', 'AMS_TOKEN' => 'secret'];

    /** @var array<string, mixed> */
    private array $environmentBefore = [];

    private ?string $hostBefore = null;

    protected function setUp(): void
    {
        $this->environmentBefore = $_ENV;
        $this->hostBefore = $_SERVER['HTTP_HOST'] ?? null;
        $_ENV = [...$_ENV, ...self::AMS_BRIDGE];
        $_SERVER['HTTP_HOST'] = 'castillo.financiero.test';
    }

    protected function tearDown(): void
    {
        $_ENV = $this->environmentBefore;
        if ($this->hostBefore === null) {
            unset($_SERVER['HTTP_HOST']);
        } else {
            $_SERVER['HTTP_HOST'] = $this->hostBefore;
        }
    }
}
