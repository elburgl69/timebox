# Timebox

*Nederlands: [LEESMIJ.md](LEESMIJ.md)*

Timebox helps you turn the things you need to focus on into blocks of time in your calendar. You can use it on your own, with a group, or with your whole organisation.

![The Timebox calendar: a week of time boxes, with the month calendar and the focus item list in the side panel](documentation/screenshots/calendar.png)

- **Focus items** are what you want to get done: a project, a decision, a task you delegate.
- **Time boxes** are the slots in your calendar where you actually work on them. You make one by dragging a focus item onto the calendar.
- **Your Outlook appointments** can appear next to your time boxes, so you see all your commitments in one place.

Timebox is available in Dutch and English. You switch languages with the flag in the header, or on a phone in your user menu.

---

## Timeboxing for managers

### What timeboxing is

Timeboxing means you give a piece of work a fixed slot in your calendar, with a start and an end. You don't keep a list and hope there's time. You decide in advance *when* you'll work on something and *for how long*. When the box ends, you stop or you consciously plan another one.

### Why it matters for managers

Managers face more demands than any calendar can hold. Without a plan, the day fills itself with meetings, messages and other people's priorities. Timeboxing helps in several ways:

- **Your priorities become visible.** A list of fifty open items says nothing about what you'll actually do this week. A calendar with ten time boxes does. If something matters but has no time box, that's a decision too, and now you can see it.
- **It forces honest trade-offs.** A week has a fixed number of hours. When a new request comes in, you have to move or drop something to make room for it. That makes saying "not this week" easier, and it gives you a concrete answer when someone asks what you're working on.
- **It protects time to think.** Strategy, budgets, hiring and preparing difficult conversations need longer stretches without interruption. A time box blocks that time before meetings can take it.
- **It limits the scope of work.** Work tends to fill the time available to it. A box of 90 minutes for a budget draft sets an expectation: produce a good first version, not a perfect one.
- **It reduces switching.** When you batch similar work, like one-on-ones or reviewing applications, into one box, you spend less energy switching between kinds of work.
- **It makes delegating explicit.** A focus item you give to a team member is no longer on your plate, and you can still see who has it.

### A weekly routine that works

1. **Plan the week (30 minutes, Friday afternoon or Monday morning).** Go through your focus items. Close what's done, put on hold what's waiting, and delegate what someone else should do.
2. **Box the important work first.** Before the week fills up, put your two or three most important focus items in the calendar, ideally in the hours when you think best.
3. **Box recurring management work.** One-on-ones, reviewing and approving, and keeping up with the team get their own boxes, so they don't spread across the whole day.
4. **Leave slack.** Don't fill every hour. Unplanned things will happen, and a calendar with no free space breaks at the first escalation.
5. **Review daily (5 minutes).** Was a box enough? Write a line in the focus item's log about what you got done. Move what didn't fit to a new slot right away, instead of leaving it as a vague "later".
6. **Keep boxes realistic.** 60 to 90 minutes is a good length for focused work. Split larger items into sub items and box those separately.

Timebox is built around this routine. The sections below show how.

---

## Using Timebox

### The calendar

The calendar is the home page: the **Timebox** logo in the header always brings you back to it.

- It shows 1 to 7 consecutive days. You set the number of days under Settings → Timebox. A smaller screen shows fewer: a phone 1 day, a tablet at most 3.
- Hours outside your work day, and days that aren't work days, are greyed out. You can still plan in them.
- **Moving through time:**
  - pick a day in the month calendar in the side panel;
  - use the arrows and **Today** in the toolbar;
  - or scroll sideways or swipe over the calendar to move day by day.
- **Making a time box:** drag a focus item from the side panel onto the calendar. On a phone or tablet the side panel slides over the calendar, and steps aside as soon as you drag a focus item out of it. You can also select a block of free time to create a new focus item with a time box for that block.
- **Changing a time box:**
  - drag it to move it, or pull its bottom edge to make it longer or shorter;
  - double-click it (on a phone or tablet: tap it) to edit its focus item or to delete the time box.

#### How long a dropped time box lasts

When you drop a focus item on the calendar:

- It gets your **maximum time box length**, 90 minutes unless you set another length.
- It ends earlier if another time box or Outlook appointment starts before then, so it never overlaps.
- With **Use available time** turned on, it also ends no later than the end of your work day.
- You can't drop a focus item on time that's already taken.

After dropping, you can still resize or move the time box freely, also past the end of the work day or over another appointment. The limits only apply when you plan it.

#### Your calendar settings

