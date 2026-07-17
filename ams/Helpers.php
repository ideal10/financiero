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

if (! function_exists('ams_current_tenant_subdomain')) {
    /**
     * The current tenant's subdomain label (e.g. "demo"). Derived from the
     * incoming request's Host header — a provisional resolution mechanism
     * until AMS/financiero have a real tenant-identification scheme.
     */
    function ams_current_tenant_subdomain(): string
    {
        return explode('.', $_SERVER['HTTP_HOST'])[0];
    }
}

if (! function_exists('ams_tenant_host')) {
    /**
     * The tenant-qualified AMS host (e.g. "demo.localhost"), built by
     * prefixing AMS_HOST with the current tenant's subdomain. AMS_HOST must
     * resolve to the AMS app under that subdomain from wherever this code
     * runs — in dev, the `laravel.test` sail service is reachable as
     * `{tenant}.localhost` via a docker-compose network alias.
     */
    function ams_tenant_host(): string
    {
        return ams_current_tenant_subdomain() . '.' . ams_env('AMS_HOST');
    }
}

if (! function_exists('ams_api')) {
    /**
     * Builds the AMS API URL to connect to from AMS_SCHEME/ams_tenant_host()/AMS_PORT.
     */
    function ams_api(string $path): string
    {
        $scheme = ams_env('AMS_SCHEME');
        $port = ams_env('AMS_PORT');

        return "{$scheme}://" . ams_tenant_host() . ":{$port}" . AMS_API_PATH . $path;
    }
}

if (! function_exists('ams_embed_base_url')) {
    /**
     * Builds the browser-facing base URL for an embedded AMS page.
     */
    function ams_embed_base_url(): string
    {
        return ams_env('AMS_SCHEME') . '://' . ams_tenant_host();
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
