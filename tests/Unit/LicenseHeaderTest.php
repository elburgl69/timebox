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

/**
 * Every source file starts with the AGPL notice (see LICENSE and CLAUDE.md), so a new file without it fails CI.
 * The stubs `artisan make:` generates files from carry it too, so generated files start with it.
 * Generated files (Wayfinder's actions, routes and wayfinder folders, bootstrap/cache) are left out.
 *
 * @return list<string> the source files, relative to the project root
 */
function licensedSourceFiles(): array
{
    $root = dirname(__DIR__, 2);
    $folders = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'stubs', 'tests'];
    $excluded = '#^(bootstrap/cache|public/build|resources/js/(actions|routes|wayfinder))/#';
    $files = ['artisan', 'eslint.config.js', 'pwa-assets.config.ts', 'vite.config.ts'];

    foreach ($folders as $folder) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$folder}", FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            $path = substr($file->getPathname(), strlen($root) + 1);

            if (preg_match('/\.(php|ts|js|vue|scss|sass|css|stub)$/', $path) === 1 && preg_match($excluded, $path) !== 1) {
                $files[] = $path;
            }
        }
    }

    sort($files);

    return $files;
}

test('every source file starts with the AGPL notice', function () {
    $root = dirname(__DIR__, 2);

    $withoutNotice = array_values(array_filter(licensedSourceFiles(), function (string $path) use ($root): bool {
        $head = implode("\n", array_slice(file("{$root}/{$path}") ?: [], 0, 30));

        return ! str_contains($head, 'Leo van Elburg, assisted by Claude (Anthropic)')
            || ! str_contains($head, 'GNU Affero General Public License as published')
            || ! str_contains($head, 'either version 3 of the License, or');
    }));

    expect($withoutNotice)->toBe([]);
});
