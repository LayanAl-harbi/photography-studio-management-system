<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class LogoutController extends Controller
{
    public function logout(Request $request)
    {
        $token = $request->session()->get('auth_token');

        if ($token) {
            try {
                Http::withToken($token)->acceptJson()->timeout(5)
                    ->post(rtrim((string) config('services.auth_service.url'), '/') . '/api/logout');
            } catch (\Throwable $e) {
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away(rtrim((string) config('services.auth_service.url'), '/') . '/login');
    }
}
