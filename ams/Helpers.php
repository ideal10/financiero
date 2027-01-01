<?php

use App\Http\AmsAnswer;

// AMS bridge helpers, built on the general ones in app/Helpers.php. The
// settings come from the process environment or `.env` like the DB_* ones;
// the legacy `zxy.inc.php`/`funcion_empalme()` fallback doesn't apply.

const AMS_API_PATH = '/office/api/financiero';

if (! function_exists('ams_env')) {
    /**
     * Reads a required AMS bridge config value. No defaults/fallbacks: every
     * one of these must be set explicitly in `.env` or the container
     * environment (see `.env.example`).
     */
    function ams_env(string $key): string
    {
        $value = env($key);
        if ($value === null || $value === '') {
            throw new \RuntimeException("Missing required AMS bridge config: {$key}. Set it in .env (see .env.example).");
        }

        return (string) $value;
    }
}

if (! function_exists('ams_tenant_host')) {
    /**
     * The tenant-qualified AMS host (e.g. "demo.localhost"), built by
     * prefixing AMS_HOST with the current tenant's subdomain, the request
     * host's first label (current_subdomain()) — a provisional resolution
     * mechanism until AMS/financiero have a real tenant-identification
     * scheme. AMS_HOST must
     * resolve to the AMS app under that subdomain from wherever this code
     * runs — in dev, the `laravel.test` sail service is reachable as
     * `{tenant}.localhost` via a docker-compose network alias.
     */
    function ams_tenant_host(): string
    {
        return current_subdomain() . '.' . ams_env('AMS_HOST');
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
     * Builds the browser-facing base URL for an embedded AMS page. AMS_PORT is
     * the port this server calls, which the browser may not reach, so it is
     * left out; AMS_EMBED_PORT (optional) names the browser's when it is not
     * the scheme's default.
     */
    function ams_embed_base_url(): string
    {
        $port = (string) env('AMS_EMBED_PORT', '');

        return ams_env('AMS_SCHEME') . '://' . ams_tenant_host() . ($port === '' ? '' : ':' . $port);
    }
}

if (! function_exists('ams_service_token')) {
    /**
     * The per-tenant bearer token financiero uses to authenticate against
     * AMS's `/office/api/financiero/*` surface: with TENANCY_ENABLED=true
     * the current tenant's `ams_token` (central `tenants` registry), else,
     * or while that column is empty, AMS_TOKEN.
     */
    function ams_service_token(): string
    {
        return \App\Tenancy::setting('ams_token') ?? ams_env('AMS_TOKEN');
    }
}

if (! function_exists('ams_inbound_token_refusal')) {
    /**
     * Shared bearer-token check for endpoints financiero exposes to AMS
     * (the `api/*.php` surface, through App\Http\AmsEndpoint). AMS presents
     * the current tenant's `ams_inbound_token` with TENANCY_ENABLED=true,
     * else, or while that column is empty, AMS_INBOUND_TOKEN: the counterpart
     * of ams_service_token() used in the other direction (financiero -> AMS).
     * The token a rotation replaced is still accepted while the tenant's
     * `ams_inbound_token_previous_until` is ahead (TenantAmsTokens::save()).
     * Null when the token is accepted, else the answer that refuses it.
     */
    function ams_inbound_token_refusal(): ?AmsAnswer
    {
        $provided = bearer_token();

        if ($provided === null) {
            return AmsAnswer::failure(AmsAnswer::TOKEN_MISSING);
        }

        try {
            $expected = \App\Tenancy::setting('ams_inbound_token') ?? ams_env('AMS_INBOUND_TOKEN');
        } catch (\RuntimeException) {
            return AmsAnswer::failure(AmsAnswer::TOKEN_INVALID, 'Financiero no tiene configurado el token de AMS.');
        }

        if (hash_equals($expected, $provided)) {
            return null;
        }

        $previous = \App\Tenancy::setting('ams_inbound_token_previous');
        $until = \App\Tenancy::setting('ams_inbound_token_previous_until');

        return $previous !== null && $until !== null && strtotime("{$until} UTC") > time() && hash_equals($previous, $provided)
            ? null
            : AmsAnswer::failure(AmsAnswer::TOKEN_INVALID);
    }
}

if (! function_exists('identity_client_refusal')) {
    /**
     * The check of the api/identity-*.php endpoints, instead of
     * ams_inbound_token_refusal(): AMS's sign-in presents the secret of this
     * entity's client (OidcClientConfig), as it registers entities that have no
     * tenant in AMS and so no bridge token. It works in both identity modes.
     * Null when the secret is accepted, else the answer that refuses it.
     */
    function identity_client_refusal(): ?AmsAnswer
    {
        $provided = bearer_token();

        if ($provided === null) {
            return AmsAnswer::failure(AmsAnswer::TOKEN_MISSING);
        }

        try {
            $secret = \App\Identity\Oidc\OidcClientConfig::fromEnv()->clientSecret;
        } catch (\RuntimeException $e) {
            error_log('[ams-bridge] '.$e->getMessage());

            return AmsAnswer::failure(AmsAnswer::TOKEN_INVALID, 'Financiero no tiene configurado el ingreso con IDEAL.10.');
        }

        return hash_equals($secret, $provided) ? null : AmsAnswer::failure(AmsAnswer::TOKEN_INVALID);
    }
}
