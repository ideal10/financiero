<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Tenancy;
use Dotenv\Dotenv;
use Illuminate\Support\Env;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * `.env` is loaded into Illuminate's repository the way app/Helpers.php does
 * it on every request. Each case runs in its own process: they change the
 * process environment, the superglobals and the cached repository.
 */
final class EnvTest extends TestCase
{
    private const string KEY = 'FINANCIERO_ENV_TEST';

    #[RunInSeparateProcess]
    public function test_dotenv_is_read_when_the_variable_is_not_set(): void
    {
        self::loadDotenv(self::KEY.'=from-dotenv');

        $this->assertSame('from-dotenv', env(self::KEY));
    }

    #[RunInSeparateProcess]
    public function test_a_process_variable_seen_only_through_getenv_wins_over_dotenv(): void
    {
        // Apache+mod_php exposes the container environment only through getenv().
        putenv(self::KEY.'=from-process');

        self::loadDotenv(self::KEY.'=from-dotenv');

        $this->assertSame('from-process', env(self::KEY));
    }

    #[RunInSeparateProcess]
    public function test_a_server_variable_wins_over_dotenv(): void
    {
        // FrankenPHP copies the container environment into $_SERVER.
        $_SERVER[self::KEY] = 'from-server';

        self::loadDotenv(self::KEY.'=from-dotenv');

        $this->assertSame('from-server', env(self::KEY));
    }

    #[RunInSeparateProcess]
    public function test_tenancy_enabled_only_in_dotenv_turns_tenancy_on(): void
    {
        self::loadDotenv('TENANCY_ENABLED=true');

        $this->assertTrue(Tenancy::isEnabled());
    }

    #[RunInSeparateProcess]
    public function test_a_blank_value_is_an_empty_string_not_the_default(): void
    {
        self::loadDotenv(self::KEY.'=');

        $this->assertSame('', env(self::KEY, 'default'));
        $this->assertSame('default', env(self::KEY.'_MISSING', 'default'));
    }

    public function test_only_app_helpers_loads_dotenv_and_nothing_defines_env(): void
    {
        $root = dirname(__DIR__, 2);
        $offenders = [];
        foreach (['app', 'modules', 'ams', 'api'] as $folder) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$root}/{$folder}", \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                $relative = substr($file->getPathname(), strlen($root) + 1);
                $code = (string) file_get_contents($file->getPathname());
                if (preg_match('/function\s+env\s*\(|App\\\\Env\b/', $code) === 1) {
                    $offenders[] = $relative;
                }
                if ($relative !== 'app/Helpers.php' && preg_match('/Dotenv::create/', $code) === 1) {
                    $offenders[] = $relative;
                }
            }
        }

        $this->assertSame([], $offenders);
        $this->assertStringContainsString(
            'Dotenv::create(Env::getRepository(), dirname(__DIR__))->safeLoad();',
            (string) file_get_contents("{$root}/app/Helpers.php"),
        );
    }

    private static function loadDotenv(string $contents): void
    {
        $directory = sys_get_temp_dir().'/env-test-'.bin2hex(random_bytes(4));
        mkdir($directory);
        file_put_contents("{$directory}/.env", $contents."\n");

        Dotenv::create(Env::getRepository(), $directory)->safeLoad();

        unlink("{$directory}/.env");
        rmdir($directory);
    }
}
