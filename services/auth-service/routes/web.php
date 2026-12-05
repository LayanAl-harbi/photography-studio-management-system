<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Middleware\RoleMiddleware;

Route::get('/', function () {
    return redirect()->away('http://localhost:8000/dashboard');
});



Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::post('/register', [RegisteredUserController::class, 'store']);

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/admin', function () {
    return view('admin.dashboard');
})->name('admin.dashboard');

Route::get('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 404);

    $request->session()->put('locale', $locale);

    $redirect = $request->query('redirect', '/');
    if (
        !is_string($redirect) ||
        !str_starts_with($redirect, '/') ||
        str_starts_with($redirect, '//') ||
        preg_match('/[\\\\\r\n]/', $redirect)
    ) {
        $redirect = '/';
    }

    $localeCookie = cookie(
        'atelier_locale',
        $locale,
        60 * 24 * 365,
        '/',
        null,
        $request->isSecure(),
        true,
        false,
        'lax',
    );

    return redirect()->to($redirect)->withCookie($localeCookie);
})->name('language.switch');
