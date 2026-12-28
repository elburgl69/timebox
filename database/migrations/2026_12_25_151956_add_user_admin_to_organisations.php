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
     * Run the migrations: what organisation administrators manage (requirements 1.8–1.13). Seats
     * and the group permissions on the organisation, the group right per member, one organisation
     * per user, invitations (for organisations now, groups later), and the application's defaults.
     */
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $table) {
            $table->unsignedInteger('seat_limit')->nullable()->after('name');
            $table->boolean('members_can_create_groups')->default(false)->after('seat_limit');
            $table->boolean('members_can_invite_outsiders')->default(false)->after('members_can_create_groups');
        });

        Schema::table('organisation_user', function (Blueprint $table) {
            $table->boolean('can_create_groups')->default(false)->after('is_admin');
            $table->unique('user_id');
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->morphs('invitable');
            $table->string('email');
            $table->foreignId('inviter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_admin')->default(false);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamps();

            $table->index('email');
        });

        Schema::table('application_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('invitation_valid_days')->default(7)->after('registration_open');
            $table->unsignedInteger('default_organisation_seat_limit')->nullable()->after('invitation_valid_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('application_settings', function (Blueprint $table) {
            $table->dropColumn(['invitation_valid_days', 'default_organisation_seat_limit']);
        });

        Schema::dropIfExists('invitations');

        Schema::table('organisation_user', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropColumn('can_create_groups');
        });

        Schema::table('organisations', function (Blueprint $table) {
            $table->dropColumn(['seat_limit', 'members_can_create_groups', 'members_can_invite_outsiders']);
        });
    }
};
