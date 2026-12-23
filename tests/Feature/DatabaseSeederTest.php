<?php

use App\Models\Group;
use App\Models\Organisation;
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
