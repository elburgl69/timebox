<?php

use App\Http\Controllers\Settings\ApplicationSettingsController;
use App\Http\Controllers\Settings\CalendarConnectionController;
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
    });
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
