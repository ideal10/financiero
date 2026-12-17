<?php

use App\Tenancy;
use Dotenv\Dotenv;
use Illuminate\Support\Env;

/**
 * General helpers, loaded on every request through composer's autoload
 * `files` (legacy pages, the MVC core and api/*.php alike). They must work
 * under both FrankenPHP and Apache+mod_php. Integration-specific helpers
 * build on these in their own files (e.g. ams/Helpers.php).
 *
 * Settings are read with Illuminate's env(). This file loads `.env` into
 * Illuminate's repository once per request, as Laravel's
 * LoadEnvironmentVariables does. The load is immutable: a variable the
 * container or the web server already set wins over the file, whether it
 * arrives in $_SERVER (FrankenPHP) or only through getenv() (Apache+mod_php).
 * env() casts "true", "false", "null" and "empty" and returns "" for a blank
 * value instead of the default; callers that treat blank as unset say so.
 */
Dotenv::create(Env::getRepository(), dirname(__DIR__))->safeLoad();

if (! function_exists('app')) {
    /**
     * The service container (App\Foundation\Application), or $abstract
     * resolved from it, as Laravel's app() helper.
     *
     * @param  array<string, mixed>  $parameters
     */
    function app(?string $abstract = null, array $parameters = []): mixed
    {
        $container = Illuminate\Container\Container::getInstance();

        return $abstract === null ? $container : $container->make($abstract, $parameters);
    }
}

if (! function_exists('base_path')) {
    /**
     * The project root, or $path under it, as Laravel's base_path().
     */
    function base_path(string $path = ''): string
    {
        $base = rtrim((string) app('path.base'), '/');

        return $path === '' ? $base : $base.'/'.ltrim($path, '/');
    }
}

if (! function_exists('route')) {
    /**
     * The URL of a named route, as Laravel's route() helper.
     *
     * @param  array<array-key, mixed>|string|int  $parameters
     */
    function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return app('url')->route($name, $parameters, $absolute);
    }
}

if (! function_exists('url')) {
    /**
     * An absolute URL of the application for $path, as Laravel's url() helper.
     *
     * @param  array<array-key, mixed>  $parameters
     */
    function url(string $path = '', array $parameters = []): string
    {
        return app('url')->to($path, $parameters);
    }
}

if (! function_exists('abort')) {
    /**
     * Stops the request with an HTTP error, as Laravel's abort(): the kernel
     * answers it (a 404 redirects to the home page).
     *
     * @param  array<string, string>  $headers
     */
    function abort(int $code, string $message = '', array $headers = []): never
    {
        if ($code === 404) {
            throw new Symfony\Component\HttpKernel\Exception\NotFoundHttpException($message, null, 0, $headers);
        }

        throw new Symfony\Component\HttpKernel\Exception\HttpException($code, $message, null, $headers);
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
