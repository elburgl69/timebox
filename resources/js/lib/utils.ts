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

import type { InertiaLinkProps } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';

/**
 * A link's address, whether it is a plain string or a Wayfinder route.
 *
 * @param href - A path or URL, or a route from `@/routes` or `@/actions`.
 * @returns The address as a string.
 */
export function toUrl(href: NonNullable<InertiaLinkProps['href']>) {
    return typeof href === 'string' ? href : href?.url;
}

/**
 * Click handler for Quasar items and buttons rendered as links (`tag="a"` / `:href`): visits the page through
 * Inertia, but leaves ctrl/cmd/shift/alt and middle clicks to the browser, so links still open in a new tab.
 *
 * @param event - The click.
 * @param href - Where the link goes: a path or a Wayfinder route.
 */
export function visitLink(
    event: Event,
    href: NonNullable<InertiaLinkProps['href']>,
): void {
    if (
        event instanceof MouseEvent &&
        (event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            event.button !== 0)
    ) {
        return;
    }

    event.preventDefault();
    router.visit(href);
}
