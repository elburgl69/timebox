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

import type { Page, SharedPageProps } from '@inertiajs/core';
import { http, router } from '@inertiajs/vue3';
import { AppNetwork, AppVisibility } from 'quasar';
import type { ComputedRef, Ref } from 'vue';
import { computed, readonly, ref, watch } from 'vue';
import {
    CALENDAR_CACHE,
    COPY_HEADER,
    COPY_META,
} from '@/service-worker/calendarCache';

/** A page as the server sends it, with the props every page shares (HandleInertiaRequests). */
type AppPage = Page<SharedPageProps>;

/** How long the app can be in the background before it fetches its page again when it comes back. */
const REFRESH_AFTER_BACKGROUND = 5 * 60 * 1000;

/** Where the app remembers whose calendar the service worker keeps: a user's id, or '' for nobody. */
const KEPT_FOR_KEY = 'offline-calendar-kept-for';

/** The `generatedAt` of the answers the service worker gave from its cache: copies, not the server's own answers. */
const copies = new Set<string>();

/** Whether the page shows a copy from the service worker's cache: offline, or while the server can't be reached. */
const showsCopy = ref(false);

/** Set while the app fetches the whole page again itself, so that answer doesn't start another fetch. */
let isRefreshing = false;

/** Set until the first page has arrived: the service worker marks a page from its cache with a meta tag. */
let isFirstPage = true;

/**
 * Empty the service worker's cache of the calendar, so the calendar can no longer be read offline on this device.
 * Logging out calls this first, which also works offline.
 */
export async function clearOfflineCalendar(): Promise<void> {
    if ('caches' in window) {
        await caches.delete(CALENDAR_CACHE);
    }
}

/** Fetch all of the page's props again, from the server. */
function refreshPage(): void {
    isRefreshing = true;
    router.reload({
        onFinish: () => {
            isRefreshing = false;
        },
    });
}

/**
 * Keep the calendar only for the user it belongs to: empty the cache when a page arrives for someone else, or for
 * nobody, after logging out or when the session has ended. The next person on the device can't read it then.
 */
function forgetOtherUsers(page: AppPage): void {
    const userId = page.props.auth.user ? String(page.props.auth.user.id) : '';
    let keptFor: string | null = null;

    try {
        keptFor = localStorage.getItem(KEPT_FOR_KEY);
        localStorage.setItem(KEPT_FOR_KEY, userId);
    } catch {
        // Without storage, nothing tells whose calendar is kept, so it is emptied below for every page.
    }

    if (keptFor !== userId) {
        void clearOfflineCalendar();
    }
}

/** Follow a page that arrived: whose it is, and whether it is a copy. */
function pageArrived(page: AppPage): void {
    const generatedAt = page.props.generatedAt;

    if (isFirstPage) {
        isFirstPage = false;

        if (document.querySelector(`meta[name="${COPY_META}"]`)) {
            copies.add(generatedAt);
        }
    }

    forgetOtherUsers(page);

    const wasCopy = showsCopy.value;

    showsCopy.value = copies.has(generatedAt);

    // The server answered for part of a copy, such as the Outlook appointments: fetch the rest of the page too.
    if (wasCopy && !showsCopy.value && !isRefreshing) {
        refreshPage();
    }
}

/**
 * Follow the network and the pages that arrive: whether a page shows a copy the service worker kept for offline use
 * (resources/js/service-worker), and whose calendar it keeps. Fetch the page again when the network is back, or when
 * the app comes back from the background after five minutes or more. app.ts calls this once.
 */
export function initializeOffline(): void {
    http.onResponse((response) => {
        if (response.headers[COPY_HEADER.toLowerCase()] === 'true') {
            try {
                copies.add(
                    (JSON.parse(response.data) as AppPage).props.generatedAt,
                );
            } catch {
                // Not a page, so not something the app shows.
            }
        }

        return response;
    });

    router.on('navigate', (event) => pageArrived(event.detail.page));
    router.on('success', (event) => pageArrived(event.detail.page));

    watch(
        () => AppNetwork.online,
        (online) => {
            if (online) {
                refreshPage();
            }
        },
    );

    let hiddenSince: number | null = null;

    watch(
        () => AppVisibility.appVisible,
        (visible) => {
            if (!visible) {
                hiddenSince = Date.now();

                return;
            }

            if (
                hiddenSince !== null &&
                Date.now() - hiddenSince >= REFRESH_AFTER_BACKGROUND &&
                AppNetwork.online
            ) {
                refreshPage();
            }

            hiddenSince = null;
        },
    );
}

export type UseOfflineReturn = {
    /** Whether the browser has no network. */
    isOffline: ComputedRef<boolean>;
    /** Whether the page shows a copy the service worker kept, not the server's own answer. */
    showsCopy: Readonly<Ref<boolean>>;
    /** Whether nothing can be changed now: offline, or the page shows a copy because the server can't be reached. */
    isReadOnly: ComputedRef<boolean>;
};

/**
 * The connection as the page sees it, for read-only screens while offline.
 *
 * @returns `isOffline`, `showsCopy` and `isReadOnly`.
 */
export function useOffline(): UseOfflineReturn {
    const isOffline = computed(() => !AppNetwork.online);

    return {
        isOffline,
        showsCopy: readonly(showsCopy),
        isReadOnly: computed(() => isOffline.value || showsCopy.value),
    };
}
