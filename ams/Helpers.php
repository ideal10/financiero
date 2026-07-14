<?php

// AMS bridge settings live in their own `.env` file — loaded here rather than
// folded into the legacy `zxy.inc.php`/`funcion_empalme()` DB-credentials
// mechanism, which is a separate, unrelated config path.
if (! function_exists('ams_load_env')) {
    function ams_load_env(): void
    {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $loaded = true;

        \Dotenv\Dotenv::create(__DIR__ . '/..', '.env')->safeLoad();
    }
}

ams_load_env();

const AMS_API_PATH = '/private/api/financiero';

if (! function_exists('ams_env')) {
    /**
     * Reads a required AMS bridge config value. No defaults/fallbacks: every
     * one of these must be set explicitly in `.env` (see `.env.example`).
     */
    function ams_env(string $key): string
    {
        $value = getenv($key);

        if ($value === false || $value === '') {
            throw new \RuntimeException("Missing required AMS bridge config: {$key}. Set it in .env (see .env.example).");
        }

        return $value;
    }
}

if (! function_exists('ams_api')) {
    /**
     * Builds the AMS API URL to connect to from AMS_SCHEME/AMS_HOST/AMS_PORT.
     */
    function ams_api(string $path): string
    {
        $scheme = ams_env('AMS_SCHEME');
        $host = ams_env('AMS_HOST');
        $port = ams_env('AMS_PORT');

        return "{$scheme}://{$host}:{$port}" . AMS_API_PATH . $path;
    }
}

if (! function_exists('ams_tenant_domain')) {
    /**
     * The domain AMS's tenancy middleware uses to resolve the tenant, sent
     * explicitly as the `Host` header — required because AMS_HOST is the
     * connection target (e.g. the `laravel.test` container), not necessarily
     * the tenant's own domain.
     */
    function ams_tenant_domain(): string
    {
        return ams_env('AMS_TENANT_DOMAIN');
    }
}

if (! function_exists('ams_service_token')) {
    /**
     * The per-tenant bearer token financiero uses to authenticate against
     * AMS's `/private/api/financiero/*` surface, configured via AMS_TOKEN.
     */
    function ams_service_token(): string
    {
        return ams_env('AMS_TOKEN');
    }
}
