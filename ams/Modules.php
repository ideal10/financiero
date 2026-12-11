<?php

declare(strict_types=1);

namespace AMS;

/**
 * The AMS (Office) modules financiero hosts as one page each, at
 * `/ams-{module}/<sub-path>`, where the sub-path mirrors the AMS URL
 * (`/ams-treasury/properties/12` is AMS `/office/treasury/properties/12`).
 *
 * A new AMS module is integrated by adding it here, creating its
 * `ams-{module}.php` root page, rewriting `/ams-{module}/…` to it in
 * `docker/Caddyfile` and `.htaccess`, and adding its menu link. Never one
 * `Embed::create()` page per AMS route.
 */
final class Modules
{
    /**
     * @var array<string, array{code: string, title: string, landing: string}>
     *      `code`: financiero module whose sidebar the page shows;
     *      `landing`: AMS path under the module opened when no sub-path is given.
     */
    private const MODULES = [
        'treasury' => ['code' => 'teso', 'title' => ':: IDEAL 10 - Tesorería', 'landing' => 'property_tax'],
        'administration' => ['code' => 'admin', 'title' => ':: IDEAL 10 - Administración', 'landing' => ''],
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::MODULES);
    }

    /**
     * @return array{code: string, title: string, landing: string}|null
     */
    public static function find(string $key): ?array
    {
        return self::MODULES[$key] ?? null;
    }

    /**
     * The AMS path (without the leading slash or the query) a host sub-path
     * stands for, or null when the sub-path is not a plain AMS path.
     *
     * @param  string  $subPath  What follows `/ams-{module}` in the URL, percent-encoded as received.
     */
    public static function amsPath(string $key, string $subPath): ?string
    {
        $module = self::find($key);

        if ($module === null) {
            return null;
        }

        $subPath = trim($subPath, '/');

        if ($subPath === '') {
            $subPath = $module['landing'];
        }

        if ($subPath !== '' && ! self::isPlainPath($subPath)) {
            return null;
        }

        return 'office/' . $key . ($subPath === '' ? '' : '/' . $subPath);
    }

    /**
     * The sub-path of a request URI under `/ams-{module}`, relative to the app
     * root (`$appPath` is the folder the app is served from, `''` at the root).
     */
    public static function subPath(string $key, string $requestUri, string $appPath = ''): string
    {
        $path = (string) parse_url($requestUri, PHP_URL_PATH);
        $prefix = rtrim($appPath, '/') . '/ams-' . $key;

        return str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : '';
    }

    private static function isPlainPath(string $path): bool
    {
        if (preg_match('#^[A-Za-z0-9_\-.~%/]+$#', $path) !== 1) {
            return false;
        }

        // Encoded dots and slashes would turn into traversal once decoded.
        foreach (explode('/', rawurldecode($path)) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_contains($segment, '\\')) {
                return false;
            }
        }

        return true;
    }
}
