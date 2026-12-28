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

namespace Database\Seeders;

use App\Enums\SubscriptionType;
use App\Models\Group;
use App\Models\Organisation;
use App\Models\Subscription;
use App\Models\TimeboxCalendar;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database: one administrator with their settings, subscription,
     * group, organisation and an empty calendar. Focus items and time boxes are left to the user.
     */
    public function run(): void
    {
        $user = User::factory()->administrator()->create([
            'name' => 'Demo User',
            'email' => 'leo@example.com',
        ]);

        UserSetting::factory()->for($user)->create();
        Subscription::factory()->for($user)->create(['type' => SubscriptionType::Personal, 'trial' => true]);
        Group::factory()->for($user, 'owner')->create(['name' => 'Example Group'])->members()->attach($user, ['is_admin' => true]);
        Organisation::factory()->create(['name' => 'Example Organisation'])->members()->attach($user, ['is_admin' => true]);

        TimeboxCalendar::factory()->for($user)->create();
    }
}
