<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Configure the Microsoft app, so the Outlook integration is switched on.
 */
function configureMicrosoft(): void
{
    config([
        'services.microsoft.client_id' => 'client-id',
        'services.microsoft.client_secret' => 'client-secret',
        'services.microsoft.redirect' => 'http://localhost/settings/calendars/microsoft/callback',
        'services.microsoft.tenant' => 'common',
    ]);
}

/**
 * An Outlook event as Microsoft Graph returns it (times in UTC), with the given fields replaced.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function outlookEvent(array $overrides = []): array
{
    return array_replace_recursive([
        'id' => 'AAMkAD/event+1=',
        'subject' => 'Team meeting',
        'start' => ['dateTime' => '2027-01-06T08:00:00.0000000', 'timeZone' => 'UTC'],
        'end' => ['dateTime' => '2027-01-06T09:00:00.0000000', 'timeZone' => 'UTC'],
        'isAllDay' => false,
        'isCancelled' => false,
        'isOrganizer' => true,
        'showAs' => 'busy',
        'type' => 'singleInstance',
        'location' => ['displayName' => 'Room 1'],
        'organizer' => ['emailAddress' => ['name' => 'Leo', 'address' => 'leo@example.com']],
        'attendees' => [],
        'webLink' => 'https://outlook.office365.com/owa/?itemid=1',
        'lastModifiedDateTime' => '2027-01-01T10:00:00Z',
    ], $overrides);
}
