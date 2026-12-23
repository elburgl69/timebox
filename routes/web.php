<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FocusItemController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SubscriptionPaymentController;
use App\Http\Controllers\TimeboxItemController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::put('locale', LocaleController::class)->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::post('focus-items', [FocusItemController::class, 'store'])->name('focus-items.store');
    Route::patch('focus-items/{focusItem}', [FocusItemController::class, 'update'])->name('focus-items.update');

    Route::post('timebox-items', [TimeboxItemController::class, 'store'])->name('timebox-items.store');
    Route::patch('timebox-items/{timeboxItem}', [TimeboxItemController::class, 'update'])->name('timebox-items.update');
    Route::delete('timebox-items/{timeboxItem}', [TimeboxItemController::class, 'destroy'])->name('timebox-items.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('subscription/payment', SubscriptionPaymentController::class)->name('subscription.payment');
});

require __DIR__.'/settings.php';
