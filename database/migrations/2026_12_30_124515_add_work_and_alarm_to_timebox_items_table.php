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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: when work on a time box started, when its alarm goes and when it went. Unlike starts_at and
     * ends_at, which are wall-clock times, these are real moments in UTC, so the scheduler can compare them with now.
     */
    public function up(): void
    {
        Schema::table('timebox_items', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('ends_at');
            $table->timestamp('alarm_at')->nullable()->after('started_at');
            $table->timestamp('alarm_sent_at')->nullable()->after('alarm_at');

            $table->index(['alarm_sent_at', 'alarm_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('timebox_items', function (Blueprint $table) {
            $table->dropIndex(['alarm_sent_at', 'alarm_at']);
            $table->dropColumn(['started_at', 'alarm_at', 'alarm_sent_at']);
        });
    }
};
