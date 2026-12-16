<?php

use App\Http\Controllers\Owner\NoticePeriodController;
use Illuminate\Support\Facades\Route;

// Notice Period: tenants who are leaving, and the notice period agreed with each tenant. Loaded from routes/web.php.
Route::middleware(['auth', 'role:owner,admin,pg_manager', 'owner.paid'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/notice-period', [NoticePeriodController::class, 'index'])->name('notice-period.index');
    Route::post('/notice-period', [NoticePeriodController::class, 'store'])->name('notice-period.store');
    Route::patch('/notice-period/{tenant}', [NoticePeriodController::class, 'update'])->name('notice-period.update');
    Route::patch('/notice-period/{tenant}/terms', [NoticePeriodController::class, 'terms'])->name('notice-period.terms');
    Route::post('/notice-period/{tenant}/withdraw', [NoticePeriodController::class, 'withdraw'])->name('notice-period.withdraw');
});
