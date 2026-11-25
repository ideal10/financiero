<?php

declare(strict_types=1);

namespace App\Logging;

use Throwable;

/**
 * Writes PHP errors, uncaught exceptions and fatals, with stack traces, to a
 * log file instead of showing them in the HTTP response.
 *
 * It is opt-in (LOG_TO_FILE) and is installed for every page by the
 * auto_prepend_file in the Docker images' php.ini (docker/prepend.php), so no
 * legacy page needs to change. The legacy pages call error_reporting() and
 * ini_set('display_errors', ...) on their own; that does not matter here, the
 * handlers decide from LOG_LEVEL and never let PHP print the error.
 *
 * Settings, read from the process environment:
 * - LOG_TO_FILE: true/1/yes/on turns it on; anything else leaves PHP alone;
 * - LOG_LEVEL: error, warning (default), notice or deprecated; each level
 *   includes the ones before it. Uncaught exceptions and fatals are always
 *   logged;
 * - LOG_FILE: where to append; defaults to logs/errors.log under the app
 *   root, which the web server never serves.
 */
final class ErrorLog
{
    public const string DEFAULT_LEVEL = 'warning';

    private const int ERROR_MASK = E_ERROR | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR | E_PARSE;

    private const int WARNING_MASK = self::ERROR_MASK | E_WARNING | E_CORE_WARNING | E_COMPILE_WARNING | E_USER_WARNING;

    private const int NOTICE_MASK = self::WARNING_MASK | E_NOTICE | E_USER_NOTICE;

    private const int DEPRECATED_MASK = self::NOTICE_MASK | E_DEPRECATED | E_USER_DEPRECATED;

    /** What error_reporting() becomes inside a handler for an expression prefixed with @ (PHP 8). */
    private const int SILENCED_REPORTING = 4437;

    private bool $writing = false;

    private bool $exceptionLogged = false;

    public function __construct(
        private readonly string $file,
        private readonly int $mask,
        private readonly bool $cli = false,
    ) {
    }

    /**
     * Builds the logger from environment variables, or null when file logging
     * is not turned on.
     *
     * @param array<string, mixed> $env
     */
    public static function fromEnvironment(array $env, string $appRoot, bool $cli = false): ?self
    {
        if (!self::isTruthy($env['LOG_TO_FILE'] ?? null)) {
            return null;
        }

        $file = $env['LOG_FILE'] ?? '';
        if (!is_string($file) || $file === '') {
            $file = rtrim($appRoot, '/\\') . '/logs/errors.log';
        }

        $level = $env['LOG_LEVEL'] ?? '';

        return new self($file, self::maskForLevel(is_string($level) ? $level : ''), $cli);
    }

    /**
     * The E_* bitmask a level name logs; unknown or empty names use the default level.
     */
    public static function maskForLevel(string $level): int
    {
        return match (strtolower(trim($level))) {
            'error' => self::ERROR_MASK,
            'notice' => self::NOTICE_MASK,
            'deprecated' => self::DEPRECATED_MASK,
            default => self::WARNING_MASK,
        };
    }

    /**
     * Whether error_reporting() says the error was silenced with the @
     * operator. Only that exact value is treated as such, so a page that
     * called error_reporting(0) or E_ERROR to hide its errors still gets them
     * logged.
     */
    public static function isSilenced(int $errno, int $reporting): bool
    {
        return $reporting === self::SILENCED_REPORTING && ($errno & $reporting) === 0;
    }

    /**
     * Installs the handlers and stops PHP from displaying errors.
     */
    public function register(): void
    {
        ini_set('display_errors', '0');
        ini_set('display_startup_errors', '0');
        // Traces would otherwise carry every argument, such as DB credentials.
        ini_set('zend.exception_ignore_args', '1');

        set_error_handler($this->handleError(...));
        register_shutdown_function($this->handleShutdown(...));

        // On the command line an uncaught exception must still reach the terminal.
        if (!$this->cli) {
            set_exception_handler($this->handleException(...));
        }
    }

    /**
     * Error handler: logs the error when its level is wanted and not silenced.
     * Returns true to keep PHP from printing it, except on the command line.
     */
    public function handleError(int $errno, string $message, string $file = '', int $line = 0): bool
    {
        if (($errno & $this->mask) !== 0 && !self::isSilenced($errno, error_reporting())) {
            $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
            array_shift($trace);
            $this->write(self::formatError($errno, $message, $file, $line, $trace));
        }

        return !$this->cli;
    }

