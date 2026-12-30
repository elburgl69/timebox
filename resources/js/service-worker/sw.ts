/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * Timebox's service worker, which makes it an installable app (PWA). Vite builds it into public/build/sw.js, with
 * the list of files to precache in place of `self.__WB_MANIFEST`, and Laravel serves it at /sw.js (PwaController),
 * so it controls every page of the site. The app registers it in usePwa().
 *
 * It precaches the built JavaScript, CSS and fonts, the offline page and the icons, and serves those from the
 * cache. Pages come from the network: Laravel renders each one with the user's own data, so there is no cached app
 * shell (no `navigateFallback`). The calendar is the exception: the last answers for it are kept, so it can be
 * read offline (calendarCache.ts). When the network fails, any other page shows the offline page.
 */
import { CacheableResponsePlugin } from 'workbox-cacheable-response';
import { clientsClaim } from 'workbox-core';
import { ExpirationPlugin } from 'workbox-expiration';
import {
    cleanupOutdatedCaches,
    matchPrecache,
    precacheAndRoute,
} from 'workbox-precaching';
import { NavigationRoute, registerRoute } from 'workbox-routing';
import { NetworkFirst, NetworkOnly } from 'workbox-strategies';
import {
    CALENDAR_CACHE,
    CALENDAR_PATH,
    COPY_HEADER,
    COPY_META,
    calendarCacheKey,
} from './calendarCache';

declare let self: ServiceWorkerGlobalScope;

precacheAndRoute(self.__WB_MANIFEST);
cleanupOutdatedCaches();

// A new version waits until the user chooses Reload: updateServiceWorker() in usePwa() sends this message.
self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        void self.skipWaiting();
    }
});

clientsClaim();

// The browser starts loading a page while this worker starts up, instead of after it. A new version starts without
// the calendar kept by the version before it, whose pages refer to that version's files.
self.addEventListener('activate', (event) => {
    event.waitUntil(
        Promise.all([
            self.registration.navigationPreload?.enable(),
            caches.delete(CALENDAR_CACHE),
        ]),
    );
});

/** The page that says the user is offline, for a page the network can't bring. */
async function offlinePage(): Promise<Response> {
    return (await matchPrecache('/offline')) ?? Response.error();
}

/**
 * Mark an answer from the calendar cache as a copy, so the app shows it as one and doesn't offer changes
 * (useOffline()): with a header on an Inertia answer, and with a meta tag in a page, whose headers it can't read.
 */
async function markAsCopy(cached: Response): Promise<Response> {
    const headers = new Headers(cached.headers);
    const init = {
        status: cached.status,
        statusText: cached.statusText,
        headers,
    };

    headers.set(COPY_HEADER, 'true');

    if (!headers.get('Content-Type')?.startsWith('text/html')) {
        return new Response(cached.body, init);
    }

    // The page changes length.
    headers.delete('Content-Length');

    return new Response(
        (await cached.text()).replace(
            '<head>',
            `<head><meta name="${COPY_META}" content="true">`,
        ),
        init,
    );
}

/**
 * The calendar stays readable offline. Its page and its Inertia visits come from the network, and each answer is
 * kept for the next time the network fails: then the answer kept last for the same request takes its place, marked
 * as a copy. Without one, the page shows the offline page and a visit fails, which the app reports.
 *
 * There is no time-out: a slow server, or a slow Outlook behind the deferred appointments, is waited for rather
 * than replaced by an older copy. The app empties the cache when the user logs out (useOffline()).
 */
registerRoute(
    ({ request, url }) =>
        request.method === 'GET' &&
        url.origin === self.location.origin &&
        url.pathname === CALENDAR_PATH,
    new NetworkFirst({
        cacheName: CALENDAR_CACHE,
        // The key tells the variants of an answer apart (calendarCacheKey()), so Inertia's Vary header doesn't apply.
        matchOptions: { ignoreVary: true },
        plugins: [
            {
                cacheKeyWillBeUsed: async ({ request }) =>
                    calendarCacheKey(request),
            },
            // Only the calendar itself: not an error, Inertia's 409 for a new version, or the login page a redirect
            // led to after the session ended.
            new CacheableResponsePlugin({ statuses: [200] }),
            {
                cacheWillUpdate: async ({ response }) =>
                    response.redirected ? null : response,
            },
            new ExpirationPlugin({
                maxEntries: 50,
                maxAgeSeconds: 14 * 24 * 60 * 60,
                purgeOnQuotaError: true,
            }),
            {
                cachedResponseWillBeUsed: async ({ cachedResponse }) =>
                    cachedResponse ? markAsCopy(cachedResponse) : null,
            },
            {
                handlerDidError: async ({ request }) =>
                    request.headers.get('X-Inertia') === 'true'
                        ? Response.error()
                        : offlinePage(),
            },
        ],
    }),
);

// A page can refer to files of a newer version that is installed, but waits for the user's Reload (usePwa()): its
// precache already holds them, under their own addresses.
registerRoute(
    ({ url }) =>
        url.origin === self.location.origin &&
        url.pathname.startsWith('/build/assets/'),
    async ({ request }) => (await caches.match(request)) ?? fetch(request),
);

registerRoute(
    new NavigationRoute(
        new NetworkOnly({
            plugins: [{ handlerDidError: offlinePage }],
        }),
    ),
);

/** What the server puts in an alarm (App\Notifications\TimeboxAlarm, TestAlarm): WebPushMessage::toArray(). */
type PushPayload = {
    title?: string;
    body?: string;
    icon?: string;
    tag?: string;
    requireInteraction?: boolean;
    data?: { url?: string; timeboxItemId?: number; focusItemId?: number };
};

/** The open Timebox windows, the focused one first. */
async function timeboxWindows(): Promise<WindowClient[]> {
    const windows = await self.clients.matchAll({
        type: 'window',
        includeUncontrolled: true,
    });

    return windows
        .filter((client) => new URL(client.url).origin === self.location.origin)
        .sort(
            (first, second) => Number(second.focused) - Number(first.focused),
        );
}

// The alarm of a started time box: the operating system shows it, also when no Timebox window is open. Open windows
// hear of it too, so the one showing the calendar opens the log.
self.addEventListener('push', (event) => {
    const payload = (event.data?.json() ?? {}) as PushPayload;

    event.waitUntil(
        Promise.all([
            self.registration.showNotification(payload.title ?? 'Timebox', {
                body: payload.body,
                icon: payload.icon,
                badge: '/pwa-64x64.png',
                tag: payload.tag,
                requireInteraction: payload.requireInteraction ?? false,
                data: payload.data,
            }),
            timeboxWindows().then((windows) =>
                windows.forEach((client) =>
                    client.postMessage({
                        type: 'TIMEBOX_ALARM',
                        data: payload.data,
                    }),
                ),
            ),
        ]),
    );
});

// Clicking the alarm opens the focus item's log: in an open Timebox window, or in a new one at the alarm's address.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const data = (event.notification.data ?? {}) as PushPayload['data'];
    const url = data?.url ?? '/calendar';

    event.waitUntil(
        timeboxWindows().then(async (windows) => {
            const [window] = windows;

            if (!window) {
                await self.clients.openWindow(url);

                return;
            }

            await window.focus();

            if (data?.timeboxItemId) {
                window.postMessage({ type: 'OPEN_TIMEBOX_LOG', data });
            } else {
                await window.navigate(url);
            }
        }),
    );
});
