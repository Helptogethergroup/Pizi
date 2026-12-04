<?php

use App\Http\Controllers\Owner\ElectricityController;
use Illuminate\Support\Facades\Route;

// Electricity (Frontier prepaid) meters for owners. Loaded from routes/web.php.
Route::middleware(['auth', 'role:owner', 'owner.paid'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/electricity', [ElectricityController::class, 'index'])->name('electricity.index');
    Route::post('/electricity/connect', [ElectricityController::class, 'connect'])->name('electricity.connect');
    Route::post('/electricity/{account}/sync', [ElectricityController::class, 'sync'])->name('electricity.sync');
    Route::delete('/electricity/{account}', [ElectricityController::class, 'disconnect'])->name('electricity.disconnect');
    Route::patch('/electricity/properties/{fproperty}', [ElectricityController::class, 'mapProperty'])->name('electricity.properties.map');
    Route::patch('/electricity/meters/{fmeter}', [ElectricityController::class, 'mapMeter'])->name('electricity.meters.map');
});
