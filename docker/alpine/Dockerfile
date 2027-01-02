# syntax=docker/dockerfile:1
# Timebox
# Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
#
# This program is free software: you can redistribute it and/or modify
# it under the terms of the GNU Affero General Public License as published
# by the Free Software Foundation, either version 3 of the License, or
# (at your option) any later version.
#
# This program is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU Affero General Public License for more details.
#
# You should have received a copy of the GNU Affero General Public License
# along with this program.  If not, see <https://www.gnu.org/licenses/>.

# Timebox on Alpine Linux: nginx, PHP-FPM 8.4 and the scheduler (target "app"), or the same with MariaDB inside
# (target "allinone"). Build from the repository root:
#
#   docker build -f docker/alpine/Dockerfile --target app -t timebox:alpine .
#
# See docker/README.md for running it.

ARG ALPINE_VERSION=3.22

FROM alpine:${ALPINE_VERSION} AS base

RUN apk add --no-cache \
        ca-certificates curl tzdata nginx supervisor \
        php84 php84-fpm php84-opcache php84-pdo php84-pdo_mysql php84-mbstring php84-intl php84-curl \
        php84-openssl php84-gmp php84-bcmath php84-zip php84-dom php84-xml php84-xmlreader php84-xmlwriter \
        php84-simplexml php84-fileinfo php84-sodium php84-ctype php84-iconv php84-tokenizer php84-session \
        php84-pcntl php84-posix php84-phar \
    && ln -sf /usr/bin/php84 /usr/bin/php \
    && mkdir -p /usr/local/sbin \
    && ln -sf /usr/sbin/php-fpm84 /usr/local/sbin/php-fpm \
    && addgroup -g 1000 timebox \
    && adduser -D -u 1000 -G timebox -h /var/www -s /sbin/nologin timebox \
    && mkdir -p /etc/timebox

COPY docker/common/php.ini /etc/php84/conf.d/99-timebox.ini
COPY docker/common/nginx.conf docker/common/php-fpm.conf docker/common/supervisord.conf /etc/timebox/
COPY --chmod=755 docker/common/entrypoint.sh /usr/local/bin/timebox-entrypoint

WORKDIR /var/www/html

# Composer and Node build the app. Wayfinder's Vite plugin runs `php artisan` during the front-end build, so this
# stage has PHP and all Composer packages; the development packages are removed afterwards.
FROM base AS build

# The sockets extension is only needed by a development package (the browser tests).
RUN apk add --no-cache nodejs npm php84-sockets
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && composer install --no-interaction --no-progress --prefer-dist

ARG APP_NAME=Timebox
RUN APP_NAME="${APP_NAME}" npm run build \
    && composer install --no-interaction --no-progress --prefer-dist --no-dev --optimize-autoloader \
    && rm -rf node_modules bootstrap/cache/*.php storage/framework/views/*

FROM base AS app

ARG VERSION=dev
LABEL org.opencontainers.image.title="Timebox" \
      org.opencontainers.image.description="Focus items and timeboxing for yourself, groups and organisations" \
      org.opencontainers.image.source="https://github.com/elburgl69/timebox" \
      org.opencontainers.image.licenses="AGPL-3.0-or-later" \
      org.opencontainers.image.version="${VERSION}"

COPY --from=build --chown=timebox:timebox /var/www/html /var/www/html

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_URL=http://localhost:8080 \
    LOG_CHANNEL=stack \
    LOG_STACK=stderr,daily \
    DB_CONNECTION=mariadb \
    SOURCE_CODE_URL=https://github.com/elburgl69/timebox

EXPOSE 8080
VOLUME /var/www/html/storage

HEALTHCHECK --interval=30s --timeout=5s --start-period=120s --retries=3 \
    CMD curl -fsS -o /dev/null http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["timebox-entrypoint"]
CMD ["supervisord", "-c", "/etc/timebox/supervisord.conf"]

# The app with MariaDB in the same container, for trying Timebox out with a single `docker run`.
FROM app AS allinone

RUN apk add --no-cache mariadb mariadb-client \
    && rm -rf /var/lib/mysql/* \
    && mkdir -p /run/mysqld \
    && chown mysql:mysql /run/mysqld /var/lib/mysql

COPY docker/common/supervisord-mariadb.conf /tmp/supervisord-mariadb.conf
RUN cat /tmp/supervisord-mariadb.conf >> /etc/timebox/supervisord.conf && rm /tmp/supervisord-mariadb.conf

ENV TIMEBOX_EMBEDDED_DB=1 \
    DB_HOST=127.0.0.1 \
    DB_PORT=3306 \
    DB_DATABASE=timebox \
    DB_USERNAME=timebox \
    FORCE_HTTPS=false

VOLUME /var/lib/mysql

# The all-in-one image for Plesk's Docker extension: MariaDB inside, so the server's own MariaDB and its port are left
# alone, and every request is taken to be HTTPS on APP_URL's host, because Plesk's Docker Proxy Rules don't pass the
# scheme. Plesk's nginx connects through Docker's bridge network (172.16.0.0/12), whose forwarded client address is
# trusted.
FROM allinone AS plesk

ENV TIMEBOX_BEHIND_HTTPS_PROXY=1 \
    FORCE_HTTPS=true \
    TRUSTED_PROXIES=172.16.0.0/12,127.0.0.1
