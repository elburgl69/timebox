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

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * The literal keys passed to __(), or marked with translatable() in the frontend, in the given files.
 *
 * @param  iterable<SplFileInfo>  $files
 * @return array<string, string> key => file it was first found in
 */
function translationKeysIn(iterable $files): array
{
    $pattern = '/(?<![\w$>:])(?:__|translatable)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/';
    $keys = [];

    foreach ($files as $file) {
        preg_match_all($pattern, $file->getContents(), $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $key = stripcslashes(($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? ''));
            $keys[$key] ??= $file->getRelativePathname();
        }
    }

    return $keys;
}

/**
 * The Dutch translations in lang/nl.json, by their English text.
 *
 * @return array<string, string>
 */
function dutchTranslations(): array
{
    return json_decode(File::get(lang_path('nl.json')), true, flags: JSON_THROW_ON_ERROR);
}

test('every text the frontend translates has a Dutch translation', function () {
    $files = collect(File::allFiles(resource_path('js')))
        ->filter(fn (SplFileInfo $file): bool => in_array($file->getExtension(), ['vue', 'ts'], true))
        ->reject(fn (SplFileInfo $file): bool => preg_match('#^(actions|routes|wayfinder)/#', $file->getRelativePathname()) === 1);

    $keys = translationKeysIn($files);

    expect($keys)->not->toBeEmpty()
        ->and(array_diff_key($keys, dutchTranslations()))->toBe([]);
});

test('every text the backend translates has a Dutch translation', function () {
    $keys = collect(translationKeysIn(File::allFiles(app_path())))
        ->reject(fn (string $file, string $key): bool => preg_match('/^[a-z_]+\.[a-z_.]+$/', $key) === 1)
        ->all();

    expect(array_diff_key($keys, dutchTranslations()))->toBe([]);
});

test('every text the Blade views translate has a Dutch translation', function () {
    $keys = translationKeysIn(File::allFiles(resource_path('views')));

    expect($keys)->not->toBeEmpty()
        ->and(array_diff_key($keys, dutchTranslations()))->toBe([]);
});

test('the Dutch translations are filled in', function () {
    expect(array_filter(dutchTranslations(), fn (string $translation): bool => trim($translation) === ''))->toBe([]);
});

test('every Laravel message has a Dutch version', function (string $file) {
    $english = array_filter(Arr::dot(require lang_path("en/{$file}.php")), is_string(...));
    $dutch = Arr::dot(require lang_path("nl/{$file}.php"));

    expect(array_keys(array_diff_key($english, $dutch)))->toBe([]);
})->with(['auth', 'pagination', 'passwords', 'validation']);
