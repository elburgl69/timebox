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

import { createInertiaApp } from '@inertiajs/vue3';
import '@quasar/extras/roboto-font/roboto-font.css';
import '@quasar/extras/material-icons/material-icons.css';
import {
    AddressbarColor,
    AppNetwork,
    AppVisibility,
    Dark,
    Dialog,
    Notify,
    Quasar,
} from 'quasar';
import 'quasar/src/css/index.sass';
import '../css/app.scss';
import { initializeTheme } from '@/composables/useAppearance';
import { initializeOffline } from '@/composables/useOffline';
import { initializePwa } from '@/composables/usePwa';
import { initializeTimeboxAlarms } from '@/composables/useTimeboxAlarms';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import OrganisationLayout from '@/layouts/organisation/Layout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { __, initializeLocale } from '@/lib/i18n';
import { initializeNetworkErrorToast } from '@/lib/networkErrorToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    /** The browser tab's title: the page's own title, then the application's name. */
    title: (title) => (title ? `${title} - ${appName}` : appName),
    /**
     * The layout a page renders in, picked by its name, so pages never declare their own. An array nests layouts,
     * outermost first.
     */
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            case name.startsWith('organisation/'):
                return [AppLayout, OrganisationLayout];
            default:
                return AppLayout;
        }
    },
    /**
     * Install Quasar with its plugins, the `__()` translation function, and the page's language and appearance,
     * when the app is created.
     */
    withApp: (app, { page }) => {
        app.use(Quasar, {
            plugins: {
                AddressbarColor,
                AppNetwork,
                AppVisibility,
                Dark,
                Dialog,
                Notify,
            },
            config: {
                notify: { position: 'top-right', timeout: 4000 },
            },
        });

        // Translate templates with __() and start in the page's language...
        app.config.globalProperties.__ = __;
        initializeLocale(page.props.locale);

        // Set light / dark mode now that Quasar's Dark plugin is installed...
        initializeTheme();
    },
    progress: {
        color: '#3949AB',
    },
});

// This will listen for flash toast data from the server...
initializeFlashToast();

// Say so when the server can't be reached, instead of a visit failing silently...
initializeNetworkErrorToast();

// Read-only offline: whether a page shows a copy the service worker kept, and whose calendar it keeps...
initializeOffline();

// Make Timebox an installable app in production builds (see resources/js/service-worker)...
initializePwa();

// The alarms of started time boxes: raised while Timebox is open, and the log opened when one goes...
initializeTimeboxAlarms();
