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
 * What the service worker (sw.ts) and the app (composables/useOffline.ts) share about the calendar kept for offline
 * use. Nothing here may depend on the DOM or on a worker, because both import it.
 */

/** The service worker's cache of the calendar. The app empties it when the user logs out. */
export const CALENDAR_CACHE = 'timebox-calendar-v1';

/** The address of the calendar page, the only page kept for offline use. */
export const CALENDAR_PATH = '/calendar';

/** The header with which the service worker marks an Inertia answer from its cache: a copy, not the server's own. */
export const COPY_HEADER = 'X-Timebox-Copy';

/** The meta tag with which it marks a page from its cache, whose headers the page itself can't read. */
export const COPY_META = 'timebox-copy';

/**
 * The key under which an answer for the calendar is kept.
 *
 * The page itself (HTML, when the browser opens or reloads the calendar) is kept once, whatever days it shows, so
 * the app opened offline shows the calendar seen last. An Inertia visit (JSON) is kept per address and per Inertia
 * header that changes the answer, such as the props a partial reload asks for, so a partial answer never takes the
 * place of a whole page. The version header is left out, so the answers of a new build replace those of the old one.
 *
 * @param request - A GET request for the calendar page.
 * @returns The key, as an address on this site.
 */
export function calendarCacheKey(request: Request): string {
    const url = new URL(request.url);

    if (request.headers.get('X-Inertia') !== 'true') {
        return new URL(`${CALENDAR_PATH}?timebox-cache=page`, url).href;
    }

    const answerHeaders: [string, string][] = [];

    request.headers.forEach((value, name) => {
        if (name.startsWith('x-inertia-') && name !== 'x-inertia-version') {
            // The same props in another order ask for the same answer.
            const parts = value.split(',').map((part) => part.trim());

            answerHeaders.push([name, parts.sort().join(',')]);
        }
    });

    url.searchParams.set('timebox-cache', 'inertia');

    for (const [name, value] of answerHeaders.sort(([first], [second]) =>
        first.localeCompare(second),
    )) {
        url.searchParams.set(name, value);
    }

    return url.href;
}
