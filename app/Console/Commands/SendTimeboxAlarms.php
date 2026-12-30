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

namespace App\Console\Commands;

use App\Models\TimeboxItem;
use App\Notifications\TimeboxAlarm;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Sends the alarms of started time boxes that are due, by web push to their owners' devices. Scheduled every 15
 * seconds in routes/console.php.
 */
#[Signature('timebox:send-alarms')]
#[Description('Send the alarms of started time boxes that are due')]
class SendTimeboxAlarms extends Command
{
    /** An alarm later than this, after the server was down, is marked as gone without a push. */
    public const int STALE_AFTER_MINUTES = 30;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        TimeboxItem::query()
            ->whereNotNull('started_at')
            ->whereNull('alarm_sent_at')
            ->where('alarm_at', '<=', now())
            ->with('timeboxCalendar.user')
            ->lazyById()
            ->each(function (TimeboxItem $timeboxItem): void {
                $claimed = TimeboxItem::query()
                    ->whereKey($timeboxItem->id)
                    ->whereNull('alarm_sent_at')
                    ->update(['alarm_sent_at' => now()]);

                if ($claimed === 0 || $timeboxItem->alarm_at?->lessThan(now()->subMinutes(self::STALE_AFTER_MINUTES))) {
                    return;
                }

                $owner = $timeboxItem->timeboxCalendar->user;
                $owner->notify((new TimeboxAlarm($timeboxItem))->locale($owner->locale));
            });

        return self::SUCCESS;
    }
}