    /**
     * Exception handler: logs what nothing caught and answers with a bare 500.
     */
    public function handleException(Throwable $exception): void
    {
        $this->exceptionLogged = true;
        $this->write(self::formatException($exception));

        if (!headers_sent()) {
            http_response_code(500);
        }
    }

    /**
     * Shutdown handler: logs fatals that never reach an error handler
     * (out of memory, execution time limit, parse errors). They carry no
     * stack trace: PHP no longer has one by then.
     */
    public function handleShutdown(): void
    {
        $error = error_get_last();
        $fatal = E_ERROR | E_CORE_ERROR | E_COMPILE_ERROR | E_PARSE;

        if ($error === null || ($error['type'] & $fatal) === 0 || $this->exceptionLogged) {
            return;
        }

        $this->write(self::formatError($error['type'], $error['message'], $error['file'], $error['line'], []));
    }

    /**
     * @param list<array<string, mixed>> $trace
     */
    public static function formatError(int $errno, string $message, string $file, int $line, array $trace): string
    {
        $name = self::errorName($errno);

        return self::header(strtoupper(self::severity($errno)))
            . sprintf('%s: %s in %s:%d', $name, $message, $file, $line)
            . "\n" . self::formatTrace($trace);
    }

    public static function formatException(Throwable $exception): string
    {
        $out = self::header('CRITICAL');
        $prefix = 'Uncaught ';

        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            $out .= sprintf(
                "%s%s: %s in %s:%d\n%s",
                $prefix,
                $current::class,
                $current->getMessage(),
                $current->getFile(),
                $current->getLine(),
                self::formatTrace($current->getTrace()),
            );
            $prefix = 'Caused by ';
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>> $trace
     */
    public static function formatTrace(array $trace): string
    {
        $out = "Stack trace:\n";

        foreach ($trace as $index => $frame) {
            $function = ($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? '');
            $where = isset($frame['file']) ? sprintf('%s(%d)', $frame['file'], $frame['line'] ?? 0) : '[internal function]';
            $out .= sprintf("#%d %s: %s()\n", $index, $where, $function);
        }

        return $out . sprintf("#%d {main}\n", count($trace));
    }

    private static function header(string $severity): string
    {
        $request = PHP_SAPI === 'cli'
            ? 'cli'
            : trim(($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: ''));

        return sprintf("[%s] %s [%s] ", date('c'), $severity, $request);
    }

    private static function severity(int $errno): string
    {
        return match (true) {
            ($errno & self::ERROR_MASK) !== 0 => 'error',
            ($errno & self::WARNING_MASK) !== 0 => 'warning',
            ($errno & (E_NOTICE | E_USER_NOTICE)) !== 0 => 'notice',
            default => 'deprecated',
        };
    }

    private static function errorName(int $errno): string
    {
        return match ($errno) {
            E_ERROR => 'E_ERROR',
            E_WARNING => 'E_WARNING',
            E_PARSE => 'E_PARSE',
            E_NOTICE => 'E_NOTICE',
            E_CORE_ERROR => 'E_CORE_ERROR',
            E_CORE_WARNING => 'E_CORE_WARNING',
            E_COMPILE_ERROR => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING => 'E_COMPILE_WARNING',
            E_USER_ERROR => 'E_USER_ERROR',
            E_USER_WARNING => 'E_USER_WARNING',
            E_USER_NOTICE => 'E_USER_NOTICE',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED => 'E_DEPRECATED',
            E_USER_DEPRECATED => 'E_USER_DEPRECATED',
            default => 'E_' . $errno,
        };
    }

    private static function isTruthy(mixed $value): bool
    {
        return is_string($value) && in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Appends the entry to the log file; when that is impossible falls back
     * to PHP's own error_log destination (stderr, so `docker logs` has it).
     */
    private function write(string $entry): void
    {
        if ($this->writing) {
            return;
        }

        $this->writing = true;

        try {
            $directory = dirname($this->file);
            if (!is_dir($directory)) {
                @mkdir($directory, 0755, true);
            }

            if (@file_put_contents($this->file, $entry, FILE_APPEND | LOCK_EX) === false) {
                error_log(rtrim($entry));
            }
        } finally {
            $this->writing = false;
        }
    }
}
