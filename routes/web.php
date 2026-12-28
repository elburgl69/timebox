<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\FocusItemController;
use App\Http\Controllers\FocusLogEntryController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SubscriptionPaymentController;
use App\Http\Controllers\TimeboxItemController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::put('locale', LocaleController::class)->name('locale.update');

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
    Route::get('focus-items/{focusItem}/log-entries', [FocusLogEntryController::class, 'index'])->name('focus-log-entries.index');
    Route::post('focus-items/{focusItem}/log-entries', [FocusLogEntryController::class, 'store'])->name('focus-log-entries.store');

    Route::post('timebox-items', [TimeboxItemController::class, 'store'])->name('timebox-items.store');
    Route::patch('timebox-items/{timeboxItem}', [TimeboxItemController::class, 'update'])->name('timebox-items.update');
    Route::delete('timebox-items/{timeboxItem}', [TimeboxItemController::class, 'destroy'])->name('timebox-items.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('subscription/payment', SubscriptionPaymentController::class)->name('subscription.payment');
});

require __DIR__.'/settings.php';
require __DIR__.'/organisation.php';
require __DIR__.'/groups.php';
