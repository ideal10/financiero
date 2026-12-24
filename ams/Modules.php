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
     * @var array<string, array{code: string, title: string, landing: string, codes?: array<string, string>, opensCover?: bool}>
     *      `code`: financiero module whose sidebar the page shows;
     *      `codes`: the same for the screens (start of the sub-path) whose
     *      menu option is in another module;
     *      `opensCover`: "Nueva ventana" opens the cover of that financiero
     *      module, as its own screens do, instead of the landing page: for a
     *      module whose screens are separate menu options;
     *      `landing`: AMS path under the module opened when no sub-path is given.
     */
    private const MODULES = [
        'treasury' => ['code' => 'teso', 'title' => ':: IDEAL 10 - Tesorería', 'landing' => 'property_tax'],
        'administration' => ['code' => 'admin', 'title' => ':: IDEAL 10 - Administración', 'landing' => ''],
        'mipg' => ['code' => 'meci', 'title' => ':: IDEAL 10 - Herramientas MIPG', 'landing' => 'document_management/archive_files',
            'codes' => ['processes' => 'para', 'quality_document_types' => 'para', 'document_management/retention_schedules' => 'para', 'document_management/locations' => 'para'], 'opensCover' => true],
    ];

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::MODULES);
    }

    /**
     * @return array{code: string, title: string, landing: string, codes?: array<string, string>, opensCover?: bool}|null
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
     * The financiero module whose sidebar the page of an AMS path shows.
     *
     * @param  string  $amsPath  As `amsPath()` returns it.
     */
    public static function sidebarCode(string $key, string $amsPath): string
    {
        $module = self::find($key);

        foreach ($module['codes'] ?? [] as $screen => $code) {
            if (str_starts_with($amsPath . '/', "office/{$key}/{$screen}/")) {
                return $code;
            }
        }

        return $module['code'] ?? '';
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
