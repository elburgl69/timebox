<?php

namespace App\Concerns;

use App\Http\Controllers\DashboardController;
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
        $format = 'date_format:'.DashboardController::DATETIME_FORMAT;

        return [
            'starts_at' => [$required ? 'required' : 'required_with:ends_at', $format],
            'ends_at' => [$required ? 'required' : 'required_with:starts_at', $format, 'after:starts_at'],
        ];
    }
}
