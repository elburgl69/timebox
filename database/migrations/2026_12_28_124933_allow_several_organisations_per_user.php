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
     * A user may belong to several organisations, and whether a member may invite people from outside the
     * organisation to groups (requirement 1.13) is decided per member. Members keep the right their
     * organisation gave them until now.
     */
    public function up(): void
    {
        // MariaDB and MySQL let the foreign key on user_id use the unique index, so it gets an index of its own
        // before that one goes.
        Schema::table('organisation_user', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('organisation_user', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->boolean('can_invite_outsiders')->default(false)->after('can_create_groups');
        });

        DB::table('organisation_user')
            ->whereIn('organisation_id', DB::table('organisations')->where('members_can_invite_outsiders', true)->select('id'))
            ->update(['can_invite_outsiders' => true]);
    }

    /**
     * Reverse the migrations. A user in several organisations keeps only the first.
     */
    public function down(): void
    {
        $firstMemberships = DB::table('organisation_user')
            ->selectRaw('min(id) as id')
            ->groupBy('user_id')
            ->pluck('id');

        DB::table('organisation_user')->whereNotIn('id', $firstMemberships)->delete();

        Schema::table('organisation_user', function (Blueprint $table) {
            $table->dropColumn('can_invite_outsiders');
            $table->unique('user_id');
        });

        Schema::table('organisation_user', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });
    }
};
