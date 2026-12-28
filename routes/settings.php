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

use App\Http\Controllers\Settings\ApplicationSettingsController;
use App\Http\Controllers\Settings\CalendarConnectionController;
use App\Http\Controllers\Settings\OrganisationController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\TimeboxSettingsController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

/*
 * Microsoft's sign-in comes back here. Not behind `auth`, because a Microsoft 365 administrator
 * who used the admin consent link may have no Timebox account; the controller sends other
 * guests to the login page itself.
 */
Route::get('settings/calendars/microsoft/callback', [CalendarConnectionController::class, 'callback'])->name('calendar-connections.callback');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/timebox', [TimeboxSettingsController::class, 'edit'])->name('timebox-settings.edit');
    Route::patch('settings/timebox', [TimeboxSettingsController::class, 'update'])->name('timebox-settings.update');

    Route::get('settings/calendars', [CalendarConnectionController::class, 'edit'])->name('calendar-connections.edit');
    Route::get('settings/calendars/microsoft', [CalendarConnectionController::class, 'redirect'])->name('calendar-connections.redirect');
    Route::delete('settings/calendars/microsoft', [CalendarConnectionController::class, 'destroy'])->name('calendar-connections.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');

    Route::middleware('can:manage-application')->group(function () {
        Route::get('settings/application', [ApplicationSettingsController::class, 'edit'])->name('application-settings.edit');
        Route::patch('settings/application', [ApplicationSettingsController::class, 'update'])->name('application-settings.update');

        Route::get('settings/organisations', [OrganisationController::class, 'index'])->name('organisations.index');
        Route::post('settings/organisations', [OrganisationController::class, 'store'])->name('organisations.store');
        Route::patch('settings/organisations/{organisation}', [OrganisationController::class, 'update'])->name('organisations.update');
        Route::post('settings/organisations/{organisation}/administrators', [OrganisationController::class, 'inviteAdministrator'])->name('organisations.invite-administrator');
    });
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
