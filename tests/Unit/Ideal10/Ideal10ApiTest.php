<?php

declare(strict_types=1);

namespace Tests\Unit\Ideal10;

use App\Ideal10\Ideal10Api;
use App\Ideal10\Ideal10ApiUnavailable;
use PHPUnit\Framework\TestCase;

final class Ideal10ApiTest extends TestCase
{
    public function test_it_needs_the_url_and_token_configured(): void
    {
        $saved = [getenv('IDEAL10_API_URL'), getenv('IDEAL10_API_TOKEN'), $_ENV['IDEAL10_API_URL'] ?? null, $_ENV['IDEAL10_API_TOKEN'] ?? null];
        putenv('IDEAL10_API_URL');
        putenv('IDEAL10_API_TOKEN');
        unset($_ENV['IDEAL10_API_URL'], $_ENV['IDEAL10_API_TOKEN'], $_SERVER['IDEAL10_API_URL'], $_SERVER['IDEAL10_API_TOKEN']);

        try {
            $_ENV['IDEAL10_API_URL'] = 'https://ideal-10.com';
            $this->expectException(Ideal10ApiUnavailable::class);
            Ideal10Api::fromEnv();
        } finally {
            unset($_ENV['IDEAL10_API_URL']);
            if ($saved[2] !== null) {
                $_ENV['IDEAL10_API_URL'] = $saved[2];
            }
            if ($saved[3] !== null) {
                $_ENV['IDEAL10_API_TOKEN'] = $saved[3];
            }
        }
    }
}
