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
RUN npm ci --omit=dev

FROM php:8.5-apache

WORKDIR /var/www/html

ENV DEBIAN_FRONTEND=noninteractive \
    TZ=America/Bogota

# Debian 11 is EOL: deb.debian.org no longer serves bullseye-security or
# bullseye-updates, so a cold `apt-get update` 404s. Use the archive instead
# (its Release files carry an expired Valid-Until).
RUN sed -i -E 's#https?://(deb|security)\.debian\.org/debian(-security)?#http://archive.debian.org/debian\2#' /etc/apt/sources.list \
    && echo 'Acquire::Check-Valid-Until "false";' > /etc/apt/apt.conf.d/99archive

RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# Build-only -dev packages are purged afterwards; the shared libraries the
# compiled extensions link against are found with ldd and kept (the same
# approach as the official php images), so no runtime package names (which
# change between Debian releases) are hardcoded.
RUN apt-get update && apt-get install -y --no-install-recommends curl unzip ca-certificates \
    && savedAptMark="$(apt-mark showmanual)" \
    && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) zip gd intl mysqli pdo_mysql \
    && apt-mark auto '.*' > /dev/null \
    && apt-mark manual $savedAptMark > /dev/null \
    && find /usr/local/lib/php/extensions -type f -name '*.so' -exec ldd '{}' ';' \
        | awk '/=>/ { so = $(NF-1); if (index(so, "/usr/local/") == 1) { next }; gsub("^/(usr/)?", "", so); printf "*%s\n", so }' \
        | sort -u | xargs -r dpkg-query --search | cut -d: -f1 | sort -u | xargs -r apt-mark manual \
    && apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite \
    && sed -i "s|AllowOverride None|AllowOverride All|" /etc/apache2/apache2.conf

COPY docker/deploy/php.ini /usr/local/etc/php/conf.d/99-financiero.ini

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=vendor /app/node_modules ./node_modules

# Directories the app writes to at runtime that are git-ignored in the
# financiero checkout (uploads, generated reports, session/cache scratch).
RUN mkdir -p archivos barras balances files informacion logs \
    && chown -R www-data:www-data archivos barras balances files informacion logs \
    && chmod -R 775 archivos barras balances files informacion logs

COPY docker/deploy/entrypoints/ /entrypoints/
RUN chmod +x /entrypoints/*.sh

EXPOSE 80

ENTRYPOINT ["/entrypoints/app.sh"]
