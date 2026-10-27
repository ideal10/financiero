<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Env;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Each case runs in its own process: they change the process environment
 * and the superglobals.
 */
final class EnvTest extends TestCase
{
    private const string KEY = 'FINANCIERO_ENV_TEST';

    #[RunInSeparateProcess]
    public function test_the_process_environment_wins_over_dotenv_values(): void
    {
        putenv(self::KEY.'=from-process');
        $_ENV[self::KEY] = 'from-dotenv';
        $_SERVER[self::KEY] = 'from-dotenv';

        $this->assertSame('from-process', Env::get(self::KEY));
    }

    #[RunInSeparateProcess]
    public function test_falls_back_to_env_superglobal(): void
    {
        $_ENV[self::KEY] = 'from-dotenv';

        $this->assertSame('from-dotenv', Env::get(self::KEY));
    }

    #[RunInSeparateProcess]
    public function test_falls_back_to_server_superglobal(): void
    {
        $_SERVER[self::KEY] = 'from-server';

        $this->assertSame('from-server', Env::get(self::KEY));
    }

    #[RunInSeparateProcess]
    public function test_an_empty_process_value_does_not_hide_dotenv(): void
    {
        putenv(self::KEY.'=');
        $_ENV[self::KEY] = 'from-dotenv';

        $this->assertSame('from-dotenv', Env::get(self::KEY));
    }

    #[RunInSeparateProcess]
    public function test_unset_or_empty_is_null(): void
    {
        $_ENV[self::KEY] = '';

        $this->assertNull(Env::get(self::KEY));
        $this->assertNull(Env::get(self::KEY.'_MISSING'));
    }
}
