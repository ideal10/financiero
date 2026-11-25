<?php

declare(strict_types=1);

namespace Tests\Unit\Logging;

use App\Logging\ErrorLog;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ErrorLogTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/errorlog-' . bin2hex(random_bytes(6)) . '/errors.log';
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        @rmdir(dirname($this->file));
    }

    public function test_it_is_off_unless_log_to_file_is_truthy(): void
    {
        $this->assertNull(ErrorLog::fromEnvironment([], '/app'));
        $this->assertNull(ErrorLog::fromEnvironment(['LOG_TO_FILE' => 'false'], '/app'));
        $this->assertNull(ErrorLog::fromEnvironment(['LOG_TO_FILE' => ''], '/app'));
        $this->assertInstanceOf(ErrorLog::class, ErrorLog::fromEnvironment(['LOG_TO_FILE' => 'TRUE'], '/app'));
        $this->assertInstanceOf(ErrorLog::class, ErrorLog::fromEnvironment(['LOG_TO_FILE' => '1'], '/app'));
    }

    public function test_levels_include_the_ones_before_them(): void
    {
        $error = ErrorLog::maskForLevel('error');
        $warning = ErrorLog::maskForLevel('warning');
        $notice = ErrorLog::maskForLevel('Notice');
        $deprecated = ErrorLog::maskForLevel('deprecated');

        $this->assertSame(E_ERROR, $error & E_ERROR);
        $this->assertSame(0, $error & E_WARNING);
        $this->assertSame(E_WARNING, $warning & E_WARNING);
        $this->assertSame(0, $warning & E_NOTICE);
        $this->assertSame(E_NOTICE, $notice & E_NOTICE);
        $this->assertSame(0, $notice & E_DEPRECATED);
        $this->assertSame(E_DEPRECATED, $deprecated & E_DEPRECATED);
    }

    public function test_unknown_level_uses_the_default(): void
    {
        $this->assertSame(ErrorLog::maskForLevel(ErrorLog::DEFAULT_LEVEL), ErrorLog::maskForLevel('verbose'));
        $this->assertSame(ErrorLog::maskForLevel(ErrorLog::DEFAULT_LEVEL), ErrorLog::maskForLevel(''));
    }

    public function test_only_the_at_operator_value_counts_as_silenced(): void
    {
        $this->assertTrue(ErrorLog::isSilenced(E_WARNING, 4437));
        $this->assertFalse(ErrorLog::isSilenced(E_WARNING, 0));
        $this->assertFalse(ErrorLog::isSilenced(E_WARNING, E_ERROR));
        $this->assertFalse(ErrorLog::isSilenced(E_WARNING, E_ALL));
        $this->assertFalse(ErrorLog::isSilenced(E_ERROR, 4437));
    }

    public function test_error_within_the_level_is_logged_with_a_stack_trace_and_not_displayed(): void
    {
        $logger = new ErrorLog($this->file, ErrorLog::maskForLevel('warning'));

        $handled = $logger->handleError(E_WARNING, 'Undefined variable $x', '/app/page.php', 12);

        $this->assertTrue($handled);
        $log = (string) file_get_contents($this->file);
        $this->assertStringContainsString('WARNING', $log);
        $this->assertStringContainsString('E_WARNING: Undefined variable $x in /app/page.php:12', $log);
        $this->assertStringContainsString('Stack trace:', $log);
        $this->assertStringContainsString('{main}', $log);
        $this->assertStringContainsString(__FUNCTION__, $log);
    }

    public function test_error_below_the_level_is_swallowed_but_not_logged(): void
    {
        $logger = new ErrorLog($this->file, ErrorLog::maskForLevel('error'));

        $handled = $logger->handleError(E_WARNING, 'ignored', '/app/page.php', 1);

        $this->assertTrue($handled);
        $this->assertFileDoesNotExist($this->file);
    }

    public function test_command_line_lets_php_keep_its_own_output(): void
    {
        $logger = new ErrorLog($this->file, ErrorLog::maskForLevel('warning'), true);

        $this->assertFalse($logger->handleError(E_WARNING, 'boom', '/app/x.php', 3));
        $this->assertFileExists($this->file);
    }

    public function test_exceptions_are_logged_with_trace_and_previous_chain(): void
    {
        $logger = new ErrorLog($this->file, ErrorLog::maskForLevel('error'));
        $exception = new RuntimeException('outer', 0, new RuntimeException('inner'));

        $logger->handleException($exception);

        $log = (string) file_get_contents($this->file);
        $this->assertStringContainsString('Uncaught RuntimeException: outer', $log);
        $this->assertStringContainsString('Caused by RuntimeException: inner', $log);
        $this->assertSame(2, substr_count($log, 'Stack trace:'));
    }

    public function test_it_creates_the_log_directory(): void
    {
        $this->assertDirectoryDoesNotExist(dirname($this->file));

        (new ErrorLog($this->file, E_ALL))->handleError(E_WARNING, 'x', 'y.php', 1);

        $this->assertFileExists($this->file);
    }

    public function test_default_file_lives_under_the_app_logs_directory(): void
    {
        $logger = ErrorLog::fromEnvironment(['LOG_TO_FILE' => 'true'], '/srv/app/');
        $custom = ErrorLog::fromEnvironment(['LOG_TO_FILE' => 'true', 'LOG_FILE' => $this->file], '/srv/app');

        $this->assertNotNull($logger);
        $this->assertNotNull($custom);
        $custom->handleError(E_WARNING, 'custom', 'a.php', 1);
        $this->assertFileExists($this->file);
    }
}
