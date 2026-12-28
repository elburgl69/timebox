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

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\Organisation\OrganisationInvitationController;
use App\Http\Controllers\Organisation\OrganisationMembershipController;
use App\Http\Controllers\Organisation\OrganisationSettingsController;
use App\Http\Controllers\Organisation\OrganisationUserController;
use Illuminate\Support\Facades\Route;

/*
 * User admin, for organisation administrators: the controllers check that the user administers
 * an organisation and work only on that one.
 */
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('organisation/users', [OrganisationUserController::class, 'index'])->name('organisation-users.index');
    Route::patch('organisation/users/{user}', [OrganisationUserController::class, 'update'])->name('organisation-users.update');
    Route::delete('organisation/users/{user}', [OrganisationUserController::class, 'destroy'])->name('organisation-users.destroy');

    Route::post('organisation/invitations', [OrganisationInvitationController::class, 'store'])->name('organisation-invitations.store');
    Route::post('organisation/invitations/{invitation}/resend', [OrganisationInvitationController::class, 'resend'])->name('organisation-invitations.resend');
    Route::delete('organisation/invitations/{invitation}', [OrganisationInvitationController::class, 'destroy'])->name('organisation-invitations.destroy');

    Route::get('organisation/settings', [OrganisationSettingsController::class, 'edit'])->name('organisation-settings.edit');
    Route::patch('organisation/settings', [OrganisationSettingsController::class, 'update'])->name('organisation-settings.update');

    // Any member may leave their organisation.
    Route::delete('organisation/membership', [OrganisationMembershipController::class, 'destroy'])->name('organisation-membership.destroy');

    Route::get('invitations', [InvitationController::class, 'index'])->name('invitations.index');
    Route::post('invitations/{invitation}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
    Route::post('invitations/{invitation}/decline', [InvitationController::class, 'decline'])->name('invitations.decline');
});

/*
 * The invitation link from the email, for guests and signed-in users alike; registering through
 * it only for guests. The token is long and random, and only its hash is stored.
 */
Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::post('invitations/{token}/register', [InvitationController::class, 'register'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('invitations.register');
