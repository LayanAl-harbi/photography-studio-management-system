
<?php

use App\Http\Controllers\Web\AdminPageController;
use App\Http\Controllers\Web\BookingPageController;
use App\Http\Controllers\Web\LoginPageController;
use App\Http\Controllers\Web\AuthHandoffController;
use Illuminate\Support\Facades\Route;

Route::get('/lang/{locale}', [LoginPageController::class, 'locale']);

Route::get('/login', [LoginPageController::class, 'show']);
Route::post('/login', [LoginPageController::class, 'login']);
Route::post('/logout', [LoginPageController::class, 'logout']);

Route::get('/', [BookingPageController::class, 'home']);

// Public packages catalogue: visitors can view packages only.
Route::get('/packages', [BookingPageController::class, 'packages']);

// Booking requires an authenticated client.
Route::middleware('web.guard:client')->group(function () {
    Route::get('/book', [BookingPageController::class, 'create']);
    Route::post('/book', [BookingPageController::class, 'store']);

    Route::get('/my-bookings', [BookingPageController::class, 'index']);
    Route::post('/bookings/{id}/cancel', [BookingPageController::class, 'cancel']);
});

// Photographer and admin booking management.
Route::middleware('web.guard:photographer,admin')->group(function () {
    Route::post('/bookings/{id}/status', [BookingPageController::class, 'updateStatus']);
});

// Admin package management.
Route::middleware('web.guard:admin')->group(function () {
    Route::get('/admin/packages', [AdminPageController::class, 'packages']);
    Route::post('/admin/packages', [AdminPageController::class, 'storePackage']);
    Route::post('/admin/packages/{id}/update', [AdminPageController::class, 'updatePackage']);
    Route::post('/admin/packages/{id}/delete', [AdminPageController::class, 'destroyPackage']);
});

// Admin and photographer schedule management.
Route::middleware('web.guard:admin,photographer')->group(function () {
    Route::get('/schedule', [AdminPageController::class, 'schedule']);
    Route::post('/schedule', [AdminPageController::class, 'storeSlot']);
    Route::post('/schedule/{id}/delete', [AdminPageController::class, 'destroySlot']);
});

// Secure login handoff from Profiles Service.
Route::get('/auth/handoff', [
    AuthHandoffController::class,
    'receive'
])->name('auth.handoff');
