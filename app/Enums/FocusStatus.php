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
 * The statuses a focus item can have (requirement 2.2).
 */
enum FocusStatus: string
{
    case Open = 'open';
    case OnHold = 'on_hold';
    case AwaitingExternalInput = 'awaiting_external_input';
    case Closed = 'closed';

    /**
     * The status's name in the current language.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => __('Open'),
            self::OnHold => __('On hold'),
            self::AwaitingExternalInput => __('Awaiting external input'),
            self::Closed => __('Closed'),
        };
    }

    /**
     * The statuses for the focus item dialog's select.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
