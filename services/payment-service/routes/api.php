<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StudioAssistantController;
use Illuminate\Support\Facades\Route;

Route::post('/assistant/ask', [StudioAssistantController::class, 'ask'])->middleware('throttle:30,1');

Route::middleware('remote.role:admin')->group(function () {
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
});
Route::get('/payments/mine', [PaymentController::class, 'mine'])->middleware('remote.role:client');
Route::post('/payments', [PaymentController::class, 'store'])->middleware('remote.role:client,admin');
