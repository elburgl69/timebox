import { join } from 'node:path';
import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import { quasar, transformAssetUrls } from '@quasar/vite-plugin';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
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
});
