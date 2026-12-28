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

namespace App\Concerns;

use App\Http\Controllers\CalendarController;
use Illuminate\Contracts\Validation\ValidationRule;

trait TimeboxItemTimeRules
{
    /**
     * Get the validation rules for a time box's start and end, in the calendar's wall-clock format.
     * When not required, they are optional but only accepted together.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function timeboxItemTimeRules(bool $required = true): array
    {
        $format = 'date_format:'.CalendarController::DATETIME_FORMAT;

        return [
            'starts_at' => [$required ? 'required' : 'required_with:ends_at', $format],
            'ends_at' => [$required ? 'required' : 'required_with:starts_at', $format, 'after:starts_at'],
        ];
    }
}
