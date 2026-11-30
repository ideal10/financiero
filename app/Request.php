<?php

namespace App;

class Request
{
    public static function isSecure(): bool
    {
        return self::scheme() === 'https';
    }

    public static function scheme(): string
    {
        return request_scheme();
    }

    public static function host(): string
    {
        return $_SERVER['HTTP_HOST'] ?? '';
    }

    /**
     * The current tenant's subdomain label (e.g. "demo" from "demo.example.com").
     */
    public static function tenantSubdomain(): string
    {
        return current_subdomain();
    }

    public static function baseUrl(): string
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

        return rtrim(self::scheme().'://'.self::host().$scriptDir, '/');
    }

    /**
     * The URL of the application root, whatever folder the running script is
     * in. baseUrl() is the running script's folder, so a controller under
     * presupuesto_ccpet/registroContrato/controllers/ gets that folder; URLs
     * kept in the session (the module and option links) need the root.
     *
     * The root's path is SCRIPT_NAME without the script's path inside
     * $appRoot. When the script is not inside $appRoot, baseUrl() is used.
     */
    public static function appBaseUrl(string $appRoot): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $scriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
        $root = realpath($appRoot);

        if ($scriptFile === false || $root === false || ! str_starts_with($scriptFile, $root.DIRECTORY_SEPARATOR)) {
            return self::baseUrl();
        }

        $scriptInsideRoot = str_replace('\\', '/', substr($scriptFile, strlen($root)));
        if (! str_ends_with($scriptName, $scriptInsideRoot)) {
            return self::baseUrl();
        }

        return rtrim(self::scheme().'://'.self::host().substr($scriptName, 0, -strlen($scriptInsideRoot)), '/');
    }

    public static function requestUri(): string
    {
        return $_SERVER['REQUEST_URI'] ?? '';
    }
}
