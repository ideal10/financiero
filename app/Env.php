<?php

declare(strict_types=1);

namespace App;

use Dotenv\Dotenv;

/**
 * Reads configuration from the process environment, falling back to `.env`.
 *
 * The web servers expose the process (container) environment differently:
 * FrankenPHP copies it into $_SERVER, Apache+mod_php only through getenv().
 * Dotenv's immutable loader skips keys already in $_SERVER, so without a fixed
 * order the container value would win under FrankenPHP and `.env` under
 * Apache. Reading getenv() first makes the process environment win on both.
 */
final class Env
{
    private static bool $loaded = false;

    /**
     * The non-empty value of $key, or null when it is unset or empty.
     */
    public static function get(string $key): ?string
    {
        self::load();

        foreach ([getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null] as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * The value of $key, empty string included, or null when it is unset.
     * For settings that may legitimately be blank, such as a local DB password.
     */
    public static function getAllowingEmpty(string $key): ?string
    {
        self::load();

        foreach ([getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null] as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        foreach ([getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null] as $value) {
            if (is_string($value)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * Loads `.env` into $_ENV/$_SERVER once per request. putenv() stays
     * untouched: it is not thread-safe under FrankenPHP's ZTS build.
     */
    private static function load(): void
    {
        if (! self::$loaded) {
            self::$loaded = true;
            Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
        }
    }
}
