<?php

namespace App\Concerns;

use App\Http\Controllers\DashboardController;
use Illuminate\Contracts\Validation\ValidationRule;

trait TimeboxItemTimeRules
{
    /**
     * Get the validation rules for a time box's start and end, in the calendar's wall-clock format.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function timeboxItemTimeRules(): array
    {
        $format = 'date_format:'.DashboardController::DATETIME_FORMAT;

        return [
            'starts_at' => ['required', $format],
            'ends_at' => ['required', $format, 'after:starts_at'],
        ];
    }
}
