# Connecting an Outlook calendar (Hotmail / Outlook.com and Microsoft 365)

This describes how to connect an Outlook calendar to Timebox, so that its appointments appear in the Timebox calendar and can be moved and deleted from there. Two kinds of Microsoft account can be connected:

- **Personal Microsoft accounts**: hotmail.com, outlook.com, live.com, msn.com.
- **Work or school accounts in Microsoft 365** (Office 365, Exchange Online): the account a company or school gives its users.

Up to three people are involved:

| Who | What | How often |
|---|---|---|
| **Timebox administrator** (whoever runs the Timebox installation) | Registers Timebox as an app with Microsoft and gives Timebox the app's keys (part 1). | Once per installation |
| **Microsoft 365 administrator** of an organisation (its IT department) | Allows Timebox in the organisation (part 2). Not needed for personal accounts. | Once per organisation |
| **User** | Connects their own calendar in Timebox's settings (part 3). | Once per user |

## 0. Which setup do you need?

Timebox uses one Microsoft app registration per installation. Pick the kind that fits how the installation is used:

| The installation is used by | App registration ("supported account types") | `MICROSOFT_TENANT` |
|---|---|---|
| Anyone: personal accounts and users of any organisation (e.g. a hosted Timebox) | Any Microsoft Entra ID tenant **and** personal Microsoft accounts (multitenant) | `common` |
| Users of several organisations, no personal accounts | Any Microsoft Entra ID tenant (multitenant) | `organizations` |
| Personal accounts only | Personal Microsoft accounts only | `consumers` |
| One organisation only (Timebox run by or for that organisation) | Accounts in this organisational directory only (single tenant), registered **in that organisation's own tenant** | the organisation's tenant ID |

`common` is the default and covers everything. With a multitenant app, organisations still decide themselves whether their users may use Timebox (part 2); nothing about that is set in Timebox.

A single-tenant app, registered in the organisation's own tenant, is what many IT departments prefer: the app, its secret and its permissions stay under their control, and nobody outside the organisation can connect.

## 1. Register Timebox with Microsoft (Timebox administrator, once)

### 1.1 Get access to the Microsoft Entra admin center

