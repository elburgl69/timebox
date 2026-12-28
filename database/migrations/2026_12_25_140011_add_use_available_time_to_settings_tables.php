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
     * Run the migrations: whether a focus item dropped in the calendar fills the free time after
     * it, instead of getting the new time box length, and the default for new users.
     */
    public function up(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('use_available_time')->default(false)->after('new_item_minutes');
        });

        Schema::table('application_settings', function (Blueprint $table) {
            $table->boolean('default_use_available_time')->default(false)->after('default_new_item_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('use_available_time');
        });

        Schema::table('application_settings', function (Blueprint $table) {
            $table->dropColumn('default_use_available_time');
        });
    }
};
