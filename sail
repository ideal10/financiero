#!/usr/bin/env bash

# Sail-style dev CLI. Not Laravel Sail itself (`./sail php artisan` is a small
# illuminate/console app, not the framework) — a
# thin wrapper so `./sail composer install`, `./sail npm run build`,
# `./sail php -l some-file.php`, `./sail bash`, etc. all run inside the `app`
# container as the www-data user, without typing docker compose incantations
# by hand each time.

set -e

cd "$(dirname "${BASH_SOURCE[0]}")"

# Subcommands that operate on the compose stack itself, not inside a
# container — pass straight through to `docker compose`.
COMPOSE_SUBCOMMANDS=(up down build ps logs restart stop start pull config)

if [ $# -eq 0 ]; then
    docker compose up
    exit $?
fi

for cmd in "${COMPOSE_SUBCOMMANDS[@]}"; do
    if [ "$1" = "$cmd" ]; then
        docker compose "$@"
        exit $?
    fi
done

if [ -z "$(docker compose ps -q app 2>/dev/null)" ]; then
    # A one-off container skips docker/dev/start-container, so repeat its UID
    # remap here: otherwise www-data keeps the image's UID and cannot write to
    # the bind-mounted repo.
    docker compose run --rm --entrypoint /bin/sh app -c '
        if [ -n "$WWWUSER" ]; then
            usermod -u "$WWWUSER" www-data >/dev/null
        fi
        chown www-data:www-data /var/www
        exec setpriv --reuid=www-data --regid=www-data --init-groups env HOME=/var/www "$@"
    ' sh "$@"
else
    docker compose exec -u www-data app "$@"
fi
