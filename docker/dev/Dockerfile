# syntax=docker/dockerfile:1

# Dev image: same PHP major/extension set as docker/deploy/Dockerfile, but
# with source bind-mounted (no COPY of app code) so composer/npm/php run
# against live files, plus xdebug and dev tooling the deploy image skips.
FROM php:7.4-apache

ARG WWWGROUP=1000

WORKDIR /var/www/html

ENV DEBIAN_FRONTEND=noninteractive \
    TZ=America/Bogota

# Debian 11 is EOL: deb.debian.org no longer serves bullseye-security or
# bullseye-updates, so a cold `apt-get update` 404s. Use the archive instead
# (its Release files carry an expired Valid-Until).
RUN sed -i -E 's#https?://(deb|security)\.debian\.org/debian(-security)?#http://archive.debian.org/debian\2#' /etc/apt/sources.list \
    && echo 'Acquire::Check-Valid-Until "false";' > /etc/apt/apt.conf.d/99archive

RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

RUN apt-get update && apt-get install -y --no-install-recommends \
        git curl unzip ca-certificates gnupg mariadb-client \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libonig-dev libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) mbstring xml xmlwriter zip gd mysqli pdo pdo_mysql \
    && pecl install xdebug-3.1.6 \
    && docker-php-ext-enable xdebug \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite \
    && sed -i "s|AllowOverride None|AllowOverride All|" /etc/apache2/apache2.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node comes from the official image rather than nodesource/apt: this base is
# Debian 11 (EOL), whose repos no longer serve nodejs, and nodesource has
# dropped it, so `apt-get install nodejs` 404s.
COPY --from=node:20-bullseye-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:20-bullseye-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

COPY docker/dev/php.ini /usr/local/etc/php/conf.d/99-financiero.ini

# Match the bind-mounted host directory's group so files created by the
# container (composer/npm output) aren't left root-owned; WWWUSER is applied
# at container start (see start-container), once the real host UID is known.
RUN groupmod -g ${WWWGROUP} www-data

COPY docker/dev/start-container /usr/local/bin/start-container
RUN chmod +x /usr/local/bin/start-container

EXPOSE 80

ENTRYPOINT ["start-container"]
