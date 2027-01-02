# Timebox in Docker

Ready-made images to run [Timebox](https://github.com/elburgl69/timebox) on your own server. Timebox turns the things you need to focus on into blocks of time in your calendar, on your own, with a group or with your whole organisation.

These images are for running Timebox. For developing it, use Laravel Sail as described in the [README](../README.md#for-developers).

This page is a quick start. The [system administrator guide](../documentation/system-administrator-guide.md) describes the whole procedure: what to fill in in `.env` and `docker-compose.yml`, HTTPS, connecting Outlook calendars, backups, updates and troubleshooting.

## The images

| Image | What's in it |
| --- | --- |
| `ghcr.io/elburgl69/timebox:alpine` (also `latest`) | Timebox with nginx, PHP 8.4 and its scheduler, on Alpine Linux. Needs a MariaDB database next to it. |
| `ghcr.io/elburgl69/timebox:ubuntu` | The same on Ubuntu 24.04 LTS. |
| `ghcr.io/elburgl69/timebox:alpine-allinone` | Timebox with MariaDB inside, for trying it out with one command. |
| `ghcr.io/elburgl69/timebox:ubuntu-allinone` | The same on Ubuntu. |

For a server managed with Plesk there is also `plesk_image`, the all-in-one image set up for Plesk's Docker extension: build it with `docker/build.sh --plesk --save` and see [chapter 16 of the system administrator guide](../documentation/system-administrator-guide.md#16-appendix-timebox-on-a-plesk-server).

The same images and tags are on Docker Hub as `timeboxcalendar/timebox`, for instance `timeboxcalendar/timebox:alpine`. Both registries have the same images: use whichever you prefer.

Releases are also tagged with their version, for instance `1.0.0-alpine`. Every image runs on `linux/amd64` and `linux/arm64`. The Alpine images are smaller; the Ubuntu ones are there for those who prefer Ubuntu's packages. They work the same.

## Trying Timebox out

The all-in-one image needs one command. It keeps its database and files in two volumes, so they survive the container:

```bash
docker run -d --name timebox -p 8080:8080 \
  -e TIMEBOX_ADMIN_EMAIL=you@example.com \
  -e TIMEBOX_ADMIN_PASSWORD='choose-a-strong-password' \
  -v timebox-db:/var/lib/mysql \
  -v timebox-storage:/var/www/html/storage \
  ghcr.io/elburgl69/timebox:alpine-allinone
```

Open <http://localhost:8080> and log in with that email and password. You're the application administrator, who manages the application under Settings → Application and Settings → Organisations.

Without mail settings, invitations and password resets aren't sent but written to the container's log (`docker logs timebox`).

## Running Timebox for real

Use the app image with the official MariaDB image, through Docker Compose. Everything you need is in [docker/compose/](compose/):

1. Copy `docker-compose.yml`, `Caddyfile` and `.env.example` to a folder on your server, and rename `.env.example` to `.env`.
2. Fill in `.env`: at least `APP_URL`, `TIMEBOX_ADMIN_EMAIL`, `TIMEBOX_ADMIN_PASSWORD`, `DB_PASSWORD`, `MARIADB_ROOT_PASSWORD` and the mail settings. The file explains every setting.
3. Start it:

   ```bash
   docker compose up -d
   ```

Timebox then runs on port 8080. It needs HTTPS for passkeys, the installable app and alarms, so put it behind a reverse proxy that handles TLS. Choose one:

- **Caddy, included.** Point your domain's DNS to the server and open ports 80 and 443. In `.env`, set `TIMEBOX_DOMAIN` to the domain, `APP_URL` to `https://` plus the domain, and `TIMEBOX_PORT=127.0.0.1:8080`, so Timebox can only be reached through Caddy. Then start with the `https` profile. Caddy gets and renews a Let's Encrypt certificate by itself:

  ```bash
  docker compose --profile https up -d
  ```

- **Your own proxy** (nginx, Traefik, a load balancer): pass requests to port 8080 with the usual `X-Forwarded-*` headers, and set `TRUSTED_PROXIES` to the proxy's address (or `*` when Timebox's port is only reachable through the proxy).

### What happens at start-up

Every time the container starts, it:

1. Creates the application key and the keys for alarms (VAPID) when `APP_KEY` and `VAPID_*` are empty, and keeps them in the storage volume. Keep that volume: without it, everyone is logged out and devices stop getting alarms.
2. Waits for the database, and runs the database migrations. Updating Timebox is therefore only a matter of a new image.
3. Creates the application administrator from `TIMEBOX_ADMIN_EMAIL` and `TIMEBOX_ADMIN_PASSWORD`, if no user with that email exists yet. If one does, it only makes sure they're an administrator: **the password is only used the first time**, so change it in Timebox afterwards (Settings → Security). For Docker secrets, put the password in a file and set `TIMEBOX_ADMIN_PASSWORD_FILE` instead.
4. Starts nginx, PHP-FPM and Laravel's scheduler, which sends the alarms of started time boxes.

In production, the administrator's password needs at least 12 characters with upper and lower case letters, numbers and symbols, and must not appear in known data breaches (checked with [Have I Been Pwned](https://haveibeenpwned.com/Passwords), which only gets the first characters of the password's hash). If it doesn't meet that, the container stops and its log says why.

