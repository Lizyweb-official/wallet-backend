<?php

use App\Http\Controllers\Api\V1\Recharge\RechargeAuthController;
use App\Http\Controllers\Api\V1\Recharge\RechargeController;
use Illuminate\Support\Facades\Route;

Route::post('recharge/auth/login', [RechargeAuthController::class, 'login'])
    ->middleware('throttle:auth')
    ->name('recharge.auth.login');

Route::middleware(['auth:sanctum', 'recharge'])->prefix('recharge')->name('recharge.')->group(function () {
    Route::get('auth/me', [RechargeAuthController::class, 'me'])->name('auth.me');
    Route::post('auth/logout', [RechargeAuthController::class, 'logout'])->name('auth.logout');

    Route::get('summary', [RechargeController::class, 'summary'])->name('summary');
    Route::get('history', [RechargeController::class, 'history'])->name('history');
    Route::get('lookup', [RechargeController::class, 'lookup'])->name('lookup');
    Route::post('/', [RechargeController::class, 'recharge'])->middleware('throttle:sensitive')->name('recharge');
});
