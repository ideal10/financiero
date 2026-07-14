<?php

// AMS bridge settings (scheme/host/tenant overrides, service token) live in
// their own `.env.ams` file — loaded here rather than folded into the legacy
// `zxy.inc.php`/`funcion_empalme()` DB-credentials mechanism, which is a
// separate, unrelated config path.
if (! function_exists('ams_load_env')) {
    function ams_load_env(): void
    {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $loaded = true;

        \Dotenv\Dotenv::create(__DIR__ . '/..', '.env.ams')->safeLoad();
    }
}

ams_load_env();

const AMS_API_SCHEME_DEFAULT = 'https';
const AMS_API_HOST_DEFAULT = 'ams.ideal-10.com';
const AMS_API_URL = '/private/api/financiero';

if (! function_exists('ams_current_subdomain')) {
    /**
     * Identifies which AMS tenant to call. Normally derived from financiero's
     * own incoming Host header (financiero is itself served per-tenant on a
     * subdomain matching AMS's); `AMS_API_TENANT` overrides this for local
     * dev, where financiero is reached directly (e.g. `localhost:8000`, no
     * tenant subdomain in the Host header at all).
     */
    function ams_current_subdomain(): string
    {
        return getenv('AMS_API_TENANT') ?: explode('.', $_SERVER['HTTP_HOST'])[0];
    }
}

if (! function_exists('ams_api')) {
    /**
     * Builds the AMS API URL to connect to. `AMS_API_SCHEME`/`AMS_API_HOST`
     * override production defaults for local dev, where the connection target
     * (e.g. the `laravel.test` sail service) can't be reached via a per-tenant
     * subdomain the way production's `{tenant}.ams.ideal-10.com` can — see
     * `ams_tenancy_host()` for how the tenant is still identified in that case.
     */
    function ams_api(string $path): string
    {
        $scheme = getenv('AMS_API_SCHEME') ?: AMS_API_SCHEME_DEFAULT;
        $host = getenv('AMS_API_HOST') ?: (ams_current_subdomain() . '.' . AMS_API_HOST_DEFAULT);

        return $scheme . '://' . $host . AMS_API_URL . $path;
    }
}

if (! function_exists('ams_tenancy_host')) {
    /**
     * In production the connection host (`ams_api()`) already carries the
     * tenant subdomain, so AMS's domain-based tenancy middleware resolves the
     * right tenant from the Host header automatically. In dev, `AMS_API_HOST`
     * points straight at the `laravel.test` container (no subdomain DNS
     * inside the docker network), so the tenant-identifying Host AMS needs to
     * see must be sent explicitly instead — `AMS_TENANCY_HOST` (e.g.
     * `dorado.localhost`) carries that. Returns null in production (no
     * override needed).
     */
    function ams_tenancy_host(): ?string
    {
        return getenv('AMS_TENANCY_HOST') ?: null;
    }
}

if (! function_exists('ams_service_token')) {
    /**
     * The per-tenant bearer token financiero uses to authenticate against
     * AMS's `/private/api/financiero/*` surface, configured via `AMS_SERVICE_TOKEN`
     * in `.env.ams`.
     */
    function ams_service_token(): string
    {
        $token = getenv('AMS_SERVICE_TOKEN');

        if (! $token) {
            throw new \RuntimeException('No AMS service token configured. Set AMS_SERVICE_TOKEN in .env.ams.');
        }

        return $token;
    }
}
