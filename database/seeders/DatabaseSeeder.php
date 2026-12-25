<?php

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
            'name' => 'Leo van Elburg',
            'email' => 'leo@example.com',
        ]);

        UserSetting::factory()->for($user)->create();
        Subscription::factory()->for($user)->create(['type' => SubscriptionType::Personal, 'trial' => true]);
        Group::factory()->for($user, 'owner')->create(['name' => 'Family'])->members()->attach($user, ['is_admin' => true]);
        Organisation::factory()->create(['name' => 'Fietsgoed'])->members()->attach($user, ['is_admin' => true]);

        TimeboxCalendar::factory()->for($user)->create();
    }
}
