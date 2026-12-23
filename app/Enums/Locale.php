<?php

namespace App\Enums;

/**
 * The languages the application is available in. Dutch is the default, English the fallback.
 */
enum Locale: string
{
    case Dutch = 'nl';
    case English = 'en';

    /**
     * The language's name in that language, as the language switcher shows it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Dutch => 'Nederlands',
            self::English => 'English',
        };
    }

    /**
     * The languages for the frontend's language switcher.
     *
     * @return list<array{code: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $locale): array => ['code' => $locale->value, 'label' => $locale->label()],
            self::cases(),
        );
    }
}
