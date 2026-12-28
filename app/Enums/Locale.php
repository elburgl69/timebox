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
