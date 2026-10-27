#!/bin/sh
set -e

# PHP reads the DB_* variables straight from the environment (App\Database
# in app/Database.php); zxy.inc.php is only the fallback for legacy servers
# that don't set them, so the image stays tenant-agnostic (no credentials
# baked in) without generating one.
#
# Fail loudly at boot if required DB env vars are missing/empty, rather than
# letting the container come up "healthy" while every DB-backed page fails
# later (or silently falls back to a stray zxy.inc.php). DB_PORT is
# intentionally excluded: it's legitimately optional (defaults to 3306).
for var in DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD; do
    eval "value=\${$var:-}"
    if [ -z "$value" ]; then
        echo "app.sh: required env var $var is unset or empty; refusing to boot" >&2
        exit 1
    fi
done

# NOTE: inbound requests from AMS (api/*.php, guarded by
# ams_require_inbound_token() in ams/Helpers.php) are authenticated via
# AMS_INBOUND_TOKEN in financiero's own .env — a distinct credential from
# AMS_TOKEN (ams_service_token(), which instead authenticates *outbound*
# requests from financiero to AMS). See `ams-configure`, which generates and
# persists AMS_INBOUND_TOKEN into .env.

exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
