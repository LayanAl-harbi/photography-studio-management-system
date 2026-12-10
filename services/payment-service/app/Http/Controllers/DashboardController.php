<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentCheckoutController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\DashboardPageController;
use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    try {
        $packages = \Illuminate\Support\Facades\Http::timeout(5)
            ->get(rtrim((string) config('services.booking_service.url'), '/') . '/api/packages')
            ->json('data', []);
    } catch (\Illuminate\Http\Client\ConnectionException) {
        $packages = [];
    }

    return view('home', ['livePackages' => is_array($packages) ? $packages : []]);
});

Route::get('/home', fn () => redirect('/'));
Route::get('/public-insights', [DashboardController::class, 'publicInsights'])->name('public.insights');
Route::get('/cart', [PaymentCheckoutController::class, 'cart'])->name('cart');
Route::get('/payment', [PaymentCheckoutController::class, 'payment'])->name('payment');
Route::get('/payment/confirmation', [PaymentCheckoutController::class, 'confirmation'])->name('payment.confirmation');
Route::post('/auth/handoff', [PaymentCheckoutController::class, 'handoff'])->name('payment.handoff');
Route::post('/auth/session-handoff', [PaymentCheckoutController::class, 'sessionHandoff'])->name('payment.session.handoff');
Route::post('/auth/dashboard-handoff', [PaymentCheckoutController::class, 'dashboardHandoff'])->name('payment.dashboard.handoff');
Route::get('/continue/booking', [PaymentCheckoutController::class, 'continueBooking'])->name('payment.continue.booking');
Route::post('/checkout', [PaymentCheckoutController::class, 'complete'])->name('checkout.complete');
Route::post('/logout', [LogoutController::class, 'logout'])->name('payment.logout');
Route::get('/dashboard', [DashboardPageController::class, 'show'])->name('dashboard');
Route::get('/dashboard/data', [DashboardPageController::class, 'data'])->name('dashboard.data');

Route::get('/lang/{locale}', function ($locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 400);
    session(['locale' => $locale]);
    return redirect()->back()->withCookie(cookie('atelier_locale', $locale, 525600, '/', null, false, false, false, 'Lax'));
})->name('language.switch');