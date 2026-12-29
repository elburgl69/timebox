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

import { AddressbarColor, Dark, getCssVar } from 'quasar';
import type { ComputedRef, Ref } from 'vue';
import { computed, onMounted, ref, watch } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';

export type { Appearance, ResolvedAppearance };

export type UseAppearanceReturn = {
    appearance: Ref<Appearance>;
    resolvedAppearance: ComputedRef<ResolvedAppearance>;
    updateAppearance: (value: Appearance) => void;
};

/**
 * Apply the appearance through Quasar's Dark plugin, and keep the `dark` class on <html> in step for the
 * Blade shell's background.
 *
 * @param value - "light", "dark", or "system" to follow the operating system.
 */
export function updateTheme(value: Appearance): void {
    if (typeof window === 'undefined') {
        return;
    }

    Dark.set(value === 'system' ? 'auto' : value === 'dark');
    document.documentElement.classList.toggle('dark', Dark.isActive);
}

/**
 * Store a cookie for the whole site, which the server reads too.
 *
 * @param name - The cookie's name.
 * @param value - Its value, stored as is.
 * @param days - How long the cookie lasts; a year by default.
 */
const setCookie = (name: string, value: string, days = 365) => {
    if (typeof document === 'undefined') {
        return;
    }

    const maxAge = days * 24 * 60 * 60;

    document.cookie = `${name}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
};

/** The appearance saved in this browser's localStorage, or null when none was chosen here. */
const getStoredAppearance = () => {
    if (typeof window === 'undefined') {
        return null;
    }

    return localStorage.getItem('appearance') as Appearance | null;
};

/**
 * Show the saved appearance, or follow the operating system when none was saved. app.ts calls this once, before
 * the first page shows.
 */
export function initializeTheme(): void {
    if (typeof window === 'undefined') {
        return;
    }

    // Initialize theme from saved preference or default to system...
    updateTheme(getStoredAppearance() || 'system');

    // Give the address bar, or an installed app's status bar, the header's colour, also when the system switches...
    watch(
        () => Dark.isActive,
        (isDark) =>
            AddressbarColor.set(
                isDark ? (getCssVar('dark') ?? '#1D1D1D') : '#ffffff',
            ),
        { immediate: true },
    );
}

const appearance = ref<Appearance>('system');

/**
 * The appearance setting, shared by every component that uses it.
 *
 * @returns `appearance`, the chosen setting (read from localStorage on mount); `resolvedAppearance`, what shows
 *     now ("light" or "dark"); and `updateAppearance()`.
 */
export function useAppearance(): UseAppearanceReturn {
    onMounted(() => {
        const savedAppearance = getStoredAppearance();

        if (savedAppearance) {
            appearance.value = savedAppearance;
        }
    });

    const resolvedAppearance = computed<ResolvedAppearance>(() =>
        Dark.isActive ? 'dark' : 'light',
    );

    /**
     * Show a new appearance and remember it in localStorage, and in a cookie so the server renders the right
     * background.
     *
     * @param value - "light", "dark" or "system".
     */
    function updateAppearance(value: Appearance) {
        appearance.value = value;

        // Store in localStorage for client-side persistence...
        localStorage.setItem('appearance', value);

        // Store in cookie so the server renders the right background...
        setCookie('appearance', value);

        updateTheme(value);
    }

    return {
        appearance,
        resolvedAppearance,
        updateAppearance,
    };
}
