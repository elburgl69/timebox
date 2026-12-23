<?php

namespace Database\Seeders;

use App\Enums\SubscriptionType;
use App\Enums\TodoStatus;
use App\Models\Group;
use App\Models\Organisation;
use App\Models\Subscription;
use App\Models\TimeboxCalendar;
use App\Models\TimeboxItem;
use App\Models\TodoItem;
use App\Models\TodoLogEntry;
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

        $todoItems = TodoItem::factory()
            ->count(5)
            ->sequence(
                ['status' => TodoStatus::Open],
                ['status' => TodoStatus::Open, 'due_at' => now()->addDays(3)],
                ['status' => TodoStatus::OnHold],
                ['status' => TodoStatus::AwaitingExternalInput],
                ['status' => TodoStatus::Closed],
            )
            ->create(['creating_user_id' => $user->id]);

        TodoItem::factory()->count(2)->create([
            'creating_user_id' => $user->id,
            'parent_id' => $todoItems->first()->id,
        ]);

        foreach ($todoItems as $todoItem) {
            TodoLogEntry::factory()->count(2)->for($todoItem)->create();
            TimeboxItem::factory()->for($calendar)->create([
                'todo_item_id' => $todoItem->id,
                'title' => $todoItem->title,
            ]);
        }
    }
}
