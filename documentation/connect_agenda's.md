# Connecting a Hotmail / Outlook.com calendar

This describes how to connect a personal Microsoft account (hotmail.com, outlook.com, live.com, msn.com) to Timebox, so that its Outlook appointments appear in the Timebox calendar and can be moved and deleted from there.

There are two parts:

1. **Once per Timebox installation** (the administrator): register Timebox as an app with Microsoft and give Timebox the app's keys.
2. **Once per user**: connect the Hotmail account in Timebox's settings.

Personal accounts and Microsoft 365 work accounts use the same app registration. Hotmail only needs the app to accept personal Microsoft accounts (step 1.2).

## 1. Register Timebox with Microsoft (administrator, once)

### 1.1 Get access to the Microsoft Entra admin center

App registrations are made in the [Microsoft Entra admin center](https://entra.microsoft.com). This needs a Microsoft Entra tenant (directory). A Hotmail account alone has none: sign in to the [Azure portal](https://portal.azure.com) with it and create a free Azure account, which creates a default directory. A Microsoft 365 tenant you already administer works too.

The Hotmail account that will be connected doesn't have to be the account that owns the registration.

### 1.2 Register the app

1. Go to **Identity → Applications → App registrations → New registration**.
2. **Name:** `Timebox` (users see it when they give consent).
3. **Supported account types:** *Accounts in any organizational directory (any Microsoft Entra ID tenant – multitenant) and personal Microsoft accounts (e.g. Skype, Xbox)*.
   This is the setting that makes Hotmail work. *Personal Microsoft accounts only* works for Hotmail too, but then `MICROSOFT_TENANT` must be `consumers` and work accounts can't connect.
4. **Redirect URI:** platform **Web**, and the URI
   `http://localhost:8000/settings/calendars/microsoft/callback` for local development.
   For a production installation use its own `https://…/settings/calendars/microsoft/callback`; Microsoft only accepts `http` for `localhost`. More URIs can be added later under **Authentication**.
5. Click **Register**. Copy the **Application (client) ID** from the overview page.

### 1.3 Add the permissions

Go to **API permissions → Add a permission → Microsoft Graph → Delegated permissions** and add:

| Permission | Why |
|---|---|
| `openid`, `profile`, `email` | sign in and show which account is connected |
| `offline_access` | a refresh token, so the user doesn't have to sign in again every hour |
| `User.Read` | read the account's name and address |
| `Calendars.ReadWrite` | read, move, delete and decline appointments |

Personal accounts don't need admin consent: each user agrees when connecting.

### 1.4 Create a client secret

1. Go to **Certificates & secrets → Client secrets → New client secret**.
2. Choose an expiry (at most 24 months) and **write down the expiry date**: connecting and refreshing stop working when it expires, so create a new secret before then.
3. Copy the secret's **Value** immediately; it is shown only once. (The *Secret ID* is not what Timebox needs.)

### 1.5 Give Timebox the keys

Add these to Timebox's `.env` (the keys are listed in `.env.example`; never commit real values):

```dotenv
MICROSOFT_CLIENT_ID=<Application (client) ID from 1.2>
MICROSOFT_CLIENT_SECRET=<secret Value from 1.4>
MICROSOFT_REDIRECT_URI="${APP_URL}/settings/calendars/microsoft/callback"
MICROSOFT_TENANT=common
```

`MICROSOFT_REDIRECT_URI` must match the redirect URI from step 1.2 exactly, so `APP_URL` must be right (`http://localhost:8000` locally).

Then make the container read the new values:

```bash
vendor/bin/sail restart laravel.test
vendor/bin/sail artisan config:clear
```

Until both the client ID and the secret are set, Timebox hides the feature: the settings page says connecting isn't set up yet.

## 2. Connect a Hotmail account (each user, once)

1. In Timebox, set the time zone first: **Settings → Timebox → Time zone** (default Europe/Amsterdam). Appointments are shown in this time zone.
2. Go to **Settings → Connected calendars** (*Gekoppelde agenda's*) and click **Connect Outlook calendar** (*Outlook-agenda koppelen*).
3. Microsoft asks which account to use: sign in with the Hotmail address and its password (and its two-step verification, if on).
4. Microsoft shows the permissions Timebox asks for. Click **Accept**. During development the app is shown as *unverified*; that is expected (see Notes).
5. Timebox comes back to the settings page with *Your Outlook calendar is connected.* and shows the connected account.
6. Open **Calendar**: after a moment the appointments from the Hotmail account's default calendar appear in blue-grey next to the time boxes.

Check it works by dragging an appointment you created yourself to another time, and looking at [outlook.live.com/calendar](https://outlook.live.com/calendar): it should have moved there too.

## 3. Disconnecting

- In Timebox: **Settings → Connected calendars → Disconnect**. This deletes Timebox's stored tokens; nothing changes in Outlook.
- To also withdraw Timebox's access at Microsoft: [account.microsoft.com](https://account.microsoft.com) → **Privacy** → *Apps and services that can access your data*, and remove Timebox. Timebox then asks the user to connect again.

## Troubleshooting

| What you see | Cause and fix |
|---|---|
| Settings page says connecting is not set up | `MICROSOFT_CLIENT_ID` or `MICROSOFT_CLIENT_SECRET` is empty, or the container still has the old `.env`: see 1.5. |
| Microsoft: *AADSTS50011: The redirect URI … does not match* | The redirect URI in the app registration differs from `MICROSOFT_REDIRECT_URI` (check `http`/`https`, port and trailing slash). |
| Microsoft: *unauthorized_client: The client does not exist or is not enabled for consumers* | The app doesn't accept personal accounts. Set the supported account types as in 1.2 (**Authentication → Supported account types**). If this was changed after registering, also check that the manifest has `"requestedAccessTokenVersion": 2`. |
| Microsoft: *AADSTS7000215: Invalid client secret* | The secret's *Secret ID* was used instead of its *Value*, or the secret expired: create a new one (1.4). |
| *Timebox needs access to your calendar* after connecting | The calendar permission was not granted. Connect again and accept all permissions. |
| Calendar says *Connect Outlook again* | The refresh token was withdrawn or expired (e.g. password changed, access removed, or not used for 90 days). Click it and sign in again. |
| Appointments are an hour off | The time zone in **Settings → Timebox** doesn't match the user's. |

## Notes

- Only the account's **default calendar** is shown. Appointments are fetched from Microsoft when the calendar opens, on the refresh button and every 5 minutes; Timebox doesn't store them.
- Appointments you organised can be moved; meetings organised by someone else can only be declined. All-day appointments are shown but can only be changed in Outlook.
- An app that isn't publisher-verified shows as *unverified* on the consent screen. That's fine for development and for personal accounts; for wider use, verify the publisher through the Microsoft AI Cloud Partner Program.
