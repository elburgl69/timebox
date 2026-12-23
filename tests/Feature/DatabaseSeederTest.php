<?php

use App\Models\FocusItem;
use App\Models\FocusLogEntry;
use App\Models\Group;
use App\Models\Organisation;
use App\Models\TimeboxItem;
use App\Models\User;

test('the database seeder runs and seeds a group and an organisation', function () {
    $this->seed();

    expect(Group::sole()->code)->toMatch('/^[A-Z0-9]{8}$/')
        ->and(Organisation::sole()->admins)->toHaveCount(1);
});

test('the seeded user is an application administrator', function () {
    $this->seed();

    expect(User::sole()->can('manage-application'))->toBeTrue();
});

test('the database seeder starts the user without focus items or time boxes', function () {
    $this->seed();

    $user = User::sole();

    expect(FocusItem::count())->toBe(0)
        ->and(FocusLogEntry::count())->toBe(0)
        ->and(TimeboxItem::count())->toBe(0)
        ->and($user->timeboxCalendar)->not->toBeNull()
        ->and($user->settings)->not->toBeNull();
});
