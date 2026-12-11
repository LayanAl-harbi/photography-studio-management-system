<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class LogoutPageController extends Controller
{
    public function logout(Request $request)
    {
        $token = $request->session()->get('auth_token');
        $authUrl = config('services.auth_service.url');

        if (!$authUrl) {
            abort(503, 'Authentication service is not configured.');
        }

        if ($token) {
            try {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(5)
                    ->post(rtrim($authUrl, '/') . '/api/logout');
            } catch (ConnectionException $e) {
                abort(503, 'Authentication service is unavailable. Please retry logout.');
            }

            // An expired or already revoked token is also safe to clear locally.
            if (!$response->successful() && $response->status() !== 401) {
                abort(503, 'Unable to log out. Please try again.');
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away(rtrim($authUrl, '/') . '/login');
    }
}
