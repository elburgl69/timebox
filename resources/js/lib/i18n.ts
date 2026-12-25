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
 * Translate an English text into the current language, replacing `:name`
 * placeholders as Laravel's __() does.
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
 * Mark an English text for translation where it can't be translated yet, such
 * as static layout props in defineOptions(); whoever shows it calls __() on it.
 * TranslationsTest checks these keys like those passed to __().
 */
export function translatable(key: string): string {
    return key;
}

/** The BCP 47 tag for date and number formatting in the current language. */
export function dateLocale(): string {
    return locale.value === 'nl' ? 'nl-NL' : 'en-GB';
}

/** A date ("YYYY-MM-DD") written out in the current language, e.g. "25 december 2026". */
export function formatDate(date: string): string {
    return new Date(`${date}T00:00:00Z`).toLocaleDateString(dateLocale(), {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    });
}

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
 * Start in the page's language and follow it on every visit (the server
 * decides it: SetLocale middleware, shared as the `locale` prop).
 */
export function initializeLocale(initial: unknown): void {
    setLocale(initial);
    // 'navigate' covers new pages and history; 'success' also covers visits
    // that stay on the same page, such as switching the language.
    router.on('navigate', (event) => setLocale(event.detail.page.props.locale));
    router.on('success', (event) => setLocale(event.detail.page.props.locale));
}
