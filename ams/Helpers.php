<?php

/* Use on local development.

const AMS_API_SCHEME = 'http';
const AMS_API_HOST = 'localhost';
const AMS_API_URL = '/api';
*/

const AMS_API_SCHEME = 'https';
const AMS_API_HOST = 'ams.ideal-10.com';
const AMS_API_URL = '/private/api';

if (! function_exists('ams_current_subdomain')) {
    function ams_current_subdomain(): string
    {
        return explode('.', $_SERVER['HTTP_HOST'])[0];
    }
}

if (! function_exists('ams_api')) {
    function ams_api(string $path): string
    {
        return AMS_API_SCHEME . '://' . ams_current_subdomain() . '.' . AMS_API_HOST . AMS_API_URL . $path;
    }
}

if (! function_exists('ams_service_token')) {
    /**
     * The per-tenant bearer token financiero uses to authenticate against
     * AMS's `/private/api/financiero/*` surface, provisioned alongside the
     * tenant's other legacy credentials (`funcion_empalme()`'s 5th element).
     */
    function ams_service_token(): string
    {
        if (! function_exists('funcion_empalme')) {
            throw new \RuntimeException('funcion_empalme() is not loaded; require comun.inc before using the AMS client.');
        }

        $token = funcion_empalme()[4] ?? null;

        if (! $token) {
            throw new \RuntimeException('No AMS service token configured for this tenant. Add it as the 5th element returned by funcion_empalme().');
        }

        return $token;
    }
}
