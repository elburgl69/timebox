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

use App\Http\Controllers\Group\GroupController;
use App\Http\Controllers\Group\GroupInvitationController;
use App\Http\Controllers\Group\GroupMemberController;
use App\Http\Controllers\Group\GroupMembershipController;
use Illuminate\Support\Facades\Route;

/*
 * Groups: members see a group, its administrators manage it. The controllers authorize through GroupPolicy.
 */
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('groups', [GroupController::class, 'index'])->name('groups.index');
    Route::post('groups', [GroupController::class, 'store'])->name('groups.store');
    Route::get('groups/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::patch('groups/{group}', [GroupController::class, 'update'])->name('groups.update');
    Route::delete('groups/{group}', [GroupController::class, 'destroy'])->name('groups.destroy');

    Route::patch('groups/{group}/members/{user}', [GroupMemberController::class, 'update'])->name('group-members.update');
    Route::delete('groups/{group}/members/{user}', [GroupMemberController::class, 'destroy'])->name('group-members.destroy');

    Route::post('groups/{group}/invitations', [GroupInvitationController::class, 'store'])->name('group-invitations.store');
    Route::post('groups/{group}/invitations/{invitation}/resend', [GroupInvitationController::class, 'resend'])->name('group-invitations.resend');
    Route::delete('groups/{group}/invitations/{invitation}', [GroupInvitationController::class, 'destroy'])->name('group-invitations.destroy');

    // Any member may leave a group.
    Route::delete('groups/{group}/membership', [GroupMembershipController::class, 'destroy'])->name('group-membership.destroy');
});
