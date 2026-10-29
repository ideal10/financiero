#!/bin/sh
set -e

# PHP reads the DB credentials straight from the environment (App\Database
# in app/Database.php), so the image stays tenant-agnostic (no credentials
# baked in). TENANCY_ENABLED (App\Tenancy::isEnabled()) picks what they are:
#
# - off (unset/false): the DB_* variables are the one tenant database.
#   zxy.inc.php is only the fallback for legacy servers that don't set them;
# - on (true): DB_* are the central `tenants` registry, and each request's
#   tenant DB comes from it.
#
# Fail loudly at boot if a variable is missing/empty or TENANCY_ENABLED is
# not a boolean, rather than letting the container come up "healthy" while
# every DB-backed page fails later (or silently falls back to a stray
# zxy.inc.php). DB_PORT is intentionally excluded: it's legitimately
# optional (defaults to 3306).
case "$(printf '%s' "${TENANCY_ENABLED:-}" | tr '[:upper:]' '[:lower:]')" in
    ''|true|false|1|0|yes|no|on|off) ;;
    *)
        echo "app.sh: TENANCY_ENABLED must be true or false, got: $TENANCY_ENABLED; refusing to boot" >&2
        exit 1
        ;;
esac

for var in DB_HOST DB_DATABASE DB_USERNAME; do
    eval "value=\${$var:-}"
    if [ -z "$value" ]; then
        echo "app.sh: required env var $var is unset or empty; refusing to boot" >&2
        exit 1
    fi
done

# DB_PASSWORD may be empty (a local root account), but it must be set.
if [ -z "${DB_PASSWORD+x}" ]; then
    echo "app.sh: required env var DB_PASSWORD is unset; refusing to boot" >&2
    exit 1
fi

# NOTE: inbound requests from AMS (api/*.php, guarded by
# ams_require_inbound_token() in ams/Helpers.php) are authenticated via
# AMS_INBOUND_TOKEN in financiero's own .env — a distinct credential from
# AMS_TOKEN (ams_service_token(), which instead authenticates *outbound*
# requests from financiero to AMS). See `ams-configure`, which generates and
# persists AMS_INBOUND_TOKEN into .env.

exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
