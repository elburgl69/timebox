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

import type { __, LocaleCode } from '@/lib/i18n';
import type { Auth } from '@/types/auth';
import type { TimeboxAlarm } from '@/types/timebox';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            /** Where the source code of this installation is (AGPL), or null to hide the link. */
            sourceCodeUrl: string | null;
            auth: Auth;
            sidebarOpen: boolean;
            /** Whether new users can register (Fortify feature on and registration open). */
            canRegister: boolean;
            /** The current language (App\\Enums\\Locale). */
            locale: LocaleCode;
            locales: { code: LocaleCode; label: string }[];
            /**
             * When the server fetched the page's data (ISO 8601, to the millisecond), sent with every answer: the age of a
             * copy kept offline, and how useOffline tells a copy from the server's own answer.
             */
            generatedAt: string;
            /** The key devices subscribe to alarms with (web push), or null when the server can't send them. */
            webPushPublicKey: string | null;
            /** The user's started time boxes whose alarm hasn't gone yet (useTimeboxAlarms). */
            timeboxAlarms: TimeboxAlarm[];
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
        __: typeof __;
    }
}
