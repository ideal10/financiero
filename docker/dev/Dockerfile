# syntax=docker/dockerfile:1

# Dev image: same PHP major/extension set as docker/deploy/Dockerfile, but
# with source bind-mounted (no COPY of app code) so composer/npm/php run
# against live files, plus xdebug and dev tooling the deploy image skips.
FROM dunglas/frankenphp:1.13-php8.5-trixie

ARG WWWGROUP=1000

WORKDIR /var/www/html

ENV DEBIAN_FRONTEND=noninteractive \
    TZ=America/Bogota

RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip gnupg mariadb-client \
    && rm -rf /var/lib/apt/lists/*

# The pages call setlocale(LC_ALL, 'es_ES') with the bare name, which Debian
# only generates as ISO-8859-1. Define it with UTF-8 (the pages' encoding)
# instead: FrankenPHP threads share one process-wide locale, and a Latin-1
# LC_CTYPE would reclassify UTF-8 bytes for ctype_*() and non-/u regexes in
# concurrent requests too.
RUN apt-get update && apt-get install -y --no-install-recommends locales \
    && localedef -i es_ES -f UTF-8 es_ES \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions calendar zip gd intl mysqli pdo_mysql xdebug-3.5.3

COPY docker/Caddyfile /etc/frankenphp/Caddyfile

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN curl -fsSL https://deb.nodesource.com/setup_24.x | bash - \
    && apt-get update && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

COPY docker/dev/php.ini /usr/local/etc/php/conf.d/99-financiero.ini

# Match the bind-mounted host directory's group so files created by the
# container (composer/npm output) aren't left root-owned; WWWUSER is applied
# at container start (see start-container), once the real host UID is known.
RUN groupmod -g ${WWWGROUP} www-data \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /data/caddy /config/caddy

COPY docker/dev/start-container /usr/local/bin/start-container
RUN chmod +x /usr/local/bin/start-container

EXPOSE 80

ENTRYPOINT ["start-container"]
