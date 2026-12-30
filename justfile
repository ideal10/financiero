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

# Lint commit messages as CI does, e.g. `just commitlint` (the commits not on
# origin/main) or `just commitlint HEAD~3 HEAD`. Runs on the host: this repo is
# a submodule of ams, so git does not work in the app container. commitlint is
# not a project dependency (an `npm ci` prunes it), so the versions the
# workflow pins are installed once under ~/.cache, as an npm global prefix,
# where commitlint finds config-conventional.
commitlint from="origin/main" to="HEAD":
    #!/usr/bin/env bash
    set -euo pipefail
    version=$(grep -o '@commitlint/cli@[0-9.]*' .github/workflows/commitlint.yml | cut -d@ -f3)
    conventional=$(grep -o '@commitlint/config-conventional@[0-9.]*' .github/workflows/commitlint.yml | cut -d@ -f3)
    prefix="${XDG_CACHE_HOME:-$HOME/.cache}/financiero-commitlint/$version-$conventional"
    # npm puts global commands in bin/, but on Windows in the prefix itself.
    bin="$prefix/bin"
    case "$(uname -s)" in MINGW* | MSYS* | CYGWIN*) bin="$prefix" ;; esac
    if [ ! -x "$bin/commitlint" ]; then
        npm install -g --prefix "$prefix" --no-audit --no-fund --ignore-scripts \
            "@commitlint/cli@$version" "@commitlint/config-conventional@$conventional"
    fi
    npm_config_prefix="$prefix" "$bin/commitlint" --config commitlint.config.cjs \
        --from "{{from}}" --to "{{to}}" --verbose
