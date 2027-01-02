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

# Timebox on Ubuntu 24.04 LTS: nginx, PHP-FPM 8.4 (from the packages.sury.org repository, as Laravel Sail uses) and
# the scheduler (target "app"), or the same with MariaDB inside (target "allinone"). Build from the repository root:
#
#   docker build -f docker/ubuntu/Dockerfile --target app -t timebox:ubuntu .
#
# See docker/README.md for running it.

FROM ubuntu:24.04 AS base

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl tzdata nginx supervisor \
    && curl -sSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb \
    && dpkg -i /tmp/debsuryorg-archive-keyring.deb \
    && rm /tmp/debsuryorg-archive-keyring.deb \
    && echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ noble main" \
        > /etc/apt/sources.list.d/php.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        php8.4-cli php8.4-fpm php8.4-mysql php8.4-mbstring php8.4-intl php8.4-curl php8.4-gmp php8.4-bcmath \
        php8.4-zip php8.4-xml \
    && ln -sf /usr/sbin/php-fpm8.4 /usr/local/sbin/php-fpm \
    && userdel --remove ubuntu \
    && groupadd --gid 1000 timebox \
    && useradd --uid 1000 --gid timebox --home-dir /var/www --shell /usr/sbin/nologin timebox \
    && mkdir -p /etc/timebox \
    && rm -rf /var/lib/apt/lists/*

COPY docker/common/php.ini /etc/php/8.4/fpm/conf.d/99-timebox.ini
COPY docker/common/php.ini /etc/php/8.4/cli/conf.d/99-timebox.ini
COPY docker/common/nginx.conf docker/common/php-fpm.conf docker/common/supervisord.conf /etc/timebox/
COPY --chmod=755 docker/common/entrypoint.sh /usr/local/bin/timebox-entrypoint

WORKDIR /var/www/html

# Composer and Node build the app. Wayfinder's Vite plugin runs `php artisan` during the front-end build, so this
# stage has PHP and all Composer packages; the development packages are removed afterwards.
FROM base AS build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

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

RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server mariadb-client \
    && rm -rf /var/lib/apt/lists/* /var/lib/mysql/* \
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
