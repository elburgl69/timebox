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

import { Dialog, Notify, Platform } from 'quasar';
import { useRegisterSW } from 'virtual:pwa-register/vue';
import type { ComputedRef } from 'vue';
import { computed, ref, watch } from 'vue';
import { __ } from '@/lib/i18n';

/**
 * How often an open app asks the server for a new version. Browsers check by themselves when a page loads, which
 * an Inertia app rarely does.
 */
const UPDATE_CHECK_INTERVAL = 60 * 60 * 1000;

/** The event with which Chrome, Edge and Android offer to install the app; TypeScript's DOM types lack it. */
interface BeforeInstallPromptEvent extends Event {
    prompt(): Promise<void>;
}

/** Whether this is a production build, which has a service worker and so is installable. */
const isEnabled = ref(false);

/** The browser's install prompt, kept until the user asks for it from the user menu. */
const installPrompt = ref<BeforeInstallPromptEvent | null>(null);

/** Whether Timebox runs as an installed app, in a window of its own. */
const isInstalled = ref(false);

/**
 * Register the service worker (resources/js/service-worker), which makes Timebox installable, and offer to reload
 * when a new version has been deployed. In development, where the Vite dev server serves the files, remove the
 * worker an earlier production build left behind instead. app.ts calls this once.
 */
export function initializePwa(): void {
    if (import.meta.env.DEV) {
        void navigator.serviceWorker
            ?.getRegistrations()
            .then((registrations) => {
                for (const registration of registrations) {
                    void registration.unregister();
                }
            });

        return;
    }

    isEnabled.value = true;

    const { needRefresh, updateServiceWorker } = useRegisterSW({
        onRegisteredSW(_url, registration) {
            setInterval(
                () => void registration?.update().catch(() => undefined),
                UPDATE_CHECK_INTERVAL,
            );
        },
        // A page reloads only when its own user chooses Reload, not when another tab let the new version in.
        onNeedReload: () => undefined,
    });

    /**
     * Let the waiting version take over, and reload once it has. The plugin itself only reloads pages that already
     * had a service worker when they loaded. When another tab let the new version in first, reload at once.
     */
    async function reloadWithNewVersion(): Promise<void> {
        const registration = await navigator.serviceWorker.getRegistration();

        if (!registration?.waiting) {
            window.location.reload();

            return;
        }

        navigator.serviceWorker.addEventListener(
            'controllerchange',
            () => window.location.reload(),
            { once: true },
        );
        await updateServiceWorker();
    }

    // The new version waits until the user reloads, so nothing they are doing is lost.
    watch(needRefresh, (isWaiting) => {
        if (isWaiting) {
            Notify.create({
                color: 'primary',
                icon: 'system_update',
                message: __('A new version is available.'),
                timeout: 0,
                actions: [
                    {
                        label: __('Reload'),
                        color: 'white',
                        handler: () => void reloadWithNewVersion(),
                    },
                    { label: __('Later'), color: 'white' },
                ],
            });
        }
    });

    // The user menu offers it instead of the browser's own install banner.
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt.value = event as BeforeInstallPromptEvent;
    });

    window.addEventListener('appinstalled', () => {
        installPrompt.value = null;
        isInstalled.value = true;
    });

    isInstalled.value =
        window.matchMedia('(display-mode: standalone)').matches ||
        (navigator as Navigator & { standalone?: boolean }).standalone === true;
}

export type UsePwaReturn = {
    /** Whether the user menu offers to install Timebox. */
    canInstall: ComputedRef<boolean>;
    /** Install Timebox, or explain how to on Safari. */
    install: () => Promise<void>;
};

/**
 * Installing Timebox as an app: through the browser's install prompt on Chrome, Edge and Android, or from the
 * Share menu on Safari (iPhone, iPad and Mac), which has no prompt that a page can open.
 *
 * @returns `canInstall`, true when Timebox isn't installed yet and this browser can install it, and `install()`.
 */
export function usePwa(): UsePwaReturn {
    const canInstall = computed(
        () =>
            isEnabled.value &&
            !isInstalled.value &&
            (installPrompt.value !== null ||
                Platform.is.ios === true ||
                Platform.is.safari === true),
    );

    /** Show the browser's install prompt, or on Safari, where to find Add to Home Screen or Add to Dock. */
    async function install(): Promise<void> {
        const prompt = installPrompt.value;

        if (prompt) {
            // The browser shows a prompt only once: it offers a new one when the page loads again.
            installPrompt.value = null;
            await prompt.prompt();

            return;
        }

        Dialog.create({
            title: __('Install app'),
            message: Platform.is.ios
                ? __(
                      'Open the Share menu (the square with an arrow pointing up; in newer versions under the ⋯ button) and choose Add to Home Screen.',
                  )
                : __('In Safari, choose File > Add to Dock.'),
        });
    }

    return { canInstall, install };
}
