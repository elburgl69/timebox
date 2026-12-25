<?php

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('an organisation has members, some of them administrators', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();

    $organisation = Organisation::factory()->create();
    $organisation->members()->attach($admin, ['is_admin' => true]);
    $organisation->members()->attach($member);

    expect($organisation->members->pluck('id')->sort()->values()->all())->toBe([$admin->id, $member->id])
        ->and($organisation->admins->pluck('id')->all())->toBe([$admin->id])
        ->and($member->organisations->pluck('id')->all())->toBe([$organisation->id])
        ->and($member->organisations->first()->pivot->is_admin)->toBeFalse();
});

test('a user can only be a member of an organisation once', function () {
    $user = User::factory()->create();
    $organisation = Organisation::factory()->create();

    $organisation->members()->attach($user);
    $organisation->members()->attach($user);
})->throws(UniqueConstraintViolationException::class);

test('a user can belong to only one organisation', function () {
    $user = User::factory()->create();

    Organisation::factory()->create()->members()->attach($user);
    Organisation::factory()->create()->members()->attach($user);
})->throws(UniqueConstraintViolationException::class);
