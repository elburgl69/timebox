<?php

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

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the files of the installable app (PWA) that `npm run build` writes to public/build (vite-plugin-pwa) from
 * the site root. A service worker may only control pages under its own path: from /build/ it would need a
 * `Service-Worker-Allowed` header from the web server, which every host would have to be configured for. The web
 * app manifest sits next to it, where the worker's precache list expects it.
 */
class PwaController extends Controller
{
    /**
     * The service worker, as JavaScript that browsers check for a new version on every visit.
     */
    public function serviceWorker(): BinaryFileResponse
    {
        return $this->built('sw.js', 'text/javascript; charset=utf-8');
    }

    /**
     * The web app manifest, which tells the browser how to install Timebox (name, icons, start page).
     */
    public function manifest(): BinaryFileResponse
    {
        return $this->built('manifest.webmanifest', 'application/manifest+json');
    }

    /**
     * A file from public/build, revalidated on every request so a new build takes effect at once; a 404 before the
     * frontend has been built, as during development with the Vite dev server.
     */
    private function built(string $file, string $contentType): BinaryFileResponse
    {
        $path = public_path("build/{$file}");

        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'no-cache',
        ]);
    }
}
