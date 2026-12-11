
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\ReviewPageController;
use App\Http\Controllers\ProfilePageController;
use App\Http\Controllers\LogoutPageController;
use App\Http\Controllers\BookingPageController;

// Home
Route::get('/', function () {
    return redirect('/reviews');
});

// Reviews page
Route::get('/reviews', [
    ReviewPageController::class,
    'index'
])->name('reviews.index');

// Open the original review form
Route::get('/reviews/create', function () {
    return redirect('/reviews#write-review');
})->name('reviews.create');

// Client Profile
Route::get('/client/profile', [
    ProfilePageController::class,
    'client'
])->name('client.profile');

Route::post('/booking/start', [BookingPageController::class, 'start'])->name('booking.start');
Route::post('/booking/manage-availability', [\App\Http\Controllers\ExternalServiceHandoffController::class, 'manageBooking'])->name('booking.manage-availability');
Route::get('/continue/{service}', [\App\Http\Controllers\ExternalServiceHandoffController::class, 'go'])->whereIn('service', ['booking','payment'])->name('service.continue');

// Photographer Profile
Route::get('/photographer/profile', [
    ProfilePageController::class,
    'photographer'
])->name('photographer.profile');

// Edit Profile
Route::get('/profile/edit', [
    ProfilePageController::class,
    'edit'
])->name('profile.edit');

// Receive a short-lived handoff code from Auth Service
Route::post('/auth/handoff', [
    \App\Http\Controllers\AuthHandoffController::class,
    'receive'
])->name('auth.handoff');

// Secure browser endpoints: token stays in Laravel Session.
Route::get('/reviews/available-bookings', [
    ReviewPageController::class,
    'availableBookings'
]);

Route::post('/reviews/submit', [
    ReviewPageController::class,
    'submit'
]);

// Logout via Authentication Service; keep the bearer token server-side.
Route::post('/logout', [
    LogoutPageController::class,
    'logout'
])->name('auth.logout');

Route::put('/profile/edit', [ProfilePageController::class, 'update'])->name('profile.update');
Route::get('/photographer/profile/{id}', [ProfilePageController::class, 'viewPhotographer'])->whereNumber('id')->name('photographer.view');

Route::get('/my-profile', [ProfilePageController::class, 'myProfile'])->name('profile.me');

// Language switch (CS383 Localization).
Route::get('/lang/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 400);
    $request->session()->put('locale', $locale);
    return redirect()->back()->withCookie(cookie(
        'atelier_locale',
        $locale,
        60 * 24 * 365,
        '/',
        null,
        $request->isSecure(),
        true,
        false,
        'Lax',
    ));
})->name('language.switch');
