# Timebox system administrator guide

This guide is for the system administrator who installs and runs Timebox with Docker, for themselves or for others. It goes through the whole process: what you need, what to fill in in `.env` and `docker-compose.yml`, the first start, connecting Outlook calendars, and keeping Timebox running.

You need to know your way around Linux and Docker. You don't need to know Laravel or Timebox's code.

## Contents

1. [About Timebox and this guide](#1-about-timebox-and-this-guide)
2. [Requirements](#2-requirements)
3. [Choosing an image](#3-choosing-an-image)
4. [Preparing the server](#4-preparing-the-server)
5. [Filling in .env](#5-filling-in-env)
6. [docker-compose.yml: what you can change](#6-docker-composeyml-what-you-can-change)
7. [HTTPS](#7-https)
8. [First start and setting up Timebox](#8-first-start-and-setting-up-timebox)
9. [Outlook calendars (Microsoft 365 and Outlook.com)](#9-outlook-calendars-microsoft-365-and-outlookcom)
10. [Alarms (web push)](#10-alarms-web-push)
11. [Operating Timebox](#11-operating-timebox)
12. [Security checklist](#12-security-checklist)
13. [Troubleshooting](#13-troubleshooting)
14. [Appendix: a quick trial with the all-in-one image](#14-appendix-a-quick-trial-with-the-all-in-one-image)
15. [Appendix: publishing a release](#15-appendix-publishing-a-release)
16. [Appendix: Timebox on a Plesk server](#16-appendix-timebox-on-a-plesk-server)

---

## 1. About Timebox and this guide

Timebox is a web application for planning focus items in time boxes, on your own, with groups and with organisations. It's installable as an app on phones, tablets and computers, can show Outlook appointments, and sends alarms when a time box ends.

A Docker installation consists of:

| Container | Image | What it does |
| --- | --- | --- |
| `timebox` | `ghcr.io/elburgl69/timebox:alpine` (or `:ubuntu`) | nginx, PHP-FPM and Laravel's scheduler, which sends the alarms. Listens on port 8080, plain HTTP. |
| `mariadb` | `mariadb:11` | The database. |
| `caddy` (optional) | `caddy:2` | HTTPS with Let's Encrypt certificates, in front of Timebox. |

All three are defined in [docker/compose/docker-compose.yml](../docker/compose/docker-compose.yml). There is also an all-in-one image with MariaDB inside, for a quick trial (chapter 14).

Three kinds of administrator are involved, and they are kept apart:

| Role | Who | Where |
| --- | --- | --- |
| **System administrator** | You: runs the server and the containers. | This guide. |
| **Application administrator** | A Timebox user who manages the whole application: security, registration, defaults, and the organisations on the server. The first one is created from `.env` at the first start. | In Timebox: Settings → Application and Settings → Organisations. |
| **Organisation administrator** | A Timebox user who manages the members of one organisation. | In Timebox: the User admin tab. |

This guide is about running Timebox. For developing it, use Laravel Sail as described in the [README](../README.md#for-developers) and [CLAUDE.md](../CLAUDE.md).

## 2. Requirements

- **A Linux server** (amd64 or arm64) with [Docker Engine](https://docs.docker.com/engine/install/) and the Docker Compose v2 plugin (`docker compose`). Plan for at least 2 GB of memory and 10 GB of disk; the database and files grow slowly with use.
- **A domain name** whose DNS points to the server, for instance `timebox.example.com`. Timebox needs HTTPS: passkeys, the installable app and alarms don't work without it.
- **Ports 80 and 443** open to the internet, when you use the included Caddy for HTTPS.
- **An SMTP account** for sending mail: invitations and password resets.
- **Optional: a Microsoft app registration**, to show Outlook appointments (chapter 9).
- **Outbound internet access** from the server to:
  - `ghcr.io` or Docker Hub (`registry-1.docker.io`), to pull the images;
  - Let's Encrypt, when Caddy gets certificates;
  - your SMTP server;
  - the browsers' push services, for alarms: `fcm.googleapis.com` (Chrome, Android), `updates.push.services.mozilla.com` (Firefox), `web.push.apple.com` (Safari), `*.notify.windows.com` (Edge);
  - `api.pwnedpasswords.com`, which checks new passwords against known data breaches (it only gets the first five characters of the password's hash);
  - with Outlook: `login.microsoftonline.com` and `graph.microsoft.com`.

## 3. Choosing an image

| Image | Use it for |
| --- | --- |
| `ghcr.io/elburgl69/timebox:alpine` | Production. The smallest image; also tagged `latest`. |
| `ghcr.io/elburgl69/timebox:ubuntu` | Production, if you prefer Ubuntu 24.04 packages. Works the same. |
| `ghcr.io/elburgl69/timebox:alpine-allinone`, `:ubuntu-allinone` | Trying Timebox out only (chapter 14). |

Every image runs on `linux/amd64` and `linux/arm64`.

The same images and tags are on Docker Hub as `timeboxcalendar/timebox`, for instance `timeboxcalendar/timebox:1.0.0-alpine`. Both registries have the same images. Docker Hub is where most tools search, such as the image catalog of Plesk's Docker extension; set `TIMEBOX_IMAGE` to either.

Releases are also tagged with their version, for instance `1.0.0-alpine` and `1.0-alpine`. In production, use a version tag: you then decide when to update, and you can go back to the previous version if needed. `alpine` and `ubuntu` always point to the newest build. The versions and their release notes are listed on the [releases page](https://github.com/elburgl69/timebox/releases); chapter 15 describes how a release is made.

## 4. Preparing the server

1. Install Docker Engine and the Compose plugin, following [Docker's instructions](https://docs.docker.com/engine/install/) for your distribution.
2. Create a folder for Timebox and download the three files you need:

   ```bash
   sudo mkdir -p /opt/timebox
   cd /opt/timebox
   base=https://raw.githubusercontent.com/elburgl69/timebox/main/docker/compose
   sudo curl -fsSLO "$base/docker-compose.yml"
   sudo curl -fsSLO "$base/Caddyfile"
   sudo curl -fsSL "$base/.env.example" -o .env
   sudo chmod 600 .env
   ```

   `.env` will hold passwords: only root may read it. Run the `docker compose` commands in this guide as root (with `sudo`), or give the file to the user who runs them (`sudo chown "$USER" .env`) if that user is in the `docker` group.

3. Fill in `.env` (chapter 5). Usually `docker-compose.yml` stays as it is (chapter 6).

## 5. Filling in .env

`.env` holds every setting. The downloaded file explains each one in a comment; this chapter says what to fill in.

**Passwords:** make every password long, random and different. For the database passwords, use letters and digits only:

```bash
openssl rand -hex 24
```

### 5.1 The containers

| Variable | Required | What to fill in | Example |
| --- | --- | --- | --- |
| `TIMEBOX_IMAGE` | yes | The image and tag (chapter 3). | `ghcr.io/elburgl69/timebox:1.0.0-alpine` |
| `TIMEBOX_PORT` | yes | The port Timebox listens on, on this server. With Caddy or another proxy on the same server, bind it to this server only, so nobody can bypass HTTPS. | `127.0.0.1:8080` |
| `TIMEBOX_DOMAIN` | with Caddy | The domain Caddy gets a certificate for. Its DNS must point to this server. | `timebox.example.com` |

### 5.2 The application administrator

| Variable | Required | What to fill in | Example |
| --- | --- | --- | --- |
| `TIMEBOX_ADMIN_EMAIL` | yes | The email address of the first application administrator. | `it@example.com` |
| `TIMEBOX_ADMIN_NAME` | no | Their name. Default `Administrator`. | `Timebox Admin` |
| `TIMEBOX_ADMIN_PASSWORD` | yes, unless the file is used | Their first password. | |
| `TIMEBOX_ADMIN_PASSWORD_FILE` | no | A file with the password, instead of the variable: for Docker secrets (chapter 6.3). | `/run/secrets/timebox_admin_password` |

How this works:

- At every start, Timebox checks whether a user with this email exists. If not, it creates one: verified, with the application administrator role.
- If the user exists, it only makes sure they are an application administrator. **The password is only used the first time**: change it in Timebox afterwards (Settings → Security). You may then remove it from `.env`.
- The password must have at least 12 characters, with upper and lower case letters, digits and symbols, and may not appear in known data breaches. If the email or password isn't valid, the container stops and its log says why.

### 5.3 The application

| Variable | Required | What to fill in | Example |
| --- | --- | --- | --- |
| `APP_NAME` | no | The name shown in the app. Default `Timebox`. (The name of the installed app comes from the image.) | `Timebox` |
| `APP_URL` | yes | The address people use, with `https://` and without a trailing slash. Links in emails and the Outlook connection are built from it. | `https://timebox.example.com` |
| `APP_LOCALE` | no | The language for new visitors: `nl` (default) or `en`. Users choose their own language. | `en` |
| `FORCE_HTTPS` | no | Redirect `http://` to `https://`. Keep `true` in production; `false` only for a test on `http://localhost`. | `true` |
| `TRUSTED_PROXIES` | behind a proxy | The reverse proxies whose `X-Forwarded-*` headers Timebox may trust: `*` for all (safe when Timebox's port is only reachable through the proxy), or a comma-separated list of addresses. Empty when nothing is in front. | `*` |
| `SOURCE_CODE_URL` | yes (AGPL) | Where the source code of the version you run can be found. Leave it at the repository unless you changed Timebox (chapter 12). | `https://github.com/elburgl69/timebox` |

### 5.4 The keys

| Variable | Required | What to fill in |
| --- | --- | --- |
| `APP_KEY` | no | Leave empty. |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | no | Leave empty. |

When they're empty, the container creates them at its first start and keeps them in the storage volume, in `app/docker/secrets.env`. The application key encrypts sessions and the stored Outlook tokens, and the VAPID keys sign the alarms. If they're lost, everyone is logged out, Outlook connections stop working and devices stop getting alarms. So back up the storage volume (chapter 11.2).

Set them yourself only when moving an installation (chapter 11.4). Values in `.env` always win over the kept ones.

### 5.5 The database

| Variable | Required | What to fill in | Example |
| --- | --- | --- | --- |
| `DB_DATABASE` | no | The database name. Default `timebox`. | `timebox` |
| `DB_USERNAME` | no | The database user. Default `timebox`. | `timebox` |
| `DB_PASSWORD` | yes | The database user's password (`openssl rand -hex 24`). | |
| `MARIADB_ROOT_PASSWORD` | yes | MariaDB's root password; used for backups (chapter 11.2). | |

The MariaDB container creates the database and the user the first time it starts with an empty volume. Changing these values later doesn't change an existing database: change the password in MariaDB first, then in `.env`.

### 5.6 Mail

| Variable | Required | What to fill in | Example |
| --- | --- | --- | --- |
| `MAIL_MAILER` | yes | `smtp`. (`log` writes mails to the log instead of sending them, for testing.) | `smtp` |
| `MAIL_HOST` | yes | Your SMTP server. | `smtp.example.com` |
| `MAIL_PORT` | yes | `587` (STARTTLS) or `465` (TLS). | `587` |
| `MAIL_SCHEME` | for port 465 | `smtps` for port 465; empty otherwise. | |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | usually | The SMTP account. | |
| `MAIL_FROM_ADDRESS` | yes | The sender address. Your mail provider must allow it (SPF, DKIM), or mails end up as spam. | `timebox@example.com` |
| `MAIL_FROM_NAME` | no | The sender name. Default: `APP_NAME`. | `Timebox` |

### 5.7 Outlook appointments (optional)

| Variable | Required | What to fill in |
| --- | --- | --- |
| `MICROSOFT_CLIENT_ID` | for Outlook | The Application (client) ID of your Microsoft app registration (chapter 9.2). |
| `MICROSOFT_CLIENT_SECRET` | for Outlook | The client secret's value (chapter 9.2.4). |
| `MICROSOFT_TENANT` | for Outlook | `common`, `organizations`, `consumers`, or a tenant ID (chapter 9.1). Default `common`. |
| `MICROSOFT_REDIRECT_URI` | no | Only when the redirect URI differs from `APP_URL` + `/settings/calendars/microsoft/callback`, which is the default. |

Leave the ID and secret empty to switch the feature off: Timebox then hides it.

## 6. docker-compose.yml: what you can change

Usually nothing: every setting comes from `.env`. The file defines:

- the services `timebox`, `mariadb` and `caddy` (the last one only with the `https` profile);
- the volumes `timebox-storage` (Timebox's files, logs and kept keys), `timebox-db` (the database), and `caddy-data` and `caddy-config` (Caddy's certificates and settings).

Compose names them after the project, which is `timebox`: the volumes are `timebox_timebox-storage` and so on.

When you do change it, keep your changes in a separate `docker-compose.override.yml` in the same folder. Compose reads it automatically, and you can replace `docker-compose.yml` with a newer version without losing them. The examples below are written that way.

### 6.1 The image

Choose the image with `TIMEBOX_IMAGE` in `.env`, not in the compose file. To run an image you built yourself from the repository, build it with `docker/build.sh`, which gives it the same name, or set `TIMEBOX_IMAGE` to your own registry.

### 6.2 Without Caddy

Start without the `https` profile (`docker compose up -d`): Caddy then doesn't run, and you put your own proxy in front (chapter 7.2).

### 6.3 The administrator password as a Docker secret

A variable in `.env` is visible with `docker inspect`. To avoid that, put the password in a file:

```bash
sudo mkdir -p /opt/timebox/secrets
sudo sh -c 'umask 077; printf "%s" "your-strong-password" > /opt/timebox/secrets/timebox_admin_password'
```

and add to `docker-compose.override.yml`:

```yaml
services:
    timebox:
        environment:
            TIMEBOX_ADMIN_PASSWORD_FILE: /run/secrets/timebox_admin_password
        secrets:
            - timebox_admin_password

secrets:
    timebox_admin_password:
        file: ./secrets/timebox_admin_password
```

Leave `TIMEBOX_ADMIN_PASSWORD` empty in `.env`. The file wins when both are set.

### 6.4 A folder instead of a volume

To keep Timebox's files in a folder on the server, for instance for your backup software:

```yaml
services:
    timebox:
        volumes:
            - ./storage:/var/www/html/storage
```

The container makes the folder's contents its own (user ID 1000) at every start.

### 6.5 Resource limits

```yaml
services:
    timebox:
        deploy:
            resources:
                limits:
                    memory: 1g
    mariadb:
        deploy:
            resources:
                limits:
                    memory: 1g
```

PHP runs at most 20 requests at the same time, with at most 256 MB each.

## 7. HTTPS

Timebox's container speaks plain HTTP on port 8080. Something in front has to handle HTTPS.

### 7.1 With the included Caddy

1. Point the DNS of your domain (an `A` record, and `AAAA` for IPv6) to the server.
2. Open ports 80 and 443 in the firewall. Caddy uses them to prove to Let's Encrypt that it serves the domain.
3. In `.env`: `TIMEBOX_DOMAIN=timebox.example.com`, `APP_URL=https://timebox.example.com`, `TIMEBOX_PORT=127.0.0.1:8080`, `TRUSTED_PROXIES=*` and `FORCE_HTTPS=true`.
4. Start with the profile:

   ```bash
   docker compose --profile https up -d
   ```

Caddy gets a Let's Encrypt certificate by itself and renews it in time. The [Caddyfile](../docker/compose/Caddyfile) needs no changes.

### 7.2 With your own reverse proxy

Pass every request to port 8080 with the usual forwarding headers. For nginx:

```nginx
server {
    listen 443 ssl;
    server_name timebox.example.com;
    ssl_certificate     /etc/ssl/timebox.example.com/fullchain.pem;
    ssl_certificate_key /etc/ssl/timebox.example.com/privkey.pem;
    client_max_body_size 20m;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_set_header X-Forwarded-Port $server_port;
    }
}
```

In `.env`, set `TRUSTED_PROXIES` to the proxy's address as Timebox's container sees it, or to `*` when port 8080 can only be reached through the proxy. Without it, Timebox doesn't know the visitor used HTTPS and keeps redirecting to it (chapter 13).

Don't let the proxy or a CDN cache `/sw.js` or `/manifest.webmanifest`: Timebox sends them with `Cache-Control: no-cache`, so browsers notice a new version. Files under `/build/assets/` may be cached forever.

## 8. First start and setting up Timebox

### 8.1 Start the containers

```bash
cd /opt/timebox
docker compose --profile https up -d      # or without --profile https, with your own proxy
docker compose logs -f timebox
```

The first start takes a minute. The log shows, in this order:

```
timebox: created an application key in the storage volume
timebox: created VAPID keys for alarms in the storage volume
   INFO  Running migrations.
   ...
Created the application administrator it@example.com.
timebox: starting
... supervisord started ... spawned: 'php-fpm' ... 'nginx' ... 'scheduler'
```

Stop following the log with Ctrl+C. Then check:

```bash
docker compose ps                                   # timebox should become "healthy"
curl -fsS https://timebox.example.com/up && echo   # Timebox answers through HTTPS
```

If the container stops instead, see chapter 13.

### 8.2 Set up Timebox

Open `https://timebox.example.com` and log in with the administrator's email and password. Then:

1. **Settings → Security:** change the password, and turn on two-factor authentication with an authenticator app. Consider adding a passkey too.
2. **Settings → Application** (application administrators only):
   - **Require two-factor authentication:** every user then has to set it up before they can use Timebox. Recommended for organisations.
   - **Allow new registrations:** turn it off for a private installation. People can then only join through an invitation.
   - **Invitations are valid for (days)** and **Seats for new organisations.**
   - **Defaults for new users:** their calendar settings (interval, work day, time zone, alarm reservation), which every user can change later.
3. **Settings → Organisations:** create organisations by entering their name, their number of seats and the email address of their first administrator, who gets an invitation by mail. Organisation administrators then invite their own members from the User admin tab.
4. **Test mail:** log out and use "Forgot password" with the administrator's address, or invite someone. If no mail arrives, see chapter 13.

## 9. Outlook calendars (Microsoft 365 and Outlook.com)

This chapter describes how to connect Outlook calendars to Timebox, so that their appointments appear in the Timebox calendar and can be moved and deleted from there. Two kinds of Microsoft account can be connected:

- **Personal Microsoft accounts**: hotmail.com, outlook.com, live.com, msn.com.
- **Work or school accounts in Microsoft 365** (Office 365, Exchange Online): the account a company or school gives its users.

Up to three people are involved:

| Who | What | How often |
|---|---|---|
| **Timebox administrator** (you, the system administrator) | Registers Timebox as an app with Microsoft and gives Timebox the app's keys (9.2). | Once per installation |
| **Microsoft 365 administrator** of an organisation (its IT department) | Allows Timebox in the organisation (9.3). Not needed for personal accounts. | Once per organisation |
| **User** | Connects their own calendar in Timebox's settings (9.4). | Once per user |

### 9.1 Which setup do you need?

Timebox uses one Microsoft app registration per installation. Pick the kind that fits how the installation is used:

| The installation is used by | App registration ("supported account types") | `MICROSOFT_TENANT` |
|---|---|---|
| Anyone: personal accounts and users of any organisation (e.g. a hosted Timebox) | Any Microsoft Entra ID tenant **and** personal Microsoft accounts (multitenant) | `common` |
| Users of several organisations, no personal accounts | Any Microsoft Entra ID tenant (multitenant) | `organizations` |
| Personal accounts only | Personal Microsoft accounts only | `consumers` |
| One organisation only (Timebox run by or for that organisation) | Accounts in this organisational directory only (single tenant), registered **in that organisation's own tenant** | the organisation's tenant ID |

`common` is the default and covers everything. With a multitenant app, organisations still decide themselves whether their users may use Timebox (9.3); nothing about that is set in Timebox.

A single-tenant app, registered in the organisation's own tenant, is what many IT departments prefer: the app, its secret and its permissions stay under their control, and nobody outside the organisation can connect.

### 9.2 Register Timebox with Microsoft (Timebox administrator, once)

#### 9.2.1 Get access to the Microsoft Entra admin center

App registrations are made in the [Microsoft Entra admin center](https://entra.microsoft.com). This needs a Microsoft Entra tenant (directory) and a role that may register apps (by default every member may; otherwise *Application Developer* or *Application Administrator*).

- **Multitenant (hosted Timebox):** use the tenant of whoever runs Timebox. A Hotmail account alone has no tenant: sign in to the [Azure portal](https://portal.azure.com) with it and create a free Azure account, which creates a default directory.
- **Single tenant (one organisation):** register the app in that organisation's Microsoft 365 tenant, usually done by its IT department.

The accounts that will be connected don't have to be the account that owns the registration.

#### 9.2.2 Register the app

1. Go to **Entra ID → App registrations → New registration**.
2. **Name:** `Timebox` (users see it when they give consent).
3. **Supported account types:** as chosen in 9.1. For `common`: *Accounts in any organizational directory (any Microsoft Entra ID tenant – multitenant) and personal Microsoft accounts (e.g. Skype, Xbox)*.
4. **Redirect URI:** platform **Web**, and the URI `https://timebox.example.com/settings/calendars/microsoft/callback`: your `APP_URL` followed by `/settings/calendars/microsoft/callback`. Microsoft only accepts `http` for `localhost`. More URIs can be added later under **Authentication**, for instance one per installation (test and production) when they share the app, or `http://localhost:8000/settings/calendars/microsoft/callback` for development with Sail.
5. Click **Register**. Copy the **Application (client) ID** from the overview page, and for a single-tenant app also the **Directory (tenant) ID**.

#### 9.2.3 Add the permissions

Go to **API permissions → Add a permission → Microsoft Graph → Delegated permissions** and add:

| Permission | Why |
|---|---|
| `openid`, `profile`, `email` | sign in and show which account is connected |
| `offline_access` | a refresh token, so the user doesn't have to sign in again every hour |
| `User.Read` | read the account's name and address |
| `Calendars.ReadWrite` | read, move, delete and decline appointments |

These are all *delegated* permissions: Timebox only ever acts as the signed-in user, on that user's own calendar. It has no application permissions and can't read anyone else's calendar.

- **Personal accounts** don't need admin consent: each user agrees when connecting.
- **Single-tenant app:** click **Grant admin consent for ‹organisation›** on the same page, so users aren't asked at all. 9.3 is then done.

#### 9.2.4 Create a client secret

1. Go to **Certificates & secrets → Client secrets → New client secret**.
2. Choose an expiry (at most 24 months) and **write down the expiry date**: connecting and refreshing stop working when it expires, so create a new secret before then (chapter 11.6).
3. Copy the secret's **Value** immediately; it is shown only once. (The *Secret ID* is not what Timebox needs.)

#### 9.2.5 Give Timebox the keys

Add these to `/opt/timebox/.env`:

```dotenv
MICROSOFT_CLIENT_ID=<Application (client) ID from 9.2.2>
MICROSOFT_CLIENT_SECRET=<secret Value from 9.2.4>
MICROSOFT_TENANT=common
```

- `MICROSOFT_TENANT` is the value from 9.1: `common`, `organizations`, `consumers`, or for a single-tenant app the **Directory (tenant) ID** from 9.2.2.
- Timebox builds the redirect URI from `APP_URL`, so it must match the one from 9.2.2 exactly. Set `MICROSOFT_REDIRECT_URI` only if it has to differ.

Then recreate the container, so it reads the new values:

```bash
cd /opt/timebox
docker compose up -d --force-recreate timebox
```

Until both the client ID and the secret are set, Timebox hides the feature: the settings page says connecting isn't set up yet.

#### 9.2.6 Publisher verification (multitenant apps)

On the consent screen an app shows as *unverified* until its publisher is verified. That is fine for testing and for personal accounts, but many organisations only allow verified apps, or don't let their users consent at all. For a hosted Timebox, verify the publisher: join the [Microsoft AI Cloud Partner Program](https://partner.microsoft.com), then under **Branding & properties** set the publisher domain and add the partner ID. Single-tenant apps don't need this.

### 9.3 Allow Timebox in a Microsoft 365 organisation (Microsoft 365 administrator, once)

Skip this part for personal accounts, and for a single-tenant app whose admin consent was granted in 9.2.3.

Each organisation decides whether its users may give apps access to their data (**Entra ID → Enterprise apps → Consent and permissions → User consent settings**). With Microsoft's default for new tenants (*Let Microsoft manage your consent settings*), users can't consent to calendar permissions themselves. Many organisations don't allow user consent at all. Users then see **Need admin approval** when they connect, and an administrator has to allow Timebox once for the whole organisation.

This needs the *Cloud Application Administrator*, *Application Administrator* or *Privileged Role Administrator* role (or *Global Administrator*). Any one of these ways works:

1. **While connecting:** the administrator connects their own calendar in Timebox (9.4). On Microsoft's consent screen they tick **Consent on behalf of your organization** and click **Accept**. This is the simplest way.
2. **With the admin consent link:** a user who is told their organisation has to allow Timebox first finds this link on Timebox's **Connected calendars** page, with a copy button, to send to their administrator. It can also be put together by hand:
   `https://login.microsoftonline.com/<tenant ID or domain, e.g. contoso.com>/adminconsent?client_id=<Timebox's Application (client) ID>`
   Open it and sign in as the administrator. Microsoft shows the permissions for the whole organisation; click **Accept**. Afterwards Microsoft sends the browser back to Timebox, which says *Timebox is now allowed in your organisation*. This works without a Timebox account too.
3. **In the Entra admin center:** once anyone in the organisation has tried to connect (or after the link above), Timebox is listed under **Entra ID → Enterprise apps**. Open it, go to **Security → Permissions** and click **Grant admin consent for ‹organisation›**.

Give the organisation's administrator Timebox's client ID; it is not a secret.

#### 9.3.1 Optional: control who may use Timebox

In **Enterprise apps → Timebox**:

- **Only some users:** under **Properties** set **Assignment required?** to **Yes**, then add the users or groups under **Users and groups**. Others get an error when they connect.
- **Let users ask for approval:** turn on the admin consent workflow (**Enterprise apps → Consent and permissions → Admin consent settings**). Users who see *Need admin approval* can then send a request instead of being stopped.
- **Conditional Access** (multi-factor authentication, compliant devices, locations) applies to Timebox's sign-in like to any other app. When a policy later requires the user to sign in again, Timebox shows *Connect Outlook again*.
- **Block Timebox:** under **Properties** set **Enabled for users to sign in?** to **No**, or delete the enterprise app. Timebox's stored tokens then stop working and users are asked to connect again.

### 9.4 Connect a calendar (each user, once)

1. In Timebox, set the time zone first: **Settings → Timebox → Time zone** (default Europe/Amsterdam). Appointments are shown in this time zone.
2. Go to **Settings → Connected calendars** (*Gekoppelde agenda's*) and click **Connect Outlook calendar** (*Outlook-agenda koppelen*).
3. Microsoft asks which account to use. Sign in with the Hotmail/Outlook.com address or the work account, with its password and its two-step verification if that's on. A work account may go through the organisation's own sign-in page.
4. Microsoft shows the permissions Timebox asks for. Click **Accept**. Until the publisher is verified the app is shown as *unverified*; that is expected (see 9.2.6).
   - If the organisation's administrator already allowed Timebox (9.3), work accounts skip this step.
   - If Microsoft says **Need admin approval**, the organisation hasn't allowed Timebox yet: ask its IT department to follow 9.3, or use **Request approval** when it is offered.
5. Timebox comes back to the settings page with *Your Outlook calendar is connected.* and shows the connected account.
6. Open the calendar: after a moment the appointments from the account's default calendar appear in blue-grey next to the time boxes.

The connection stays until the user disconnects it: logging out of Timebox doesn't end it.

Check it works by dragging an appointment you created yourself to another time, and looking at Outlook ([outlook.live.com/calendar](https://outlook.live.com/calendar) for personal accounts, [outlook.office.com/calendar](https://outlook.office.com/calendar) for work accounts): it should have moved there too.

### 9.5 Disconnecting

- In Timebox: **Settings → Connected calendars → Disconnect**. This deletes Timebox's stored tokens; nothing changes in Outlook.
- To also withdraw Timebox's access at Microsoft:
  - **Personal account:** [account.microsoft.com](https://account.microsoft.com) → **Privacy** → *Apps and services that can access your data*, and remove Timebox.
  - **Work account:** [myapps.microsoft.com](https://myapps.microsoft.com), open Timebox's **⋯** menu → *Manage your application* → *Revoke permissions*. Access an administrator granted for the whole organisation can only be removed by an administrator (9.3.1).

  Timebox then asks the user to connect again.

### 9.6 Troubleshooting Outlook

| What you see | Cause and fix |
|---|---|
| Settings page says connecting is not set up | `MICROSOFT_CLIENT_ID` or `MICROSOFT_CLIENT_SECRET` is empty, or the container was not recreated after changing `.env`: see 9.2.5. |
| Microsoft: *AADSTS50011: The redirect URI … does not match* | The redirect URI in the app registration differs from `APP_URL` + `/settings/calendars/microsoft/callback` (check `http`/`https`, the host, a port and a trailing slash), or from `MICROSOFT_REDIRECT_URI` when that is set. |
| Microsoft: *unauthorized_client: The client does not exist or is not enabled for consumers* | A personal account, but the app doesn't accept personal accounts, or `MICROSOFT_TENANT` is `organizations` or a tenant ID. Set the supported account types as in 9.1 (**Authentication → Supported account types**). If this was changed after registering, also check that the manifest has `"requestedAccessTokenVersion": 2`. |
| Microsoft: *Need admin approval*, or *AADSTS65001* / *AADSTS90094* / *AADSTS90095*; Timebox: *Your organisation has to allow Timebox first*, with a link for the IT administrator | The organisation doesn't let users consent to Timebox: the user sends that link to its administrator, who follows 9.3. |
| Microsoft: *AADSTS50020: User account … from identity provider … does not exist in tenant* | A single-tenant app, and the account belongs to another organisation (or is a personal account). Only accounts of the app's own organisation can connect. |
| Microsoft: *AADSTS50105: … is not assigned to a role for the application* | The organisation set *Assignment required* (9.3.1) and this user isn't assigned: ask the administrator. |
| Microsoft: *AADSTS53003: Access has been blocked by Conditional Access policies* | An organisation policy blocks the sign-in (e.g. from an unmanaged device or outside the office): ask the administrator. |
| Microsoft: *AADSTS7000215: Invalid client secret* | The secret's *Secret ID* was used instead of its *Value*, or the secret expired: create a new one (9.2.4) and recreate the container. |
| Timebox: *Your Outlook calendar was not connected. If you asked your administrator for approval, …* | The user declined at Microsoft, or sent the administrator a request for approval: connect again once it has been given. |
| Timebox: *Connecting your Outlook calendar was cancelled.* | The user cancelled at Microsoft. |
| *Timebox needs access to your calendar* after connecting | The calendar permission was not granted. Connect again and accept all permissions. |
| Calendar says *Connect Outlook again* | The refresh token was withdrawn or expired, e.g. password changed, access removed, a Conditional Access policy requires a new sign-in, or not used for 90 days. Click it and sign in again. |
| Calendar says *Outlook could not be reached* | The server can't reach `login.microsoftonline.com` or `graph.microsoft.com` (firewall, DNS), or Microsoft has an outage. |
| Timebox shows an error instead of the appointments for a work account | The mailbox isn't in Exchange Online (see 9.7), or the account has no Exchange licence. |
| Appointments are an hour off | The time zone in **Settings → Timebox** doesn't match the user's. |
| Outlook appointments fail for everyone at once | The application key changed, for instance because the storage volume was lost, so the stored tokens can no longer be decrypted (chapter 5.4). Restore the storage volume from a backup, or let users disconnect and connect again. |

### 9.7 Limitations

- **Only Exchange Online.** Timebox talks to Microsoft Graph, which reaches mailboxes in Microsoft 365 / Exchange Online and personal Outlook.com accounts. Mailboxes on an on-premises **Exchange Server** (including hybrid set-ups where the mailbox is still on-premises) can't be connected.
- **Only Microsoft's global cloud.** The national clouds (Microsoft 365 GCC High and DoD for the US government, and Microsoft 365 operated by 21Vianet in China) use other sign-in and Graph addresses, which Timebox doesn't support.
- **One app registration per installation.** All organisations using one Timebox installation connect through the same app. An organisation that requires its own app registration needs its own Timebox installation with a single-tenant app (9.1).
- **One calendar per user.** Only the account's **default calendar** is shown, not other calendars, shared calendars or shared mailboxes. Each Timebox user can connect one Microsoft account.

### 9.8 Notes

- Appointments are fetched from Microsoft when the calendar opens, when it moves to other days, on the refresh button and every 5 minutes; Timebox doesn't store them.
- Appointments you organised can be moved; meetings organised by someone else can only be declined, and the organiser is told. All-day appointments are shown but can only be changed in Outlook.
- Timebox's stored tokens are encrypted in its database with the application key. They give access to the connected user's calendar only, and only for the permissions in 9.2.3.

## 10. Alarms (web push)

Users can start a time box, and Timebox then raises an alarm when it (nearly) ends, also when Timebox is in the background or closed. This works through web push: the scheduler in the container sends the alarm to the browser's push service (Google, Mozilla, Apple or Microsoft), which delivers it to the device.

For you as the system administrator:

- **The keys are created by themselves** (chapter 5.4) and kept in the storage volume. Never lose or change them: devices subscribed with the old public key stop getting alarms, and their users have to turn alarms on again under Settings → Timebox.
- **The scheduler runs inside the container**: no cron job is needed. It checks for due alarms every 15 seconds.
- **The server needs outbound HTTPS to the push services** (chapter 2).
- Users have to allow notifications in their browser. On an iPhone or iPad, alarms only arrive when Timebox is added to the Home Screen (iOS 16.4 or later). Users can send themselves a test alarm under Settings → Timebox.

## 11. Operating Timebox

### 11.1 Updating

1. Read the release notes of the new version on the [releases page](https://github.com/elburgl69/timebox/releases): they say whether the update needs anything from you, such as a new setting in `.env`.
2. Make a backup (11.2).
3. Change `TIMEBOX_IMAGE` in `.env` to the new version, then:

   ```bash
   cd /opt/timebox
   docker compose pull
   docker compose --profile https up -d
   ```

The new container runs the database migrations by itself at start-up. To go back, set the previous version and restore the backup, because migrations may have changed the database.

Update the `mariadb` and `caddy` images now and then with the same `pull` and `up -d`; they follow their major versions (`mariadb:11`, `caddy:2`).

### 11.2 Backups

Back up both the database and the storage volume, and keep the copies on another machine:

```bash
cd /opt/timebox
mkdir -p backups
docker compose exec -T mariadb sh -c 'mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" --single-transaction "$MARIADB_DATABASE"' \
    > "backups/timebox-$(date +%F).sql"
docker run --rm -v timebox_timebox-storage:/storage:ro -v "$PWD/backups":/backup alpine \
    tar czf "/backup/timebox-storage-$(date +%F).tgz" -C /storage .
```

The storage backup contains the kept keys (`app/docker/secrets.env`): treat it as a secret, like `.env`. Also keep a copy of `.env` and any `docker-compose.override.yml`.

Schedule this daily, for instance from root's crontab, and delete old backups after a while.

### 11.3 Restoring

On a server prepared as in chapter 4, with the old `.env`:

```bash
cd /opt/timebox
docker compose --profile https create               # create the containers and volumes, without starting them
docker run --rm -v timebox_timebox-storage:/storage -v "$PWD/backups":/backup alpine \
    tar xzf /backup/timebox-storage-2027-01-15.tgz -C /storage
docker compose start mariadb                         # start only the database
docker compose exec -T mariadb sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' \
    < backups/timebox-2027-01-15.sql
docker compose --profile https up -d                 # start the rest
```

Wait until `docker compose ps` shows the database as healthy before importing, and restore into an empty database volume.

### 11.4 Moving to another server

Restore a backup on the new server (11.3) with the same `.env`, then point the DNS to it. Because the storage volume holds the application key and the VAPID keys, users stay logged in, Outlook connections keep working and devices keep getting alarms.

Without the storage volume, copy `APP_KEY`, `VAPID_PUBLIC_KEY` and `VAPID_PRIVATE_KEY` from the old `app/docker/secrets.env` into the new `.env`.

### 11.5 Logs and monitoring

- `docker compose logs -f timebox` shows the web server, PHP and Timebox's own log. Docker keeps these logs as long as the container exists; set up [log rotation](https://docs.docker.com/engine/logging/configure/) for Docker if you haven't.
- Timebox also keeps its own log in the storage volume, under `logs/`, for 14 days. Errors of the scheduler (alarms) are only there.
- `https://timebox.example.com/up` answers `200` when Timebox runs: use it in your monitoring. `docker compose ps` shows whether the container's own health check passes.

### 11.6 Recurring tasks

- **The Microsoft client secret** expires after at most 24 months. Put the date in your calendar, create a new secret in time (9.2.4), put it in `.env` and recreate the container.
- **Updates:** check for new Timebox versions, and update MariaDB and Caddy (11.1).
- **Backups:** check now and then that a restore works (11.3), on a test server.

### 11.7 Resetting a user's password

Users reset their own password with "Forgot password" on the login page, which needs working mail. If mail doesn't work, or for the administrator, set a new password from the server:

```bash
docker compose exec -u timebox timebox php artisan tinker --execute \
    'App\Models\User::where("email", "it@example.com")->firstOrFail()->update(["password" => "new-strong-password"]);'
```

Timebox hashes the password when it is saved. Let the user change it right away under Settings → Security.

To make an existing user an application administrator, run `docker compose exec -u timebox timebox php artisan timebox:create-administrator --email=someone@example.com`.

## 12. Security checklist

- [ ] `.env` and the secrets folder are readable by root only (`chmod 600`).
- [ ] Every password is long, random and different; the administrator's first password was changed in Timebox.
- [ ] Timebox's port is bound to `127.0.0.1` (`TIMEBOX_PORT`), so it can only be reached through the HTTPS proxy; the firewall only opens 22, 80 and 443.
- [ ] `APP_URL` starts with `https://`, and `FORCE_HTTPS` is `true`.
- [ ] The application administrator uses two-factor authentication; for organisations, **Require two-factor authentication** is on.
- [ ] **Allow new registrations** is off for a private installation.
- [ ] The images are pinned to a version and updated regularly (11.1).
- [ ] Backups are made daily, kept elsewhere, and treated as secrets (11.2).
- [ ] `SOURCE_CODE_URL` points to the source code of the version you run. Timebox is licensed under the [GNU Affero General Public License](../LICENSE): if you run a modified version for others, you must offer them its source code, and this link in the app is how they find it.

## 13. Troubleshooting

| What you see | Cause and fix |
| --- | --- |
| `docker compose up` says *Set DB_PASSWORD in .env* | `DB_PASSWORD` or `MARIADB_ROOT_PASSWORD` is empty. |
| The container stops; the log says *the database … can't be reached* | MariaDB isn't running or the `DB_*` values don't match the database. Check `docker compose logs mariadb`. If you changed `DB_PASSWORD` after the first start, change it in MariaDB too (5.5). |
| The container stops; the log names the email or password | `TIMEBOX_ADMIN_EMAIL` or the password doesn't meet the rules (5.2). |
| The browser keeps redirecting (*too many redirects*) | Behind a proxy, Timebox doesn't see the visit came through HTTPS: set `TRUSTED_PROXIES` (7.2), and check the proxy sends `X-Forwarded-Proto`. |
| *419 Page expired*, or logging in doesn't stick | `APP_URL` differs from the address in the browser (another host name, `http` instead of `https`). |
| Mails don't arrive | Check `MAIL_*`; for port 465 set `MAIL_SCHEME=smtps`. Errors are in `docker compose logs timebox`. With `MAIL_MAILER=log` mails are only written to the log. Check the spam folder and your domain's SPF and DKIM. |
| No alarms | The user hasn't allowed notifications (Settings → Timebox shows the device's state and sends a test alarm); the server can't reach the push services (chapter 2); or the storage volume and its keys were lost (chapter 10). On an iPhone, Timebox must be on the Home Screen. |
| Caddy gets no certificate | The domain's DNS doesn't point to this server yet, or ports 80 and 443 aren't open. See `docker compose logs caddy`. |
| Everyone is logged out after an update | The storage volume was not kept, so a new application key was made (5.4). Restore it from a backup. |
| The installed app doesn't update | A proxy or CDN caches `/sw.js`: see 7.2. |

## 14. Appendix: a quick trial with the all-in-one image

To try Timebox out on your own computer, the all-in-one image needs one command, without compose, a domain or HTTPS:

```bash
docker run -d --name timebox -p 8080:8080 \
  -e TIMEBOX_ADMIN_EMAIL=you@example.com \
  -e TIMEBOX_ADMIN_PASSWORD='choose-a-strong-password' \
  -v timebox-db:/var/lib/mysql \
  -v timebox-storage:/var/www/html/storage \
  ghcr.io/elburgl69/timebox:alpine-allinone
```

Open <http://localhost:8080> and log in. The image has `FORCE_HTTPS` off and `APP_URL` set to `http://localhost:8080`; set `APP_URL` with `-e` when you use another port or address. Mails are written to the log (`docker logs timebox`) unless you pass the `MAIL_*` settings.

The all-in-one image isn't meant for production: the database can't be upgraded or backed up separately, and it runs everything in one container. To move a trial to a real installation, dump its database with `docker exec timebox mariadb-dump -u root timebox > timebox.sql`, and restore that as in chapter 11.3.

## 15. Appendix: publishing a release

This chapter is for whoever publishes Timebox's images: the maintainers of this repository, or of a fork that publishes its own. Installing and running Timebox doesn't need it.

### 15.1 How it works

A release is a version tag on `main`, such as `v1.1.0`. Pushing the tag starts the GitHub Actions workflow [`.github/workflows/docker.yml`](../.github/workflows/docker.yml), which builds the four images for `linux/amd64` and `linux/arm64` and pushes them to the GitHub Container Registry as `ghcr.io/<owner>/timebox`, where `<owner>` is the account or organisation the repository belongs to, and to Docker Hub when that is set up (15.2). A fork therefore publishes to its own registry. This repository publishes to `ghcr.io/elburgl69/timebox` and `timeboxcalendar/timebox`.

For version `1.1.0` the workflow pushes these tags:

| Image | Tags |
| --- | --- |
| Alpine app | `alpine`, `latest`, `1.1.0-alpine`, `1.1-alpine` |
| Alpine all-in-one | `alpine-allinone`, `1.1.0-alpine-allinone`, `1.1-alpine-allinone` |
| Ubuntu app | `ubuntu`, `1.1.0-ubuntu`, `1.1-ubuntu` |
| Ubuntu all-in-one | `ubuntu-allinone`, `1.1.0-ubuntu-allinone`, `1.1-ubuntu-allinone` |

The workflow can also be started by hand (Actions → **docker** → **Run workflow**, or `gh workflow run docker.yml --ref v1.1.0`). Started on a version tag, it pushes all the tags above again, for instance to publish a release to a registry that was added later. Started on a branch, it only updates the tags without a version (`alpine`, `latest` and so on).

### 15.2 Once: setting up publishing

- **GitHub Container Registry:** nothing to set up; the workflow logs in with its own token. After the first release, check under your profile or organisation → **Packages** → **timebox** → **Package settings** that the package is **public**, or nobody else can pull it.
- **Docker Hub (optional):** create an access token on Docker Hub (Account settings → Personal access tokens, *Read & Write*). In the repository, under **Settings → Secrets and variables → Actions**, add the variable `DOCKERHUB_NAMESPACE` (your Docker Hub user or organisation) and the secrets `DOCKERHUB_USERNAME` and `DOCKERHUB_TOKEN`. The workflow then pushes the same tags to `<namespace>/timebox` too. Enter each value exactly, without spaces, quotation marks or a newline around it: otherwise the login fails with *malformed HTTP Authorization header*. Use [docker/README.md](../docker/README.md) as the repository's description there.
- **Changing the workflow** needs a GitHub token with the `workflow` scope. Without it, `git push` refuses changes to `.github/workflows/`; edit the file in GitHub's web editor instead.

### 15.3 Choosing the version number

Timebox follows [semantic versioning](https://semver.org): `MAJOR.MINOR.PATCH`.

- **Patch** (`1.0.1`): bug fixes only.
- **Minor** (`1.1.0`): new features that need nothing from system administrators, or only optional new settings.
- **Major** (`2.0.0`): changes that need action, such as a required new setting, a changed volume, or a database change that can't be undone.

Never move or reuse a published version tag: system administrators rely on `1.1.0` staying the same. If a release turns out to be broken, publish a new patch version.

### 15.4 Making the release

1. **Check that `main` is ready.** Its last CI run must be green. Run the full check locally too (`vendor/bin/sail composer ci:check`), and when anything in `docker/` changed, build and run the images locally first (`docker/build.sh alpine`, then start them as in chapter 8 or 14).
2. **Tag and push** from an up-to-date `main`:

   ```bash
   git checkout main
   git pull
   git tag -a v1.1.0 -m "Timebox 1.1.0"
   git push origin v1.1.0
   ```

3. **Follow the build** under Actions → **docker**, or with `gh run watch`. The four images build side by side; a release takes about 15 minutes, most of it the arm64 builds, which run under emulation.
4. **Check the result.** All four jobs must be green. Then check that the images exist for both platforms (the list shows `linux/amd64` and `linux/arm64`), and that they can be pulled without logging in:

   ```bash
   docker buildx imagetools inspect ghcr.io/elburgl69/timebox:1.1.0-alpine
   docker logout ghcr.io
   docker pull ghcr.io/elburgl69/timebox:1.1.0-alpine
   ```

   Log in again afterwards if you need to.

5. **Write the release notes**, so system administrators know what changed and what to do (chapter 11.1). Create a GitHub release from the tag, for instance with:

   ```bash
   gh release create v1.1.0 --title "Timebox 1.1.0" --generate-notes
   ```

   and add at the top, in plain words: what's new for users, any new or changed setting in `.env`, and anything system administrators have to do before or after updating. Mention that the database migrations run by themselves.

### 15.5 When a build fails or hangs

- **A job fails:** open it in Actions to see the error. If it was a passing problem (a download that timed out), choose **Re-run failed jobs**, or run `gh run rerun <run ID> --failed`. If the code is at fault, fix it on `main` and publish a new patch version.
- **A job hangs:** a build that hangs under arm64 emulation is stopped after 45 minutes (`timeout-minutes` in the workflow) and counts as failed: re-run it as above. To stop it sooner, cancel the run (`gh run cancel <run ID>`) and re-run the failed jobs.

The jobs that did succeed have already pushed their images; a re-run only builds the missing ones.

### 15.6 Without GitHub Actions

`docker/build.sh` builds and pushes the same images from your own computer. Log in to every registry first, and on an amd64 machine install arm64 emulation once:

```bash
docker login ghcr.io
docker run --privileged --rm tonistiigi/binfmt --install arm64
docker/build.sh --push --version 1.1.0 --registry ghcr.io/elburgl69 all
```

Add `--registry docker.io/<namespace>` for Docker Hub. Then tag the commit you built and push the tag as in 15.4. Pushing the tag also starts the workflow, which builds and pushes the same images again; to avoid that, disable it first under Actions → **docker** → **⋯** → **Disable workflow**.

## 16. Appendix: Timebox on a Plesk server

On a server managed with [Plesk](https://www.plesk.com), Timebox runs in Plesk's Docker extension with the image made for it, `plesk_image`. It runs at one domain, next to the other sites, without touching them:

- **Its own database.** `plesk_image` is the all-in-one image with MariaDB inside. That database only listens inside the container, so Plesk's MariaDB, its port 3306 and its databases are left alone.
- **Its own port.** Plesk's nginx passes the domain's requests to the container's port 8080, mapped to a free port on the server's local interface. Nothing else is published.
- **HTTPS from Plesk.** Plesk gets the certificate and terminates HTTPS. Plesk's Docker Proxy Rules don't tell the container that a request came in over HTTPS, and don't always pass the domain name; `plesk_image` doesn't need them to, because it takes every request to be HTTPS at the address in `APP_URL`.

This chapter replaces chapters 4–7 and 14; the rest of the guide applies as it is.

### 16.1 Requirements

- Plesk Obsidian with the **Docker** extension (Extensions → Docker). Docker needs a virtual server of the KVM kind; it doesn't run in a container-based (Virtuozzo) VPS.
- Docker 20.10.10 or newer: check with `docker version` over SSH. On Ubuntu 18.04 this is the `docker.io` package from Ubuntu's updates. Ubuntu 18.04 itself no longer gets standard security updates: plan an upgrade of the server.
- An `amd64` server, or build the image for `arm64` (16.2).
- About 1 GB of memory for the container, and a few GB of disk.
- A domain or subdomain in Plesk for Timebox, such as `timebox.example.com`. Use a subdomain rather than your main domain: Timebox tells browsers to use HTTPS for its domain *and all its subdomains* (HSTS), which would also apply to your other sites under a main domain.

### 16.2 Getting the image onto the server

Build the image on a computer with Docker and a copy of the repository, and save it to a file:

```bash
docker/build.sh --plesk --save --version 1.0.0
```

This writes `docker/dist/plesk_image.tar` (about 115 MB), built from Alpine Linux for this computer's platform. Add `ubuntu` to build it on Ubuntu 24.04 instead.

Then load it on the server. Over SSH is the reliable way:

```bash
scp docker/dist/plesk_image.tar root@your-server:/root/
ssh root@your-server docker load -i /root/plesk_image.tar
```

The image then appears in Plesk under **Docker → Images** as `plesk_image`. Plesk's own **Upload image** button takes the same file, but some Plesk versions lose the image's start command that way, so containers from it fail with *No command specified*; load it over SSH if that happens.

### 16.3 The domain

1. Add the domain or subdomain in Plesk (**Websites & Domains → Add Subdomain** or **Add Domain**), pointing its DNS to the server.
2. **SSL/TLS Certificates:** get a free Let's Encrypt certificate for it.
3. **Hosting Settings:** turn on **Permanent SEO-safe 301 redirect from HTTP to HTTPS**. Timebox takes every request to be HTTPS, so plain HTTP must be redirected by Plesk before it reaches the container.

### 16.4 Folders for the data

Create two folders outside the domain's web space, so that Plesk's permission repair never changes them:

```bash
mkdir -p /opt/timebox/storage /opt/timebox/mysql
chmod 700 /opt/timebox
```

The container fills them at its first start: `storage` gets the application's files, logs and its generated keys (`storage/app/docker/secrets.env`), `mysql` the database. Plesk recreates a container whenever you change its settings; the data survives that only because it is in these folders.

### 16.5 Running the container

In **Docker → Images**, choose **Run** on `plesk_image` (or go to **Docker → Containers → Run**), and fill in:

| Setting | Value |
| --- | --- |
| **Automatic start after system reboot** | on |
| **Memory limit** | at least 1024 MB, or no limit |
| **Automatic port mapping** | off. Under **Manual mapping**, map container port `8080` to a free port on the server, such as `32080`. |
| **Volume mapping** | host `/opt/timebox/storage` → container `/var/www/html/storage`, and host `/opt/timebox/mysql` → container `/var/lib/mysql` |
| **Environment variables** | see the table below |

The environment variables are those of chapter 5, of which the Plesk image needs only these:

| Variable | Value |
| --- | --- |
| `APP_URL` | The domain's address, with `https://`: `https://timebox.example.com`. Required: the container doesn't start with an `http://` address. |
| `TIMEBOX_ADMIN_EMAIL` | The email address of the first application administrator (5.2). |
| `TIMEBOX_ADMIN_PASSWORD` | Their first password (5.2). Change it in Timebox after logging in; you can then remove this variable. |
| `APP_LOCALE`, `APP_NAME`, `SOURCE_CODE_URL` | Optional, as in 5.3. |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Mail, as in 5.6. With Plesk's own mail server, create a mailbox such as `timebox@example.com` under **Mail**, and use `MAIL_HOST` = the server's host name, `MAIL_PORT` = `587`, and the mailbox's address and password. |
| `MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET` | Optional, for Outlook calendars (5.7 and chapter 9). |

Leave out the `DB_*` variables, `APP_KEY`, `VAPID_*`, `FORCE_HTTPS` and `TRUSTED_PROXIES`: the image sets or creates them.

Start the container and follow its log in Plesk (the container's **Log** tab). It is ready when it says `timebox: starting`, after about a minute the first time.

Check over SSH that the port only listens on the local interface:

```bash
ss -ltn | grep 32080
```

`127.0.0.1:32080` is right. If it shows `0.0.0.0:32080` or `*:32080`, block that port in Plesk's firewall (**Tools & Settings → Firewall**), so the container can only be reached through the domain.

### 16.6 Connecting the domain to the container

Under **Websites & Domains → your domain → Docker Proxy Rules**, add a rule:

- **URL:** `/`
- **Container:** the Timebox container
- **Port:** `8080` (with the mapping to `32080`)

Open `https://timebox.example.com` and log in with `TIMEBOX_ADMIN_EMAIL` and `TIMEBOX_ADMIN_PASSWORD`. Continue with chapter 8 from *Logging in as the application administrator*.

### 16.7 Operating Timebox on Plesk

- **Updating:** load the new image as in 16.2 (with the new `--version`), make a backup, then remove the old container and run the new image with the same settings as in 16.5. The data stays in `/opt/timebox`, and the database is migrated at the start. Check the Docker Proxy Rule still points to the new container.
- **Backups:** the folder `/opt/timebox/storage`, and a dump of the database:

  ```bash
  docker ps --filter ancestor=plesk_image --format '{{.Names}}'
  docker exec <container name> mariadb-dump -u root timebox > timebox.sql
  ```

  Keep both somewhere else; `storage/app/docker/secrets.env` holds the application key, without which encrypted data (such as Outlook connections) can't be read.
- **Alarms** need the container to reach the browsers' push services (chapter 10); Plesk's firewall allows outgoing connections by default.
- **The security checklist** (chapter 12) applies, except that HTTPS and the firewall are set up in Plesk.

