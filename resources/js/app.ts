import { createInertiaApp } from '@inertiajs/vue3';
import '@quasar/extras/roboto-font/roboto-font.css';
import '@quasar/extras/material-icons/material-icons.css';
import { Dark, Dialog, Notify, Quasar } from 'quasar';
import 'quasar/src/css/index.sass';
import '../css/app.scss';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.use(Quasar, {
            plugins: { Dark, Dialog, Notify },
            config: {
                notify: { position: 'top-right', timeout: 4000 },
            },
        });

        // Set light / dark mode now that Quasar's Dark plugin is installed...
        initializeTheme();
    },
    progress: {
        color: '#3949AB',
    },
});

// This will listen for flash toast data from the server...
initializeFlashToast();
