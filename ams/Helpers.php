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

        if (method_exists(\Dotenv\Dotenv::class, 'createMutable')) {
            \Dotenv\Dotenv::createMutable(__DIR__ . '/..', '.env')->safeLoad();
        } else {
            \Dotenv\Dotenv::create(__DIR__ . '/..', '.env')->safeLoad();
        }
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
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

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

if (! function_exists('ams_require_inbound_token')) {
    /**
     * Shared bearer-token check for endpoints financiero exposes to AMS
     * (the `api/*.php` surface). AMS presents AMS_INBOUND_TOKEN, the
     * counterpart of ams_service_token() used in the other direction
     * (financiero -> AMS).
     */
    function ams_require_inbound_token(): void
    {
        // financiero runs on Apache+mod_php, which does not populate
        // $_SERVER['HTTP_AUTHORIZATION'] unless CGIPassAuth is on (see
        // .htaccess) — fall back to the header sources Apache/PHP expose
        // instead in case that's ever missing or overridden.
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? (function_exists('getallheaders') ? (getallheaders()['Authorization'] ?? '') : '')
            ?? '';

        if (strncmp($header, 'Bearer ', 7) !== 0) {
            http_response_code(401);
            echo json_encode(['error' => 'Missing bearer token']);
            exit;
        }

        $provided = substr($header, 7);

        try {
            $expected = ams_env('AMS_INBOUND_TOKEN');
        } catch (\RuntimeException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server misconfigured: AMS_INBOUND_TOKEN not set']);
            exit;
        }

        if (! hash_equals($expected, $provided)) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid token']);
            exit;
        }
    }
}
