<?php

use App\Http\Controllers\Owner\CheckoutController;
use Illuminate\Support\Facades\Route;

// Tenant checkout: room check, final account, settlement and the tenant's OTP. Loaded from routes/web.php.
Route::middleware(['auth', 'role:owner,admin,pg_manager', 'owner.paid'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/checkouts', [CheckoutController::class, 'index'])->name('checkouts.index');
    Route::get('/checkouts/tenant/{tenant}', [CheckoutController::class, 'create'])->name('checkouts.create');
    Route::post('/checkouts/tenant/{tenant}/otp', [CheckoutController::class, 'sendOtp'])->name('checkouts.otp');
    Route::post('/checkouts/tenant/{tenant}', [CheckoutController::class, 'store'])->name('checkouts.store');
    Route::get('/checkouts/{checkout}', [CheckoutController::class, 'show'])->name('checkouts.show');
    Route::post('/checkouts/{checkout}/pay', [CheckoutController::class, 'pay'])->name('checkouts.pay');
    Route::get('/checkouts/{checkout}/pdf', [CheckoutController::class, 'pdf'])->name('checkouts.pdf');
});
