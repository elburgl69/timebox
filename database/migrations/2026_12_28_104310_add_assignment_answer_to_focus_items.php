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

return new class extends Migration
{
    /**
     * A focus item delegated to someone else waits until they accept it (requirements 2.3 and 2.4), and one
     * they declined remembers who did. Items already delegated count as accepted.
     */
    public function up(): void
    {
        Schema::table('focus_items', function (Blueprint $table) {
            $table->dateTime('accepted_at')->nullable()->after('status');
            $table->foreignId('declined_by_id')->nullable()->after('accepted_at')->constrained('users')->nullOnDelete();
        });

        DB::table('focus_items')
            ->whereColumn('user_id', '<>', 'creating_user_id')
            ->update(['accepted_at' => DB::raw('updated_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('focus_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('declined_by_id');
            $table->dropColumn('accepted_at');
        });
    }
};
