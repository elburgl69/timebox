#!/bin/sh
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

# Start-up of a Timebox container. It loads or creates the secrets, prepares the storage volume, starts the embedded
# database of the all-in-one image, migrates, caches the configuration, creates the application administrator from
# TIMEBOX_ADMIN_EMAIL and TIMEBOX_ADMIN_PASSWORD, and then hands over to supervisord (the image's CMD).

set -eu

APP_DIR=/var/www/html
STATE_DIR="$APP_DIR/storage/app/docker"
SECRETS_FILE="$STATE_DIR/secrets.env"

cd "$APP_DIR"

log() {
    echo "timebox: $*"
}

artisan() {
    php "$APP_DIR/artisan" --no-interaction "$@"
}

# The storage volume starts empty when it is a bind mount, and Laravel needs its folders.
prepare_storage() {
    for dir in app/public app/docker framework/cache/data framework/sessions framework/views logs; do
        mkdir -p "$APP_DIR/storage/$dir"
    done
    chown -R timebox:timebox "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
    chmod 700 "$STATE_DIR"
}

# A secret from the environment wins; otherwise the one kept in the storage volume; otherwise a new one, kept there so
# that it survives the container (sessions, encrypted Outlook tokens and alarm subscriptions depend on it).
remember_secret() {
    name="$1"
    eval "current=\${$name:-}"

    if [ -n "$current" ]; then
        return 0
    fi

    if [ -f "$SECRETS_FILE" ]; then
        kept=$(grep "^$name=" "$SECRETS_FILE" | tail -n 1 | cut -d= -f2-)

        if [ -n "$kept" ]; then
            export "$name=$kept"
            return 0
        fi
    fi

    return 1
}

keep_secret() {
    touch "$SECRETS_FILE"
    chmod 600 "$SECRETS_FILE"
    echo "$1=$2" >> "$SECRETS_FILE"
    export "$1=$2"
}

prepare_secrets() {
    if ! remember_secret APP_KEY; then
        keep_secret APP_KEY "base64:$(head -c 32 /dev/urandom | base64)"
        log "created an application key in the storage volume"
    fi

    if ! remember_secret VAPID_PUBLIC_KEY || ! remember_secret VAPID_PRIVATE_KEY; then
        keys=$(artisan webpush:vapid --show --no-ansi)
        keep_secret VAPID_PUBLIC_KEY "$(echo "$keys" | sed -n 's/^VAPID_PUBLIC_KEY=//p')"
        keep_secret VAPID_PRIVATE_KEY "$(echo "$keys" | sed -n 's/^VAPID_PRIVATE_KEY=//p')"
        log "created VAPID keys for alarms in the storage volume"
    fi

    if [ "${TIMEBOX_EMBEDDED_DB:-0}" = "1" ] && ! remember_secret DB_PASSWORD; then
        keep_secret DB_PASSWORD "$(head -c 24 /dev/urandom | base64 | tr -d '/+=')"
    fi
}

# The all-in-one image: initialise MariaDB on an empty volume and make sure the database and its user exist. It keeps
# running until the migrations are done; supervisord starts it again after that.
start_embedded_database() {
    mkdir -p /run/mysqld
    chown mysql:mysql /run/mysqld
    chown -R mysql:mysql /var/lib/mysql

    if [ ! -d /var/lib/mysql/mysql ]; then
        log "initialising the embedded MariaDB database"
        mariadb-install-db --user=mysql --datadir=/var/lib/mysql --auth-root-authentication-method=socket \
            --skip-test-db > /dev/null
    fi

    mariadbd --user=mysql --datadir=/var/lib/mysql --skip-networking=0 --bind-address=127.0.0.1 --port=3306 &

    tries=0
    until mariadb-admin --user=root ping > /dev/null 2>&1; do
        tries=$((tries + 1))
        if [ "$tries" -ge 60 ]; then
            log "the embedded MariaDB database did not start"
            exit 1
        fi
        sleep 1
    done

    mariadb --user=root <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USERNAME}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
CREATE USER IF NOT EXISTS '${DB_USERNAME}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USERNAME}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USERNAME}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_DATABASE}\`.* TO '${DB_USERNAME}'@'127.0.0.1';
GRANT ALL PRIVILEGES ON \`${DB_DATABASE}\`.* TO '${DB_USERNAME}'@'localhost';
FLUSH PRIVILEGES;
SQL
}

stop_embedded_database() {
    mariadb-admin --user=root shutdown
    wait
}

wait_for_database() {
    tries=0
    until artisan db:show > /dev/null 2>&1; do
        tries=$((tries + 1))
        if [ "$tries" -ge 60 ]; then
            log "the database at ${DB_HOST:-127.0.0.1} can't be reached; check the DB_* variables"
            artisan db:show || true
            exit 1
        fi
        sleep 1
    done
}

# Behind a proxy that terminates HTTPS without saying so (Plesk's Docker Proxy Rules send neither X-Forwarded-Proto nor
# always the right Host), TIMEBOX_BEHIND_HTTPS_PROXY=1 makes nginx tell PHP that every request is HTTPS on APP_URL's
# host, whatever the proxy sends. Otherwise the file stays empty.
prepare_https_proxy() {
    file=/etc/timebox/nginx-https-proxy.conf
    : > "$file"

    if [ "${TIMEBOX_BEHIND_HTTPS_PROXY:-0}" != "1" ]; then
        return 0
    fi

    case "${APP_URL:-}" in
        https://*) ;;
        *)
            log "APP_URL must be the https:// address Timebox is reached at, such as https://timebox.example.com"
            exit 1
            ;;
    esac

    host=$(echo "$APP_URL" | sed -E 's#^https://([^/]+).*$#\1#')
    port=443
    case "$host" in
        *:*) port="${host##*:}" ;;
    esac

    if ! echo "$host" | grep -Eq '^[A-Za-z0-9.-]+(:[0-9]+)?$'; then
        log "APP_URL has no valid host name: $APP_URL"
        exit 1
    fi

    cat > "$file" <<NGINX
fastcgi_param HTTPS on;
fastcgi_param REQUEST_SCHEME https;
fastcgi_param SERVER_PORT $port;
fastcgi_param HTTP_HOST $host;
fastcgi_param HTTP_X_FORWARDED_PROTO https;
fastcgi_param HTTP_X_FORWARDED_HOST $host;
fastcgi_param HTTP_X_FORWARDED_PORT $port;
NGINX
    log "serving $APP_URL behind an HTTPS proxy"
}

prepare_storage
prepare_https_proxy

# Caches from an earlier start of this container may hold old environment variables.
artisan config:clear > /dev/null
artisan route:clear > /dev/null
artisan event:clear > /dev/null

prepare_secrets

if [ "${TIMEBOX_EMBEDDED_DB:-0}" = "1" ]; then
    start_embedded_database
fi

wait_for_database
artisan migrate --force
artisan optimize > /dev/null

if [ -n "${TIMEBOX_ADMIN_EMAIL:-}" ]; then
    artisan timebox:create-administrator
fi

if [ "${TIMEBOX_EMBEDDED_DB:-0}" = "1" ]; then
    stop_embedded_database
fi

# Whatever the steps above wrote (caches, logs) belongs to the user the web server and scheduler run as.
chown -R timebox:timebox "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

log "starting"
exec "$@"
