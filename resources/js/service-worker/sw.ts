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
 * the list of files to precache in place of `self.__WB_MANIFEST`, and Laravel serves it at /sw.js
 * (ServiceWorkerController), so it controls every page of the site. The app registers it in usePwa().
 *
 * It precaches the built JavaScript, CSS and fonts, the offline page and the icons, and serves those from the
 * cache. Pages always come from the network: Laravel renders each one with the user's own data, so there is no
 * cached app shell (no `navigateFallback`). Only when the network fails does a page show the offline page.
 */
import { clientsClaim } from 'workbox-core';
import {
    cleanupOutdatedCaches,
    matchPrecache,
    precacheAndRoute,
} from 'workbox-precaching';
import { NavigationRoute, registerRoute } from 'workbox-routing';
import { NetworkOnly } from 'workbox-strategies';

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

// The browser starts loading a page while this worker starts up, instead of after it.
self.addEventListener('activate', (event) => {
    event.waitUntil(
        self.registration.navigationPreload?.enable() ?? Promise.resolve(),
    );
});

registerRoute(
    new NavigationRoute(
        new NetworkOnly({
            plugins: [
                {
                    handlerDidError: async () =>
                        (await matchPrecache('/offline')) ?? Response.error(),
                },
            ],
        }),
    ),
);
