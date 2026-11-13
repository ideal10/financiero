<?php

use App\Env;
use App\Tenancy;

/**
 * General helpers, loaded on every request through composer's autoload
 * `files` (legacy pages, the MVC core and api/*.php alike). They must work
 * under both FrankenPHP and Apache+mod_php. Integration-specific helpers
 * build on these in their own files (e.g. ams/Helpers.php).
 */
if (! function_exists('env')) {
    /**
     * The value of $key from the process environment, else `.env` (see
     * App\Env), or $default when it is unset or empty. Values are not cast:
     * "true" stays a string.
     */
    function env(string $key, ?string $default = null): ?string
    {
        return Env::get($key) ?? $default;
    }
}

if (! function_exists('current_subdomain')) {
    /**
     * The first label of the request's host, without the port: "demo" for
     * "demo.example.com:8085", "localhost" for "localhost:8085", and "" when
     * there is no request host (CLI).
     */
    function current_subdomain(): string
    {
        $host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');

        return explode('.', $host)[0];
    }
}

if (! function_exists('request_scheme')) {
    /**
     * "https" when the request reached PHP over TLS or through a proxy that
     * terminated it (X-Forwarded-Proto), else "http". FrankenPHP sets HTTPS
     * to "" on plain HTTP and Apache leaves it unset; IIS sets "off".
     */
    function request_scheme(): string
    {
        $https = $_SERVER['HTTPS'] ?? '';
        $isTls = $https !== '' && strtolower($https) !== 'off';

        return $isTls || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
    }
}

if (! function_exists('bearer_token')) {
    /**
     * The token of an `Authorization: Bearer <token>` request header, or null.
     *
     * FrankenPHP always sets HTTP_AUTHORIZATION; Apache+mod_php only does with
     * CGIPassAuth on (see .htaccess), so the header sources Apache exposes
     * otherwise are tried too.
     */
    function bearer_token(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? (function_exists('getallheaders') ? (getallheaders()['Authorization'] ?? '') : '');

        return str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;
    }
}

if (! function_exists('is_static_asset_path')) {
    /**
     * Whether a request path points at a static file (image, stylesheet,
     * script, font, media or document) rather than at a page.
     *
     * The front controller only sees such paths when the file is missing;
     * they must not be redirected to `principal/inicio`, whose controller
     * clears the session's current module and empties the menu of every page
     * open in the user's other requests.
     */
    function is_static_asset_path(string $path): bool
    {
        $extension = strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));

        return in_array($extension, [
            'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'bmp', 'avif',
            'css', 'js', 'mjs', 'map', 'json',
            'woff', 'woff2', 'ttf', 'otf', 'eot',
            'mp3', 'mp4', 'webm', 'wav', 'ogg',
            'pdf', 'txt', 'xml', 'csv', 'xls', 'xlsx', 'doc', 'docx', 'zip',
        ], true);
    }
}

/*
 * Pages that start their session before loading the autoloader get it bound
 * to their tenant here; the rest are bound right after their session_start()
 * in comun.inc and Librerias/core/Helpers.php.
 */
Tenancy::guardSession();
