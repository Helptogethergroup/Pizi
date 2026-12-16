<?php

use App\Http\Controllers\Owner\BookingController;
use Illuminate\Support\Facades\Route;

// Bookings: a tenant books a bed now and checks in later. Loaded from routes/web.php.
Route::middleware(['auth', 'role:owner,admin,pg_manager', 'owner.paid'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->name('bookings.edit');
    Route::patch('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/bookings/{booking}/check-in', [BookingController::class, 'checkIn'])->name('bookings.check-in');
});
