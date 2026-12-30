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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The maximum time box length for new users becomes 90 minutes instead of 30. The application's default follows
 * when it still is the old one; users keep the length they have.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->changeDefault(from: 30, to: 90);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->changeDefault(from: 90, to: 30);
    }

    /**
     * Give both columns the new default, and the application settings too when they still have the old one.
     */
    private function changeDefault(int $from, int $to): void
    {
        Schema::table('user_settings', function (Blueprint $table) use ($to) {
            $table->unsignedSmallInteger('new_item_minutes')->default($to)->change();
        });

        Schema::table('application_settings', function (Blueprint $table) use ($to) {
            $table->unsignedSmallInteger('default_new_item_minutes')->default($to)->change();
        });

        DB::table('application_settings')->where('default_new_item_minutes', $from)->update(['default_new_item_minutes' => $to]);
    }
};
