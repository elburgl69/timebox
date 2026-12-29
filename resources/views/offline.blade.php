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
{{--
    Shown by the service worker when a page can't be loaded without a network. It is precached when the service
    worker installs, so it stands on its own: no scripts or styles from the build, and nothing personal.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="{{ ($appearance ?? 'system') == 'dark' ? '#1D1D1D' : '#ffffff' }}">
        <title>{{ __("You're offline") }} - {{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <script>
            if ('{{ $appearance ?? "system" }}' === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
                document.querySelector('meta[name="theme-color"]')?.setAttribute('content', '#1D1D1D');
            }
        </script>
        <style>
            html {
                background-color: #ffffff;
                color: #1d1d1d;
                font-family: Roboto, -apple-system, 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
            }

            html.dark {
                background-color: #121212;
                color: #ffffff;
            }

            body {
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
                padding: 24px;
                box-sizing: border-box;
                text-align: center;
            }

            main {
                max-width: 400px;
            }

            .logo {
                width: 64px;
                height: 64px;
            }

            h1 {
                margin: 16px 0 8px;
                font-size: 1.5rem;
                font-weight: 500;
            }

            p {
                margin: 0 0 24px;
                line-height: 1.5;
                opacity: 0.75;
            }

            button {
                padding: 8px 20px;
                border: 0;
                border-radius: 4px;
                background-color: #3949ab;
                color: #ffffff;
                font: inherit;
                font-weight: 500;
                cursor: pointer;
            }

            a {
                display: block;
                margin-top: 16px;
                color: #3949ab;
            }

            html.dark a {
                color: #9fa8da;
            }
        </style>
    </head>
    <body>
        <main>
            <svg class="logo" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" aria-hidden="true">
            <rect width="64" height="64" rx="14" fill="#3949AB"/>
            <path fill="#fff" fill-rule="evenodd" d="M18 16h28a5 5 0 0 1 5 5v25a5 5 0 0 1-5 5H18a5 5 0 0 1-5-5V21a5 5 0 0 1 5-5Zm-0.5 11v18.5a1.5 1.5 0 0 0 1.5 1.5h26a1.5 1.5 0 0 0 1.5-1.5V27Z"/>
            <rect x="21" y="11" width="5" height="10" rx="2.5" fill="#fff" stroke="#3949AB" stroke-width="2"/>
            <rect x="38" y="11" width="5" height="10" rx="2.5" fill="#fff" stroke="#3949AB" stroke-width="2"/>
            <rect x="21" y="30.5" width="6" height="5" rx="1.2" fill="#fff"/>
            <rect x="29" y="30.5" width="6" height="5" rx="1.2" fill="#fff"/>
            <rect x="37" y="30.5" width="6" height="5" rx="1.2" fill="#fff"/>
            <rect x="21" y="38.5" width="14" height="5" rx="1.2" fill="#26A69A"/>
            <rect x="37" y="38.5" width="6" height="5" rx="1.2" fill="#fff"/>
            </svg>
            <h1>{{ __("You're offline") }}</h1>
            <p>{{ __('This page needs an internet connection. Check your connection and try again.') }}</p>
            <button type="button" onclick="window.location.reload()">{{ __('Try again') }}</button>
            <a href="{{ route('calendar') }}">{{ __('Open the calendar') }}</a>
        </main>
    </body>
</html>
