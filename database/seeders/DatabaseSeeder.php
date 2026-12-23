<?php

namespace Database\Seeders;

use App\Enums\FocusStatus;
use App\Enums\SubscriptionType;
use App\Models\FocusItem;
use App\Models\FocusLogEntry;
use App\Models\Group;
use App\Models\Organisation;
use App\Models\Subscription;
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $user = User::factory()->administrator()->create([
            'name' => 'Leo van Elburg',
            'email' => 'leo@example.com',
        ]);

        UserSetting::factory()->for($user)->create();
        Subscription::factory()->for($user)->create(['type' => SubscriptionType::Personal, 'trial' => true]);
        Group::factory()->for($user, 'owner')->create(['name' => 'Family'])->members()->attach($user);
        Organisation::factory()->create(['name' => 'Fietsgoed'])->members()->attach($user, ['is_admin' => true]);

        $calendar = TimeboxCalendar::factory()->for($user)->create();

        $focusItems = FocusItem::factory()
            ->count(5)
            ->sequence(
                ['status' => FocusStatus::Open],
                ['status' => FocusStatus::Open, 'due_at' => now()->addDays(3)],
                ['status' => FocusStatus::OnHold],
                ['status' => FocusStatus::AwaitingExternalInput],
                ['status' => FocusStatus::Closed],
            )
            ->create(['creating_user_id' => $user->id]);

        FocusItem::factory()->count(2)->create([
            'creating_user_id' => $user->id,
            'parent_id' => $focusItems->first()->id,
        ]);

        foreach ($focusItems as $focusItem) {
            FocusLogEntry::factory()->count(2)->for($focusItem)->create();
            TimeboxItem::factory()->for($calendar)->create([
                'focus_item_id' => $focusItem->id,
                'title' => $focusItem->title,
            ]);
        }
    }
}
