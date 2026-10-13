#!/bin/sh
set -e

# zxy.inc.php is the legacy DB-credentials bridge that comun.inc and
# Librerias/core/Helpers.php's baseDatos() require() at runtime: it must
# define a funcion_empalme() returning [base64(db), base64(host),
# base64(user), base64(password)]. Generating it here from env vars at
# container boot keeps the image tenant-agnostic (no credentials baked in).
#
# Fail loudly at boot if required DB env vars are missing/empty, rather than
# silently writing a zxy.inc.php with empty credentials — that would let the
# container come up "healthy" while every DB-backed page fails later with an
# opaque mysqli_connect() error. DB_PORT is intentionally excluded: it's
# legitimately optional (omitted from the host string below when unset).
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
# requests from financiero to AMS) — not via funcion_empalme(), which stays a
# DB-credentials-only mechanism. See `ams-configure`, which generates and
# persists AMS_INBOUND_TOKEN into .env.
b64() {
    printf '%s' "$1" | base64 | tr -d '\n'
}

cat > /var/www/html/zxy.inc.php <<PHP
<?php

function funcion_empalme()
{
    return [
        '$(b64 "${DB_DATABASE}")',
        '$(b64 "${DB_HOST}${DB_PORT:+:${DB_PORT}}")',
        '$(b64 "${DB_USERNAME}")',
        '$(b64 "${DB_PASSWORD}")',
    ];
}
PHP

exec apache2-foreground
