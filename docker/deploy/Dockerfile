# syntax=docker/dockerfile:1

FROM php:8.5-cli-alpine AS vendor

WORKDIR /app

RUN apk add --no-cache libzip-dev libpng-dev freetype-dev libjpeg-turbo-dev icu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) zip gd intl pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-scripts \
    --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev

RUN apk add --no-cache nodejs npm
COPY package.json package-lock.json ./
RUN npm ci --omit=dev --no-audit --no-fund

FROM dunglas/frankenphp:1.13-php8.5-trixie

WORKDIR /var/www/html

ENV TZ=America/Bogota

# Debian 11 is EOL: deb.debian.org no longer serves bullseye-security or
# bullseye-updates, so a cold `apt-get update` 404s. Use the archive instead
# (its Release files carry an expired Valid-Until).
RUN sed -i -E 's#https?://(deb|security)\.debian\.org/debian(-security)?#http://archive.debian.org/debian\2#' /etc/apt/sources.list \
    && echo 'Acquire::Check-Valid-Until "false";' > /etc/apt/apt.conf.d/99archive

RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# The pages call setlocale(LC_ALL, 'es_ES') with the bare name, which Debian
# only generates as ISO-8859-1. Define it with UTF-8 (the pages' encoding)
# instead: FrankenPHP threads share one process-wide locale, and a Latin-1
# LC_CTYPE would reclassify UTF-8 bytes for ctype_*() and non-/u regexes in
# concurrent requests too.
RUN apt-get update && apt-get install -y --no-install-recommends locales \
    && localedef -i es_ES -f UTF-8 es_ES \
    && rm -rf /var/lib/apt/lists/*

# install-php-extensions purges its build dependencies and keeps only the
# runtime libraries the extensions link against.
RUN install-php-extensions calendar zip gd intl mysqli pdo_mysql

COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/deploy/php.ini /usr/local/etc/php/conf.d/99-financiero.ini

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=vendor /app/node_modules ./node_modules

# Directories the app writes to at runtime that are git-ignored in the
# financiero checkout: storage/ holds every tenant's files with
# TENANCY_ENABLED on (mount a volume there); the rest are the legacy
# single-tenant locations (uploads, generated reports, scratch).
RUN mkdir -p storage archivos barras balances files informacion logs \
    && chown -R www-data:www-data storage archivos barras balances files informacion logs \
    && chmod -R 775 storage archivos barras balances files informacion logs

# Run as www-data, as Apache's PHP did; the capability lets it still bind
# port 80, and Caddy keeps its state under /data and /config.
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /data/caddy /config/caddy

COPY docker/deploy/entrypoints/ /entrypoints/
RUN chmod +x /entrypoints/*.sh

USER www-data

EXPOSE 80

ENTRYPOINT ["/entrypoints/app.sh"]
