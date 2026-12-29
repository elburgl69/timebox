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

import {
    defaultAssetName,
    defineConfig,
    minimal2023Preset,
} from '@vite-pwa/assets-generator/config';

/** The logo's indigo, around the logo on icons that fill a shape (Android's masks, iOS's rounded square). */
const filledBackground = { background: '#3949AB' };

/**
 * The icons of the installable app (PWA), generated from the logo into public/ by `npm run generate-pwa-assets`:
 * pwa-64x64.png, pwa-192x192.png and pwa-512x512.png, maskable-icon-512x512.png, and apple-touch-icon.png. Run it
 * again after changing public/favicon.svg, and commit the result. favicon.ico is kept as it is.
 */
export default defineConfig({
    preset: {
        ...minimal2023Preset,
        transparent: { ...minimal2023Preset.transparent, favicons: [] },
        // The logo has an indigo margin of its own, so less padding than the defaults (0.3) keeps it readable.
        // Maskable icons keep the calendar within the safe zone that Android's masks never cut off.
        maskable: {
            ...minimal2023Preset.maskable,
            padding: 0.2,
            resizeOptions: filledBackground,
        },
        apple: {
            ...minimal2023Preset.apple,
            padding: 0.1,
            resizeOptions: filledBackground,
        },
        assetName: (type, size) =>
            type === 'apple'
                ? 'apple-touch-icon.png'
                : defaultAssetName(type, size),
    },
    images: ['public/favicon.svg'],
});
