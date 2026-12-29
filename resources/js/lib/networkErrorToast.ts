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

import { router } from '@inertiajs/vue3';
import { AppNetwork, Notify } from 'quasar';
import { __ } from '@/lib/i18n';

/**
 * Say that a request couldn't reach the server: the device is offline, or the server can't be reached. For requests
 * of their own (useHttp), whose failures the toast below doesn't see.
 */
export function notifyNetworkError(): void {
    Notify.create({
        type: 'warning',
        icon: AppNetwork.online ? 'cloud_off' : 'wifi_off',
        message: AppNetwork.online
            ? __(
                  "The server can't be reached right now. Try again in a moment.",
              )
            : __("You're offline. Check your connection and try again."),
    });
}

/**
 * Say so when a visit fails because the server can't be reached, as on a phone without a connection, instead of
 * nothing happening. app.ts calls this once.
 */
export function initializeNetworkErrorToast(): void {
    router.on('networkError', (event) => {
        // Handled here, so Inertia doesn't report it as an uncaught error as well.
        event.preventDefault();
        notifyNetworkError();
    });
}
