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

    public static function requestUri(): string
    {
        return $_SERVER['REQUEST_URI'] ?? '';
    }
}
