<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use App\Http\Controllers\PaymentCheckoutController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\DashboardPageController;
use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    $bookingUrl = rtrim((string) config('services.booking_service.url'), '/');
    $authUrl = rtrim((string) config('services.auth_service.url'), '/');
    $profilesUrl = rtrim((string) config('services.profiles_service.url'), '/');

    try {
        $packages = Http::acceptJson()->timeout(5)
            ->get($bookingUrl . '/api/packages')
            ->json('data', []);
    } catch (ConnectionException) {
        $packages = [];
    }

    try {
        $rawPhotographers = Http::acceptJson()->timeout(5)
            ->get($authUrl . '/api/photographers')
            ->json('data', []);
    } catch (ConnectionException) {
        $rawPhotographers = [];
    }

    try {
        $rawReviews = $profilesUrl !== ''
            ? Http::acceptJson()->timeout(5)->get($profilesUrl . '/api/reviews')->json()
            : [];
    } catch (ConnectionException) {
        $rawReviews = [];
    }

    $photographers = collect(is_array($rawPhotographers) ? $rawPhotographers : [])
        ->map(function ($ph) use ($profilesUrl) {
            $id = $ph['id'] ?? null;
            $profile = [];
            if ($id && $profilesUrl !== '') {
                try {
                    $res = Http::acceptJson()->timeout(3)
                        ->get($profilesUrl . '/api/photographers/' . $id . '/profile');
                    if ($res->successful()) {
                        $json = $res->json();
                        $profile = is_array($json['data'] ?? null) ? $json['data'] : (is_array($json) ? $json : []);
                    }
                } catch (ConnectionException) {
                    $profile = [];
                }
            }

            return [
                'id' => $id,
                'name' => $ph['name'] ?? ('Photographer #' . $id),
                'specialty' => $profile['specialty'] ?? $profile['bio'] ?? null,
                'image' => $profile['avatar_url'] ?? $profile['photo_url'] ?? $profile['image'] ?? null,
                'rating' => $profile['rating'] ?? null,
            ];
        })
        ->values()
        ->all();

    return view('home', [
        'livePackages' => is_array($packages) ? $packages : [],
        'livePhotographers' => $photographers,
        'liveReviews' => is_array($rawReviews) ? $rawReviews : [],
    ]);
});

Route::get('/home', fn () => redirect('/'));
Route::get('/public-insights', [DashboardController::class, 'publicInsights'])->name('public.insights');
Route::get('/cart', [PaymentCheckoutController::class, 'cart'])->name('cart');
Route::get('/payment', [PaymentCheckoutController::class, 'payment'])->name('payment');
Route::get('/payment/confirmation', [PaymentCheckoutController::class, 'confirmation'])->name('payment.confirmation');
Route::get('/payment/return-to-profile', [PaymentCheckoutController::class, 'returnToProfile'])->name('payment.return.profile');
Route::post('/auth/handoff', [PaymentCheckoutController::class, 'handoff'])->name('payment.handoff');
Route::post('/auth/session-handoff', [PaymentCheckoutController::class, 'sessionHandoff'])->name('payment.session.handoff');
Route::post('/auth/dashboard-handoff', [PaymentCheckoutController::class, 'dashboardHandoff'])->name('payment.dashboard.handoff');
Route::get('/continue/booking', [PaymentCheckoutController::class, 'continueBooking'])->name('payment.continue.booking');
Route::post('/checkout', [PaymentCheckoutController::class, 'complete'])->name('checkout.complete');
Route::post('/checkout/cancel', [PaymentCheckoutController::class, 'cancel'])->name('checkout.cancel');
Route::post('/logout', [LogoutController::class, 'logout'])->name('payment.logout');
Route::get('/dashboard', [DashboardPageController::class, 'show'])->name('dashboard');
Route::get('/dashboard/data', [DashboardPageController::class, 'data'])->name('dashboard.data');

Route::get('/lang/{locale}', function (Illuminate\Http\Request $request, string $locale) {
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
