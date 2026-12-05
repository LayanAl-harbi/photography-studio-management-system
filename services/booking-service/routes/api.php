<?php

use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PackageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Booking & Packages Service  (port 8001)
|--------------------------------------------------------------------------
*/

// ---- Packages -------------------------------------------------------------
Route::get('/packages', [PackageController::class, 'index']);        // public
Route::get('/packages/{id}', [PackageController::class, 'show']);    // public

Route::middleware(['remote.auth', 'role:admin'])->group(function () {
    Route::post('/packages', [PackageController::class, 'store']);
    Route::put('/packages/{id}', [PackageController::class, 'update']);
    Route::delete('/packages/{id}', [PackageController::class, 'destroy']);
});

// ---- Availabilities -------------------------------------------------------
Route::middleware('remote.auth')->group(function () {
    Route::get('/availabilities', [AvailabilityController::class, 'index'])
        ->middleware('role:admin,photographer,client');

    Route::middleware('role:admin,photographer')->group(function () {
        Route::post('/availabilities', [AvailabilityController::class, 'store']);
        Route::put('/availabilities/{id}', [AvailabilityController::class, 'update']);
        Route::delete('/availabilities/{id}', [AvailabilityController::class, 'destroy']);
    });
});

// ---- Bookings -------------------------------------------------------------
Route::middleware('remote.auth')->group(function () {
    // 'service' = Payments/Dashboard service using X-Service-Key (read-only)
    Route::get('/bookings', [BookingController::class, 'index'])
        ->middleware('role:admin,photographer,client,service');
    Route::get('/bookings/{id}', [BookingController::class, 'show'])
        ->middleware('role:admin,photographer,client,service');

    Route::post('/bookings', [BookingController::class, 'store'])
        ->middleware('role:admin,client');
    Route::put('/bookings/{id}', [BookingController::class, 'update'])
        ->middleware('role:admin,photographer,client');
    Route::delete('/bookings/{id}', [BookingController::class, 'destroy'])
        ->middleware('role:admin,client');
});
