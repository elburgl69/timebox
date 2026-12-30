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

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DelegatedFocusItemController;
use App\Http\Controllers\FocusItemController;
use App\Http\Controllers\FocusLogEntryController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\SubscriptionPaymentController;
use App\Http\Controllers\TimeboxItemController;
use App\Http\Controllers\TimeboxWorkController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::put('locale', LocaleController::class)->name('locale.update');

// What the service worker shows when a page can't be loaded without a network (precached; see resources/js/service-worker).
Route::view('offline', 'offline')->name('offline');

// The calendar page used to be called the dashboard; keep old links and bookmarks working.
Route::permanentRedirect('dashboard', '/calendar');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('calendar', CalendarController::class)->name('calendar');

    Route::patch('appointments', [AppointmentController::class, 'update'])->name('appointments.update');
    Route::delete('appointments', [AppointmentController::class, 'destroy'])->name('appointments.destroy');

    Route::post('focus-items', [FocusItemController::class, 'store'])->name('focus-items.store');
    Route::patch('focus-items/{focusItem}', [FocusItemController::class, 'update'])->name('focus-items.update');
    Route::patch('focus-items/{focusItem}/move', [FocusItemController::class, 'move'])->name('focus-items.move');
    Route::patch('focus-items/{focusItem}/status', [FocusItemController::class, 'updateStatus'])->name('focus-items.status');
    Route::delete('focus-items/{focusItem}', [FocusItemController::class, 'destroy'])->name('focus-items.destroy');
    Route::get('delegated-focus-items', [DelegatedFocusItemController::class, 'index'])->name('delegated-focus-items.index');
    Route::post('focus-items/{focusItem}/accept', [DelegatedFocusItemController::class, 'accept'])->name('focus-items.accept');
    Route::post('focus-items/{focusItem}/decline', [DelegatedFocusItemController::class, 'decline'])->name('focus-items.decline');
    Route::get('focus-items/{focusItem}/log-entries', [FocusLogEntryController::class, 'index'])->name('focus-log-entries.index');
    Route::post('focus-items/{focusItem}/log-entries', [FocusLogEntryController::class, 'store'])->name('focus-log-entries.store');

    Route::post('timebox-items', [TimeboxItemController::class, 'store'])->name('timebox-items.store');
    Route::patch('timebox-items/{timeboxItem}', [TimeboxItemController::class, 'update'])->name('timebox-items.update');
    Route::delete('timebox-items/{timeboxItem}', [TimeboxItemController::class, 'destroy'])->name('timebox-items.destroy');
    Route::post('timebox-items/{timeboxItem}/start', [TimeboxWorkController::class, 'start'])->name('timebox-items.start');
    Route::post('timebox-items/{timeboxItem}/stop', [TimeboxWorkController::class, 'stop'])->name('timebox-items.stop');

    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
    Route::post('push-subscriptions/test', [PushSubscriptionController::class, 'test'])->name('push-subscriptions.test');
});

Route::middleware('auth')->group(function () {
    Route::get('subscription/payment', SubscriptionPaymentController::class)->name('subscription.payment');
});

require __DIR__.'/settings.php';
require __DIR__.'/organisation.php';
require __DIR__.'/groups.php';
