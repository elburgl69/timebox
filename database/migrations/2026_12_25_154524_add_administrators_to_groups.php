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
 * Groups get administrators, like organisations: a member with is_admin manages the group. The
 * creator becomes its first administrator, and the group no longer disappears when the creator's
 * account is deleted, because the other administrators carry on.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('group_user', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('user_id');
        });

        DB::table('group_user')
            ->whereIn('id', DB::table('group_user')
                ->join('groups', 'groups.id', '=', 'group_user.group_id')
                ->whereColumn('groups.owner_id', 'group_user.user_id')
                ->select('group_user.id'))
            ->update(['is_admin' => true]);

        Schema::table('groups', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->foreignId('owner_id')->nullable()->change();
            $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('groups')->whereNull('owner_id')->delete();

        Schema::table('groups', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->foreignId('owner_id')->nullable(false)->change();
            $table->foreign('owner_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('group_user', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
