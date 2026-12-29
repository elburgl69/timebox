{{--
    Timebox
    Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU Affero General Public License as published
    by the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU Affero General Public License for more details.

    You should have received a copy of the GNU Affero General Public License
    along with this program.  If not, see <https://www.gnu.org/licenses/>.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- The colour of the status bar and an installed app's title bar: the header's colour (useAppearance keeps it in step) --}}
        <meta name="theme-color" content="{{ ($appearance ?? 'system') == 'dark' ? '#1D1D1D' : '#ffffff' }}">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', '#1D1D1D');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the page background before Quasar loads, matching $dark-page in quasar-variables.sass --}}
        <style>
            html {
                background-color: #ffffff;
            }

            html.dark {
                background-color: #121212;
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        {{-- The installable app (PWA). The manifest comes with the service worker from `npm run build`, so there is none while the Vite dev server runs --}}
        @unless (\Illuminate\Support\Facades\Vite::isRunningHot())
            <link rel="manifest" href="/manifest.webmanifest">
        @endunless
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
