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

import { router } from '@inertiajs/vue3';
import { Lang } from 'quasar';
import quasarEnglish from 'quasar/lang/en-US';
import quasarDutch from 'quasar/lang/nl';
import { ref } from 'vue';
import dutch from '../../../lang/nl.json';

/** The languages the app is available in (App\Enums\Locale). */
export type LocaleCode = 'nl' | 'en';

/**
 * Translations by language, keyed by the English text, from Laravel's lang
 * files. English needs none: the key is the text.
 */
const translations: Record<LocaleCode, Record<string, string>> = {
    nl: dutch,
    en: {},
};

/** The current language; templates that call __() re-render when it changes. */
export const locale = ref<LocaleCode>('nl');

/**
 * Translate an English text into the current language, replacing `:name` placeholders as Laravel's __() does.
 *
 * @param key - The English text, which is also its key in lang/nl.json.
 * @param replacements - Values for the placeholders, by name without the colon.
 * @returns The translation, or the English text when there is none.
 */
export function __(
    key: string,
    replacements: Record<string, string | number> = {},
): string {
    const text = translations[locale.value][key] ?? key;

    return Object.entries(replacements)
        .sort(([a], [b]) => b.length - a.length)
        .reduce(
            (result, [name, value]) =>
                result.replaceAll(`:${name}`, String(value)),
            text,
        );
}

/**
 * Mark an English text for translation where it can't be translated yet, such as static layout props in
 * defineOptions(); whoever shows it calls __() on it. TranslationsTest checks these keys like those passed to __().
 *
 * @param key - The English text.
 * @returns The same text.
 */
export function translatable(key: string): string {
    return key;
}

/**
 * The BCP 47 tag for formatting dates and numbers in the current language.
 *
 * @returns "nl-NL" in Dutch, "en-GB" in English.
 */
export function dateLocale(): string {
    return locale.value === 'nl' ? 'nl-NL' : 'en-GB';
}

/**
 * A date written out in the current language.
 *
 * @param date - The date as YYYY-MM-DD.
 * @returns The date, like "25 december 2026" in Dutch.
 */
export function formatDate(date: string): string {
    return new Date(`${date}T00:00:00Z`).toLocaleDateString(dateLocale(), {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    });
}

/**
 * Switch the app's language: the texts of __(), Quasar's own texts, and the page's `lang` attribute.
 *
 * @param code - The page's `locale` prop; anything but "en" means Dutch.
 */
function setLocale(code: unknown): void {
    const next: LocaleCode = code === 'en' ? 'en' : 'nl';

    locale.value = next;
    // Quasar's language packs and Lang.set() are typed slightly differently.
    Lang.set(
        (next === 'nl' ? quasarDutch : quasarEnglish) as Parameters<
            typeof Lang.set
        >[0],
    );
    document.documentElement.lang = next;
}

/**
 * Start in the page's language and follow it on every visit. The server decides it (the SetLocale middleware)
 * and shares it as the `locale` prop.
 *
 * @param initial - The first page's `locale` prop.
 */
export function initializeLocale(initial: unknown): void {
    setLocale(initial);
    // 'navigate' covers new pages and history; 'success' also covers visits
    // that stay on the same page, such as switching the language.
    router.on('navigate', (event) => setLocale(event.detail.page.props.locale));
    router.on('success', (event) => setLocale(event.detail.page.props.locale));
}
