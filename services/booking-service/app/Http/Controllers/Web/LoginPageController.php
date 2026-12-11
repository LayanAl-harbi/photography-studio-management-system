<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class LoginPageController extends Controller
{
    public function show()
    {
        return session('user') ? redirect('/') : view('auth.login');
    }

    // Logs in through the Auth Service and keeps the token only in the Laravel session.
    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        try {
            $res = Http::acceptJson()->timeout(5)->post(rtrim(config('services.auth_service.url'), '/') . '/api/login', $data);
        } catch (ConnectionException $e) {
            return back()->withInput($request->only('email'))->with('error', __('Auth service unavailable.'));
        }

        if (!$res->successful() || !$res->json('token')) {
            return back()->withInput($request->only('email'))->with('error', __($res->json('message') ?? 'Invalid email or password.'));
        }

        $request->session()->regenerate();
        session(['user' => $res->json('user'), 'token' => $res->json('token')]);

        return redirect(session()->pull('intended', '/'));
    }

    public function logout(Request $request)
    {
        if ($token = session('token')) {
            try {
                Http::withToken($token)->acceptJson()->timeout(5)->post(rtrim(config('services.auth_service.url'), '/') . '/api/logout');
            } catch (ConnectionException $e) {
                // ignore: we still clear the local session
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function locale(Request $request, string $locale)
    {
        $locale = in_array($locale, ['en', 'ar'], true) ? $locale : 'en';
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

        return back();
    }
}