Under **Settings → Timebox** you decide how your calendar looks and behaves:

- **Calendar interval:** the height of one row in the calendar, for instance 15 or 30 minutes.
- **Maximum time box length** and **Use available time:** how long a dropped time box lasts (see above).
- **Days shown:** 1 to 7.
- **Work day starts at** and **ends at**, and your **work days.** The calendar always shows every day; the rest is greyed out.
- **Time zone:** your Outlook appointments are shown in it, and it decides which day is today.
- **Reserve time for updating the log** and **Time for updating the log:** when the alarm of a started time box goes (see [the log](#the-log-recording-progress)).
- **Alarms on this device:** whether this device gets alarms, with a button to send a test alarm.

New users start with the defaults the application administrator has set.

![Timebox settings: calendar interval, maximum time box length, use available time, reserve time for updating the log, days shown, work day, work days, time zone and alarms on this device](documentation/screenshots/timebox-settings.png)

### Focus items

Focus items appear as a tree in the side panel, below the month calendar. You see the focus items you created and the ones assigned to you.

A focus item has a **title**, a **description**, a **status**, a **due date**, the person it's **assigned to**, and optionally a **parent focus item**. Double-click an item in the list to edit it.

- **Sub items:** break a large focus item into smaller steps. For example, "Q1 planning" can have "Draft budget proposal" and "Review team goals" as sub items.
- **Ordering:** drag an item within the list. Drop it between two items to move it there, or onto an item to make it a sub item. Sub items move along with their parent.
- **Status:** a focus item is *Open*, *On hold*, *Awaiting external input* or *Closed*. Ticking the checkbox closes it. Closed items are struck through and can't be dragged onto the calendar. Unticking opens it again.
- **Due date:** shown below the title in the list.
- **Menu:** right-click an item (or long-press it, or click its ⋮ button) for *Add sub item*, *Edit*, *Move up a level* and *Delete*.
- **Deleting:** only the person who created a focus item can delete it. Its sub items and the time boxes planned for them are deleted with it.
- **Adding:** the **+** next to the "Focus items" heading creates a new focus item. In the dialog, *Save and add another* keeps the parent and assignee, so you can quickly add several sub items in a row.

![The menu of a focus item: add sub item, edit, move up a level, delete](documentation/screenshots/focus-item-menu.png)

### The log: recording progress

Every focus item has a log. It shows what was done and when, and it stays with the focus item. Double-click a focus item or one of its time boxes, and open the **Log** tab next to the **Focus item** tab. A time box that has started, or is already over, opens on the Log tab straight away.

- **Writing an entry:** the form is ready to use.
  - The moment is now.
  - The text starts with "Just spent 1 hour 30 minutes on:", using the length of the time box you opened, or of your most recent time box for the item. After you started work on a time box, it uses the time since you started.
  - Finish the sentence and click **Add to log**.
- **History:** previous entries are listed below the form, newest first, with who wrote them and when.
- **Delegated work:** only the person a focus item is assigned to writes in its log. If you delegated it, the Log tab shows you the history, so you can follow progress without asking for updates.

![The Log tab of a focus item: a new entry with the default text, above the earlier entries](documentation/screenshots/focus-item-log.png)

**Starting work and the alarm.** From 15 minutes before a time box begins until it ends, it shows a ▶ button in its bottom right corner. Click it when you start working on it:

- The start goes into the focus item's log.
- Timebox sets an alarm for when the time box ends. With **Reserve time for updating the log** on (Settings → Timebox, on by default), the alarm goes 5 minutes earlier, or as many minutes as you set under **Time for updating the log**, so you can write in the log within the time box.
- The first time, your browser asks whether Timebox may show notifications. Allow it: the alarm then appears as a notification from your operating system, also when Timebox is in the background, or closed if you installed it as an app.
- When the alarm goes, the focus item's log opens, with the time you worked filled in, so you can note what you got done. If Timebox isn't open, click the notification.
- Finished early? Click ■ on the running time box. The stop goes into the log, the alarm is cancelled, and the log opens.
- Moving or resizing a started time box moves its alarm with it.
- After the alarm, a ✓ in the corner shows you worked on the time box.

Under Settings → Timebox, **Alarms on this device** says whether this device gets alarms, and **Send a test alarm** shows how one looks. Check that your device's Do Not Disturb or Focus mode lets them through.

### Delegating

You can assign a focus item to yourself or to anyone who shares a group or organisation with you.

- The list shows the assignee's name under items you've delegated, marked *Awaiting acceptance* until they accept it.
- The assignee finds it under the badge next to the envelope in the header (on the calendar the popup opens by itself) and **accepts** or **declines** it. Accepting puts it in their own list, where they can plan it. Declining, with an optional reason, gives it back to you.
- Later they can still give an accepted item back, with **Give back** in its menu. The time boxes they planned for it are then deleted.
- If you assign the item to someone else later, the time boxes the previous assignee planned for it are deleted as well. Your own time boxes for it stay.
- An item that comes back to you is marked *Declined by* with their name, and the reason is in its **Log** tab. The mark goes once you assign it again or close it.
- Only the assignee can plan the item in their own calendar. You keep it in your list, so you can keep track of it, and you can follow their progress in the focus item's **Log** tab.

![Editing a focus item that is assigned to a team member](documentation/screenshots/focus-item-dialog.png)

### Outlook appointments

Under **Settings → Connected calendars** you can connect a Microsoft 365, Exchange Online or Outlook.com account.

- The calendar then shows the appointments from that account's default calendar next to your time boxes.
- Drag an appointment to move it in Outlook, if you organised it. Deleting a meeting someone else organised declines it.
- Appointments are read live from Outlook. Timebox doesn't store them. The calendar fetches them again every 5 minutes, and the refresh button in the toolbar fetches them at once.
- When Microsoft asks you to sign in again, the toolbar shows **Connect Outlook again**. Without a connected account, **Show Outlook appointments** in the toolbar takes you to the settings page.
- Some organisations require their IT administrator to approve Timebox first. Timebox then shows a link you can pass on to them. For more, see the [system administrator guide](documentation/system-administrator-guide.md#9-outlook-calendars-microsoft-365-and-outlookcom).

### Timebox as an app

You can install Timebox as an app on your phone, tablet or computer. It then opens from your home screen, dock or start menu in a window of its own, without the browser around it.

- **Chrome or Edge** (Android, Windows, macOS, Linux): choose **Install app** in your user menu (top right), or use the install button in the address bar.
- **iPhone and iPad:** in Safari, open the Share menu and choose **Add to Home Screen**. **Install app** in your user menu shows how.
- **Mac with Safari:** choose **File → Add to Dock**.

When a new version of Timebox is available, it asks whether to reload.

**Alarms** for started time boxes come as notifications from your operating system, once you allow them. On an iPhone or iPad they only arrive when Timebox is on your Home Screen (iOS 16.4 or later). On a computer the browser has to be running, but Timebox doesn't have to be open.

**On a phone** Timebox shows one day at a time, and the side panel with the month calendar and your focus items slides over the calendar. Tap a time box to open its focus item, which then fills the screen. Light or dark follows your device, or your choice under Settings → Appearance.

<p>
  <img src="documentation/screenshots/phone-calendar.png" width="190" alt="The calendar on a phone: one day with two time boxes">
  <img src="documentation/screenshots/phone-side-panel.png" width="190" alt="The side panel on a phone: the month calendar and the focus item list">
  <img src="documentation/screenshots/phone-focus-item.png" width="190" alt="A focus item opened with a tap on its time box, filling the screen">
  <img src="documentation/screenshots/phone-dark-mode.png" width="190" alt="The calendar on a phone in dark mode">
</p>

**Without a connection** you can still read your calendar. Timebox keeps the calendar you opened recently on your device, with its time boxes, Outlook appointments and focus items, for up to 14 days. A chip at the top then says **Offline**, or **Not up to date** when the server can't be reached, and how old the data is, and nothing can be changed. When the connection is back, the calendar fetches its days again by itself. A focus item's log and the focus items delegated to you need a connection, and other pages say you're offline.

**Log out on a shared device.** Logging out removes the kept calendar from the device. It is also removed as soon as Timebox sees that someone else is logged in or that your session has ended, but until then anyone using the device without a connection could read it.

---

## Teams: organisations and groups

### Organisations

An organisation is your company or department in Timebox. A person can belong to more than one, like a consultant who works for several clients. Their profile lists their organisations, and they can leave one there.

**Administrators.** Organisation administrators see an extra **User admin** tab. An administrator is also an ordinary user with their own calendar and focus items. Someone who administers several organisations picks one at the top of the page. On the User admin page they can:

- **invite people by email.** The invitee gets a link, chooses a name and password if they're new, or accepts with their existing account. Members of other organisations can be invited too. Invitations expire after a set number of days and can be resent or revoked. Inviting an address again replaces its earlier invitation, so nobody holds two seats.
- **make members administrator**, and decide for each member whether they **may create groups** and whether they **may invite outsiders**, people from outside the organisation, to groups;
- **remove members.** Their account stays; they just leave the organisation.

**Seats.** An organisation can have a seat limit. Members and open invitations both count towards it.

**Always an administrator.** The last administrator can't be removed, demoted or leave, and can't delete their account while others are still members. Deleting your account gives the focus items others delegated to you back to them. What you wrote in the logs of their focus items stays, under *Deleted user*.

![User admin: the members of an organisation with their roles, the seats used, and an open invitation](documentation/screenshots/user-admin.png)

Under **Organisation settings** administrators can:

- change the organisation's name;
- decide whether new members may create groups;
- decide whether new members may invite people from outside the organisation to groups.

These two are only starting values: in User admin, administrators change them for each member.

**On a shared server.** Someone who signs up with the organisation membership gets an organisation straight away. The server's application administrator can also set one up, under Settings → **Organisations**: they enter its name, its number of seats and the email address of its first administrator, who gets an invitation. That page lists every organisation with its seats and administrators. There the application administrator renames an organisation, changes its seats or invites another administrator, but they don't see the members.

### Groups

Groups are for teams that cut across an organisation, like a project team or a working group. They can also include people outside it, or have no organisation behind them at all, like a family or a club.

- **Membership:** you can be in any number of groups, and you only see the groups you're in. Members of a group can assign focus items to each other.
- **Creating:** anyone without an organisation can create groups. In an organisation, its administrators can, and the members it allows. Someone in several organisations needs each of them to allow it.
- **Administrators:** whoever creates a group becomes its administrator. A group can have several administrators. They rename or delete the group, invite people by email, make members administrator and remove them.
- **Joining:** people join only by accepting an emailed invitation. Someone without an account creates one through the link. Pending invitations also show up under the envelope icon in the header.
- **People from outside:** if your organisation doesn't let you invite outsiders, you can only invite its own members to a group. If you're in several organisations, that applies to each one that restricts you.

For example, a project group with a freelancer:

1. Anna works at Acme. In User admin, Acme's administrator has switched on **May create groups** and **May invite outsiders** for her.
2. Under **Groups** she creates the group "Website relaunch" and invites her colleague Bram and the freelancer Carla by email.
3. Bram already has an account, so he accepts from the link or from the envelope icon. Carla doesn't: through the link she chooses a name and password and joins as a personal user.
4. Carla sees this group, but nothing else of Acme. Anna can now assign focus items to her, which Carla accepts or declines.

Without **May invite outsiders**, Timebox would refuse Carla's address, because Acme only lets Anna invite its own members.

![A group with its members, administrators and an open invitation](documentation/screenshots/group.png)

### How the pieces fit together for a manager

| You want to... | Use |
| --- | --- |
| Plan your own week | Your focus items and the calendar |
| Hand work to a team member | Assign the focus item to them |
| Follow progress on delegated work | The focus item's Log tab |
| Organise a project team | A group, with the team as members |
| Manage who works in Timebox at your company | User admin (organisation administrator) |
| Set up organisations on a shared server | Settings → Organisations (application administrator) |
| See meetings next to your plan | Connect Outlook under Settings → Connected calendars |

---

## Account and security

- **Sign-up:** you choose a membership model when you sign up: personal, group or organisation. Online payment isn't connected yet.
- **Settings:**
  - **Profile:** your name, email and optional personal details, the organisations you're in (you can leave one there), and deleting your account.
  - **Timebox:** your calendar and alarm settings (see [Your calendar settings](#your-calendar-settings)).
  - **Connected calendars:** your Outlook account.
  - **Security:** your password, two-factor authentication with an authenticator app, and passkeys.
  - **Appearance:** light, dark or follow the system.
- **Language:** Timebox remembers the language you pick, also on your next visit from another device.
- **Deleting your account:** focus items others delegated to you go back to them, other people's items under yours move to the top level of their list, and what you wrote in their logs stays, under *Deleted user*. The last administrator of an organisation or group with other members has to hand over first.
- **Application administrators:** this role is separate from organisation administrators. On Settings → **Application** they make two-factor authentication mandatory, open or close public registration, set how many days invitations are valid, the seats of new organisations, and the defaults for new users. On Settings → **Organisations** they set up the organisations on the server.

---

## For developers

Timebox is a Laravel 13 application with Inertia, Vue 3 and Quasar 2, and FullCalendar for the calendar. It runs in Docker through Laravel Sail with MariaDB.

```bash
vendor/bin/sail up -d                       # start the containers
vendor/bin/sail artisan migrate:fresh --seed # a fresh database with one administrator
vendor/bin/sail composer run dev            # Vite and the other dev servers
```

The app then runs at <http://localhost:8000>. The seeded account is `leo@example.com` with the password `password`.

- **Checks:** `vendor/bin/sail composer ci:check` runs everything CI runs: ESLint, Prettier, vue-tsc, Pint, PHPStan, the Pest tests and the browser tests.
- **Browser tests:** `vendor/bin/sail composer test:browser` builds the frontend and runs the tests in `tests/Browser` in Chromium, with Pest's browser plugin and Playwright. Install Chromium once with `vendor/bin/sail npx playwright install chromium`. `vendor/bin/sail artisan test` leaves them out.
- **Trying the app (PWA):** only a production build has the service worker. Stop `composer run dev`, run `vendor/bin/sail npm run build` (or `npm run build:watch`, which rebuilds on every change), and open <http://localhost:8000> in Chrome. DevTools → Application shows the manifest, the service worker and its caches (`timebox-calendar-v1` holds the calendar kept for offline use); Network → Offline shows that calendar read-only, and the offline page for other pages. Start the dev server again when you're done. After changing `public/favicon.svg`, regenerate the icons with `vendor/bin/sail npm run generate-pwa-assets`.
- **Conventions and architecture:** see [CLAUDE.md](CLAUDE.md). It also explains how to set up the Microsoft app for the Outlook connection.
- **Functional specification:** in [documentation/requirements/](documentation/requirements/), mostly in Dutch.

### Running Timebox in production

**With Docker** there are ready-made images, on Alpine Linux or Ubuntu, with MariaDB next to them through Docker Compose or inside the image for a quick trial. They take care of the web server, the scheduler, the keys and the database migrations, and create the application administrator from environment variables. See [docker/README.md](docker/README.md) for a quick start, and the [system administrator guide](documentation/system-administrator-guide.md) for the whole procedure: what to fill in, HTTPS, Outlook, backups and updates.

Without Docker, Timebox doesn't depend on a particular host. Whichever you choose, it needs:

- **HTTPS.** Installing the app, its service worker and passkeys only work over HTTPS. Set `APP_URL` to the `https://` address and keep `FORCE_HTTPS` on (the default in production). Behind a proxy or load balancer that handles TLS, set `TRUSTED_PROXIES`.
- **The web server's document root** set to `public/`. Laravel itself serves the app's service worker and manifest, so no other web server configuration is needed.
- **Mail settings** (`MAIL_*`) for invitations and password resets, and `SOURCE_CODE_URL` (see [License](#license)).
- **Keys for alarms** (web push): run `php artisan webpush:vapid` once, which puts `VAPID_PUBLIC_KEY` and `VAPID_PRIVATE_KEY` in `.env`. The keys in `.env.example` are public examples for local development: never use them on a real installation. Keep them secret and don't change them: devices subscribed with the old key stop getting alarms. Without them, the alarm of a started time box only goes while Timebox is open.
- **The scheduler**, which sends the alarms: run `php artisan schedule:run` every minute, for instance from cron:

  ```
  * * * * * cd /path/to/timebox && php artisan schedule:run >> /dev/null 2>&1
  ```
- **These steps for each new version**, with the production `.env` in place (the build reads `APP_NAME` for the app's name):

  ```bash
  composer install --no-dev --optimize-autoloader
  npm ci && npm run build
  php artisan migrate --force
  php artisan optimize
  ```

- **Caching:** files under `/build/assets/` may be cached for as long as you like, because their names change with their contents. Don't let a CDN or proxy cache `/sw.js` or `/manifest.webmanifest`: Timebox sends them with `Cache-Control: no-cache`, so browsers notice a new version.

Timebox sends its alarms from the scheduler, not from a queue, so it needs no queue worker.

---

## License

Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic).

Timebox is free software: you can redistribute it and/or modify it under the terms of the [GNU Affero General Public License](LICENSE), version 3 or (at your option) any later version. Because it is the *Affero* GPL, anyone who runs a modified version of Timebox as a service for others must also offer those users its source code.

**Running Timebox for others?** Set `SOURCE_CODE_URL` in `.env` to where your version's source code can be found, for example your repository. Timebox then shows a "Source code" link in the user menu, on the login pages and on the welcome page. That's how users of a modified version get its source, as the AGPL requires. Without an address the link is hidden.

Timebox is distributed without any warranty. Parts of it come from the MIT-licensed Laravel skeleton and Laravel Vue starter kit; see [NOTICE.md](NOTICE.md).
