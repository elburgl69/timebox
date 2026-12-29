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

import { createHash } from 'node:crypto';
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import { quasar, transformAssetUrls } from '@quasar/vite-plugin';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig, loadEnv } from 'vite';
import { VitePWA } from 'vite-plugin-pwa';

/**
 * A precache revision for a page or file Laravel serves outside the Vite build: a hash of what it is made from
 * (files, and other values such as the application's name), so the service worker fetches it again exactly when
 * one of them changed.
 */
function revisionOf(files: string[], ...values: string[]): string {
    const hash = createHash('sha256');

    for (const file of files) {
        hash.update(file).update(readFileSync(join(import.meta.dirname, file)));
    }

    for (const value of values) {
        hash.update(value);
    }

    return hash.digest('hex').slice(0, 16);
}

/** The JSON translation files in lang/, which the offline page's texts come from. */
const translationFiles = readdirSync(join(import.meta.dirname, 'lang'))
    .filter((file) => file.endsWith('.json'))
    .sort()
    .map((file) => `lang/${file}`);

export default defineConfig(({ mode }) => {
    /** The name of the installed app, as in the page titles: the application's name from .env. */
    const appName =
        loadEnv(mode, import.meta.dirname, '').APP_NAME || 'Timebox';

    return {
        plugins: [
            laravel({
                input: ['resources/js/app.ts'],
                refresh: true,
            }),
            // SSR is off: Quasar's client build can't run in Node (see config/inertia.php).
            inertia({ ssr: false }),
            vue({
                template: {
                    transformAssetUrls: {
                        ...transformAssetUrls,
                        base: null,
                        includeAbsolute: false,
                    },
                },
            }),
            quasar({
                autoImportComponentCase: 'kebab',
                sassVariables: join(
                    import.meta.dirname,
                    'resources/css/quasar-variables.sass',
                ),
            }),
            wayfinder({
                formVariants: true,
            }),
            // The installable app (PWA), in production builds only: see the PWA section in CLAUDE.md.
            VitePWA({
                strategies: 'injectManifest',
                srcDir: 'resources/js/service-worker',
                filename: 'sw.ts',
                // Built into public/build/sw.js and served by Laravel at /sw.js, so it controls the whole site.
                buildBase: '/',
                scope: '/',
                // usePwa() registers it, and asks before an update reloads the app.
                injectRegister: false,
                registerType: 'prompt',
                // Laravel's public/ isn't Vite's publicDir: its files are listed below.
                includeManifestIcons: false,
                manifest: {
                    id: '/',
                    name: appName,
                    short_name: appName,
                    description:
                        'Plan je focusitems in tijdblokken in je agenda.',
                    lang: 'nl',
                    dir: 'ltr',
                    start_url: '/calendar',
                    scope: '/',
                    display: 'standalone',
                    orientation: 'any',
                    theme_color: '#ffffff',
                    background_color: '#ffffff',
                    categories: ['productivity'],
                    icons: [
                        {
                            src: '/pwa-64x64.png',
                            sizes: '64x64',
                            type: 'image/png',
                        },
                        {
                            src: '/pwa-192x192.png',
                            sizes: '192x192',
                            type: 'image/png',
                        },
                        {
                            src: '/pwa-512x512.png',
                            sizes: '512x512',
                            type: 'image/png',
                        },
                        {
                            src: '/maskable-icon-512x512.png',
                            sizes: '512x512',
                            type: 'image/png',
                            purpose: 'maskable',
                        },
                    ],
                },
                injectManifest: {
                    globPatterns: ['**/*.{js,css,woff2}'],
                    // The build's files are served from /build/, the worker from the root.
                    modifyURLPrefix: { '': '/build/' },
                    // Their names hold a hash of their contents already.
                    dontCacheBustURLsMatching: /^\/build\/assets\//,
                    additionalManifestEntries: [
                        {
                            url: '/offline',
                            revision: revisionOf(
                                [
                                    'resources/views/offline.blade.php',
                                    ...translationFiles,
                                ],
                                appName,
                            ),
                        },
                        ...[
                            '/favicon.ico',
                            '/favicon.svg',
                            '/apple-touch-icon.png',
                        ].map((url) => ({
                            url,
                            revision: revisionOf([`public${url}`]),
                        })),
                    ],
                },
                devOptions: { enabled: false },
            }),
        ],
        server: {
            watch: {
                ignored: [
                    '**/.agents/**',
                    '**/.claude/**',
                    '**/.cursor/**',
                    '**/.junie/**',
                    '**/vendor/**',
                ],
            },
        },
    };
});
