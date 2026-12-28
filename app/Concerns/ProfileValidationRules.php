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

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    /**
     * The personal details from requirement 5.2 with their maximum lengths.
     *
     * @var array<string, int>
     */
    public const array PERSONAL_DETAIL_MAX_LENGTHS = [
        'roepnaam' => 40,
        'tussenvoegsel' => 25,
        'naam' => 225,
        'adres' => 255,
        'postcode' => 7,
        'woonplaats' => 255,
        'mobiel' => 15,
        'telefoon' => 15,
        'land' => 255,
    ];

    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * Get the validation rules for the optional personal details (requirement 5.2),
     * with the maximum lengths from the specification.
     *
     * @return array<string, array<int, string>>
     */
    protected function personalDetailsRules(): array
    {
        return collect(self::PERSONAL_DETAIL_MAX_LENGTHS)
            ->map(fn (int $maxLength): array => ['nullable', 'string', 'max:'.$maxLength])
            ->all();
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