### Settings

All settings are environment variables. The most important ones:

| Variable | Meaning |
| --- | --- |
| `APP_URL` | The address people use, `https://` in production. Links in emails and the Outlook connection use it. |
| `TIMEBOX_ADMIN_EMAIL`, `TIMEBOX_ADMIN_NAME`, `TIMEBOX_ADMIN_PASSWORD` (or `TIMEBOX_ADMIN_PASSWORD_FILE`) | The application administrator, created on the first start. |
| `APP_LOCALE` | The language for new visitors: `nl` (default) or `en`. |
| `FORCE_HTTPS` | Redirect `http://` to `https://`. On in the app image, off in the all-in-one image. |
| `TRUSTED_PROXIES` | The reverse proxies to trust, behind TLS termination. |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | The MariaDB database (set by the compose file and the all-in-one image). |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Mail for invitations and password resets. |
| `MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET` | Optional: show Outlook appointments in the calendar. |
| `SOURCE_CODE_URL` | Where the source code of the version you run can be found. Points to this repository; change it when you run a modified version (the AGPL requires it). |
| `APP_KEY`, `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | Created by themselves when empty. Set them only to move an installation. |

### Updating

```bash
docker compose pull
docker compose up -d
```

The database migrations run by themselves when the new container starts.

### Backups

Back up the database and the storage volume:

```bash
docker compose exec mariadb sh -c 'mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" --single-transaction "$MARIADB_DATABASE"' > timebox.sql
docker run --rm -v timebox_timebox-storage:/storage -v "$PWD":/backup alpine tar czf /backup/timebox-storage.tgz -C /storage .
```

### Logs

`docker compose logs timebox` shows the web server, PHP and Laravel's log. Laravel's log is also kept for 14 days in the storage volume, under `logs/`.

## Building the images yourself

From a checkout of the repository:

```bash
docker/build.sh alpine                    # builds timebox:alpine and timebox:alpine-allinone for this machine
docker/build.sh --push --version 1.0.0 --registry ghcr.io/you --registry docker.io/you all
```

`--push` builds for `linux/amd64` and `linux/arm64` and pushes to every registry given; log in to each first with `docker login`. Set `--app-name` to change the name the installable app gets. A GitHub Actions workflow (`.github/workflows/docker.yml`) does the same for every version tag.

## License

Timebox is free software under the [GNU Affero General Public License](../LICENSE), version 3 or later. If you run a modified version for others, you must offer them its source code: set `SOURCE_CODE_URL` to where it can be found.
