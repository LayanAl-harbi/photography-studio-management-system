<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('remote.role:admin')->group(function () {
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
});
Route::post('/payments', [PaymentController::class, 'store'])->middleware('remote.role:client,admin');
