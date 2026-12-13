\
# Financiero justfile — dev docker stack recipes
# https://just.systems

set dotenv-load := true

compose := "docker compose -f compose.yaml"

# List available recipes
default:
    @just --list

# Start the Financiero dev docker stack in the background
up:
    {{compose}} up -d

# Stop the Financiero dev docker stack
down:
    {{compose}} down

# Restart the Financiero dev docker stack
restart: down up

# Show status of Financiero services
ps:
    {{compose}} ps

# Tail logs from Financiero services
logs:
    {{compose}} logs -f

# Open a shell in the Financiero app container
shell:
    {{compose}} exec app bash

# Open a MariaDB shell against the Financiero db container
db-shell:
    {{compose}} exec db mariadb -u"${DB_USERNAME:-financiero}" -p"${DB_PASSWORD:-financiero}" "${DB_DATABASE:-financiero}"

# Run composer inside the app container, e.g. `just composer install`
composer *args:
    {{compose}} exec app composer {{args}}

# Rebuild the app image (after Dockerfile changes)
build:
    {{compose}} build app

# Interactive dev setup / menu (docker/dev/bin/setup)
setup *args:
    docker/dev/bin/setup {{args}}
