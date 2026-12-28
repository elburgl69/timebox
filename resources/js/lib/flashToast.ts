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
import { Notify } from 'quasar';
import type { FlashToast } from '@/types/ui';

const notifyTypes: Record<FlashToast['type'], string> = {
    success: 'positive',
    info: 'info',
    warning: 'warning',
    error: 'negative',
};

/**
 * Show the toasts the server flashes (`Inertia::flash('toast', ...)`) as Quasar notifications, on every visit. A
 * toast stays at least five seconds, and longer for a long message. app.ts calls this once.
 */
export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        Notify.create({
            type: notifyTypes[data.type],
            message: data.message,
            // Long enough to read: Quasar's 5 seconds, or more for a longer message.
            timeout: Math.max(5000, data.message.length * 60),
        });
    });
}
