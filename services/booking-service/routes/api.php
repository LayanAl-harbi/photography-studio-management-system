<?php
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\AdminBookingController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PackageController;
use Illuminate\Support\Facades\Route;
Route::get('/packages', [PackageController::class, 'index']);
Route::get('/packages/{package}', [PackageController::class, 'show'])->whereNumber('package');
Route::get('/availability', [AvailabilityController::class, 'index']);
Route::middleware('auth.role:admin')->group(function () {
    Route::get('/admin/bookings', [AdminBookingController::class, 'index']);
    Route::post('/admin/bookings', [AdminBookingController::class, 'store']);
    Route::get('/admin/availability', [AvailabilityController::class, 'adminIndex']);
    Route::post('/admin/availability', [AvailabilityController::class, 'storeForPhotographer']);
    Route::post('/packages', [PackageController::class, 'store']);
    Route::patch('/packages/{package}', [PackageController::class, 'update'])->whereNumber('package');
    Route::delete('/packages/{package}', [PackageController::class, 'destroy'])->whereNumber('package');
});
Route::post('/availability', [AvailabilityController::class, 'store'])->middleware('auth.role:photographer');
Route::middleware('auth.client')->group(function () { Route::post('/bookings', [BookingController::class, 'store']); Route::get('/bookings', [BookingController::class, 'index']); });