App registrations are made in the [Microsoft Entra admin center](https://entra.microsoft.com). This needs a Microsoft Entra tenant (directory) and a role that may register apps (by default every member may; otherwise *Application Developer* or *Application Administrator*).

- **Multitenant (hosted Timebox):** use the tenant of whoever runs Timebox. A Hotmail account alone has no tenant: sign in to the [Azure portal](https://portal.azure.com) with it and create a free Azure account, which creates a default directory.
- **Single tenant (one organisation):** register the app in that organisation's Microsoft 365 tenant, usually done by its IT department.

The accounts that will be connected don't have to be the account that owns the registration.

### 1.2 Register the app

1. Go to **Entra ID → App registrations → New registration**.
2. **Name:** `Timebox` (users see it when they give consent).
3. **Supported account types:** as chosen in part 0. For `common`: *Accounts in any organizational directory (any Microsoft Entra ID tenant – multitenant) and personal Microsoft accounts (e.g. Skype, Xbox)*.
4. **Redirect URI:** platform **Web**, and the URI
   `http://localhost:8000/settings/calendars/microsoft/callback` for local development.
   For a production installation use its own `https://…/settings/calendars/microsoft/callback`; Microsoft only accepts `http` for `localhost`. More URIs can be added later under **Authentication**.
5. Click **Register**. Copy the **Application (client) ID** from the overview page, and for a single-tenant app also the **Directory (tenant) ID**.

### 1.3 Add the permissions

Go to **API permissions → Add a permission → Microsoft Graph → Delegated permissions** and add:

| Permission | Why |
|---|---|
| `openid`, `profile`, `email` | sign in and show which account is connected |
| `offline_access` | a refresh token, so the user doesn't have to sign in again every hour |
| `User.Read` | read the account's name and address |
| `Calendars.ReadWrite` | read, move, delete and decline appointments |

These are all *delegated* permissions: Timebox only ever acts as the signed-in user, on that user's own calendar. It has no application permissions and can't read anyone else's calendar.

- **Personal accounts** don't need admin consent: each user agrees when connecting.
- **Single-tenant app:** click **Grant admin consent for ‹organisation›** on the same page, so users aren't asked at all. Part 2 is then done.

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

- `MICROSOFT_TENANT` is the value from part 0: `common`, `organizations`, `consumers`, or for a single-tenant app the **Directory (tenant) ID** from 1.2.
- `MICROSOFT_REDIRECT_URI` must match the redirect URI from step 1.2 exactly, so `APP_URL` must be right (`http://localhost:8000` locally).

Then make the container read the new values:

```bash
vendor/bin/sail restart laravel.test
vendor/bin/sail artisan config:clear
```

Until both the client ID and the secret are set, Timebox hides the feature: the settings page says connecting isn't set up yet.

### 1.6 Publisher verification (multitenant apps)

On the consent screen an app shows as *unverified* until its publisher is verified. That is fine for development and for personal accounts, but many organisations only allow verified apps, or don't let their users consent at all. For a hosted Timebox, verify the publisher: join the [Microsoft AI Cloud Partner Program](https://partner.microsoft.com), then under **Branding & properties** set the publisher domain and add the partner ID. Single-tenant apps don't need this.

## 2. Allow Timebox in a Microsoft 365 organisation (Microsoft 365 administrator, once)

Skip this part for personal accounts, and for a single-tenant app whose admin consent was granted in 1.3.

Each organisation decides whether its users may give apps access to their data (**Entra ID → Enterprise apps → Consent and permissions → User consent settings**). With Microsoft's default for new tenants (*Let Microsoft manage your consent settings*), users can't consent to calendar permissions themselves. Many organisations don't allow user consent at all. Users then see **Need admin approval** when they connect, and an administrator has to allow Timebox once for the whole organisation.

This needs the *Cloud Application Administrator*, *Application Administrator* or *Privileged Role Administrator* role (or *Global Administrator*). Any one of these ways works:

1. **While connecting:** the administrator connects their own calendar in Timebox (part 3). On Microsoft's consent screen they tick **Consent on behalf of your organization** and click **Accept**. This is the simplest way.
2. **With the admin consent link:** a user who is told their organisation has to allow Timebox first finds this link on Timebox's **Connected calendars** page, with a copy button, to send to their administrator. It can also be put together by hand:
   `https://login.microsoftonline.com/<tenant ID or domain, e.g. contoso.com>/adminconsent?client_id=<Timebox's Application (client) ID>`
   Open it and sign in as the administrator. Microsoft shows the permissions for the whole organisation; click **Accept**. Afterwards Microsoft sends the browser back to Timebox, which says *Timebox is now allowed in your organisation*. This works without a Timebox account too.
3. **In the Entra admin center:** once anyone in the organisation has tried to connect (or after the link above), Timebox is listed under **Entra ID → Enterprise apps**. Open it, go to **Security → Permissions** and click **Grant admin consent for ‹organisation›**.

Ask the Timebox administrator for the client ID; it is not a secret.

### 2.1 Optional: control who may use Timebox

In **Enterprise apps → Timebox**:

- **Only some users:** under **Properties** set **Assignment required?** to **Yes**, then add the users or groups under **Users and groups**. Others get an error when they connect.
- **Let users ask for approval:** turn on the admin consent workflow (**Enterprise apps → Consent and permissions → Admin consent settings**). Users who see *Need admin approval* can then send a request instead of being stopped.
- **Conditional Access** (multi-factor authentication, compliant devices, locations) applies to Timebox's sign-in like to any other app. When a policy later requires the user to sign in again, Timebox shows *Connect Outlook again*.
- **Block Timebox:** under **Properties** set **Enabled for users to sign in?** to **No**, or delete the enterprise app. Timebox's stored tokens then stop working and users are asked to connect again.

## 3. Connect a calendar (each user, once)

1. In Timebox, set the time zone first: **Settings → Timebox → Time zone** (default Europe/Amsterdam). Appointments are shown in this time zone.
2. Go to **Settings → Connected calendars** (*Gekoppelde agenda's*) and click **Connect Outlook calendar** (*Outlook-agenda koppelen*).
3. Microsoft asks which account to use. Sign in with the Hotmail/Outlook.com address or the work account, with its password and its two-step verification if that's on. A work account may go through the organisation's own sign-in page.
4. Microsoft shows the permissions Timebox asks for. Click **Accept**. During development the app is shown as *unverified*; that is expected (see 1.6).
   - If the organisation's administrator already allowed Timebox (part 2), work accounts skip this step.
   - If Microsoft says **Need admin approval**, the organisation hasn't allowed Timebox yet: ask its IT department to follow part 2, or use **Request approval** when it is offered.
5. Timebox comes back to the settings page with *Your Outlook calendar is connected.* and shows the connected account.
6. Open **Calendar**: after a moment the appointments from the account's default calendar appear in blue-grey next to the time boxes.

Check it works by dragging an appointment you created yourself to another time, and looking at Outlook ([outlook.live.com/calendar](https://outlook.live.com/calendar) for personal accounts, [outlook.office.com/calendar](https://outlook.office.com/calendar) for work accounts): it should have moved there too.

## 4. Disconnecting

- In Timebox: **Settings → Connected calendars → Disconnect**. This deletes Timebox's stored tokens; nothing changes in Outlook.
- To also withdraw Timebox's access at Microsoft:
  - **Personal account:** [account.microsoft.com](https://account.microsoft.com) → **Privacy** → *Apps and services that can access your data*, and remove Timebox.
  - **Work account:** [myapps.microsoft.com](https://myapps.microsoft.com), open Timebox's **⋯** menu → *Manage your application* → *Revoke permissions*. Access an administrator granted for the whole organisation can only be removed by an administrator (2.1).

  Timebox then asks the user to connect again.

## Troubleshooting

| What you see | Cause and fix |
|---|---|
| Settings page says connecting is not set up | `MICROSOFT_CLIENT_ID` or `MICROSOFT_CLIENT_SECRET` is empty, or the container still has the old `.env`: see 1.5. |
| Microsoft: *AADSTS50011: The redirect URI … does not match* | The redirect URI in the app registration differs from `MICROSOFT_REDIRECT_URI` (check `http`/`https`, port and trailing slash). |
| Microsoft: *unauthorized_client: The client does not exist or is not enabled for consumers* | A personal account, but the app doesn't accept personal accounts, or `MICROSOFT_TENANT` is `organizations` or a tenant ID. Set the supported account types as in part 0 (**Authentication → Supported account types**). If this was changed after registering, also check that the manifest has `"requestedAccessTokenVersion": 2`. |
| Microsoft: *Need admin approval*, or *AADSTS65001* / *AADSTS90094* / *AADSTS90095*; Timebox: *Your organisation has to allow Timebox first*, with a link for the IT administrator | The organisation doesn't let users consent to Timebox: the user sends that link to its administrator, who follows part 2. |
| Microsoft: *AADSTS50020: User account … from identity provider … does not exist in tenant* | A single-tenant app, and the account belongs to another organisation (or is a personal account). Only accounts of the app's own organisation can connect. |
| Microsoft: *AADSTS50105: … is not assigned to a role for the application* | The organisation set *Assignment required* (2.1) and this user isn't assigned: ask the administrator. |
| Microsoft: *AADSTS53003: Access has been blocked by Conditional Access policies* | An organisation policy blocks the sign-in (e.g. from an unmanaged device or outside the office): ask the administrator. |
| Microsoft: *AADSTS7000215: Invalid client secret* | The secret's *Secret ID* was used instead of its *Value*, or the secret expired: create a new one (1.4). |
| Timebox: *Your Outlook calendar was not connected. If you asked your administrator for approval, …* | The user declined at Microsoft, or sent the administrator a request for approval: connect again once it has been given. |
| Timebox: *Connecting your Outlook calendar was cancelled.* | The user cancelled at Microsoft. |
| *Timebox needs access to your calendar* after connecting | The calendar permission was not granted. Connect again and accept all permissions. |
| Calendar says *Connect Outlook again* | The refresh token was withdrawn or expired, e.g. password changed, access removed, a Conditional Access policy requires a new sign-in, or not used for 90 days. Click it and sign in again. |
| Timebox shows an error instead of the appointments for a work account | The mailbox isn't in Exchange Online (see Limitations), or the account has no Exchange licence. |
| Appointments are an hour off | The time zone in **Settings → Timebox** doesn't match the user's. |

## Limitations

- **Only Exchange Online.** Timebox talks to Microsoft Graph, which reaches mailboxes in Microsoft 365 / Exchange Online and personal Outlook.com accounts. Mailboxes on an on-premises **Exchange Server** (including hybrid set-ups where the mailbox is still on-premises) can't be connected.
- **Only Microsoft's global cloud.** The national clouds (Microsoft 365 GCC High and DoD for the US government, and Microsoft 365 operated by 21Vianet in China) use other sign-in and Graph addresses, which Timebox doesn't support.
- **One app registration per installation.** All organisations using one Timebox installation connect through the same app. An organisation that requires its own app registration needs its own Timebox installation with a single-tenant app (part 0).
- **One calendar per user.** Only the account's **default calendar** is shown, not other calendars, shared calendars or shared mailboxes. Each Timebox user can connect one Microsoft account.

## Notes

- Appointments are fetched from Microsoft when the calendar opens, when it moves to other days, on the refresh button and every 5 minutes; Timebox doesn't store them.
- Appointments you organised can be moved; meetings organised by someone else can only be declined, and the organiser is told. All-day appointments are shown but can only be changed in Outlook.
- Timebox's stored tokens are encrypted in its database. They give access to the connected user's calendar only, and only for the permissions in 1.3.
