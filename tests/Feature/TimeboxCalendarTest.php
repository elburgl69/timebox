<?php

use App\Models\TimeboxCalendar;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('a user has one timebox calendar', function () {
    $user = User::factory()->create();
    $calendar = TimeboxCalendar::factory()->for($user)->create();

    expect($user->timeboxCalendar->is($calendar))->toBeTrue()
        ->and($calendar->user->is($user))->toBeTrue();
});

test('a user cannot have a second timebox calendar', function () {
    $user = User::factory()->create();
    TimeboxCalendar::factory()->for($user)->create();

    TimeboxCalendar::factory()->for($user)->create();
})->throws(UniqueConstraintViolationException::class);
