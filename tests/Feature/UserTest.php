<?php

use App\Models\TodoItem;
use App\Models\User;

test('a user stores the profile fields from the requirements', function () {
    $user = User::factory()->create([
        'roepnaam' => 'Leo',
        'tussenvoegsel' => 'van',
        'naam' => 'Elburg',
        'adres' => 'Dorpsstraat 1',
        'postcode' => '1234 AB',
        'woonplaats' => 'Utrecht',
        'mobiel' => '0612345678',
        'telefoon' => '0301234567',
        'land' => 'Nederland',
        'beheerder' => true,
    ]);

    $user->refresh();

    expect($user->only([
        'roepnaam', 'tussenvoegsel', 'naam', 'adres', 'postcode',
        'woonplaats', 'mobiel', 'telefoon', 'land', 'beheerder',
    ]))->toBe([
        'roepnaam' => 'Leo',
        'tussenvoegsel' => 'van',
        'naam' => 'Elburg',
        'adres' => 'Dorpsstraat 1',
        'postcode' => '1234 AB',
        'woonplaats' => 'Utrecht',
        'mobiel' => '0612345678',
        'telefoon' => '0301234567',
        'land' => 'Nederland',
        'beheerder' => true,
    ]);
});

test('a new user is not a beheerder and has no profile details yet', function () {
    $user = User::factory()->create();

    $user->refresh();

    expect($user->beheerder)->toBeFalse()
        ->and($user->roepnaam)->toBeNull()
        ->and($user->postcode)->toBeNull();
});

test('a user has the todo items assigned to them and the ones they created', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $todoItem = TodoItem::factory()->create([
        'creating_user_id' => $creator->id,
        'user_id' => $assignee->id,
    ]);

    expect($assignee->todoItems->pluck('id')->all())->toBe([$todoItem->id])
        ->and($creator->createdTodoItems->pluck('id')->all())->toBe([$todoItem->id])
        ->and($creator->todoItems)->toBeEmpty();
});
