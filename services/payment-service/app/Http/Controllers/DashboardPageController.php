<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DashboardPageController extends Controller
{
    public function show(Request $request)
    {
        if (!$request->session()->has('auth_token')) {
            return redirect()->away(rtrim((string) config('services.auth_service.url'), '/') . '/login');
        }
        $admin = $this->verifiedAdmin($request);

        return response()->view('dashboard', ['admin' => $admin]);
    }

    public function data(Request $request)
    {
        $this->verifiedAdmin($request);
        $apiRequest = Request::create('/api/dashboard/stats', 'GET');
        $apiRequest->headers->set('Accept', 'application/json');
        $apiRequest->headers->set('Authorization', 'Bearer ' . $request->session()->get('auth_token'));

        return app(DashboardController::class)->stats($apiRequest);
    }

    private function verifiedAdmin(Request $request): array
    {
        $token = $request->session()->get('auth_token');
        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        abort_if(!is_string($token) || $token === '', 401, 'Authentication required.');
        abort_if($authUrl === '', 503, 'Authentication Service is not configured.');

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(5)->get($authUrl . '/api/user');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }

        if ($response->status() === 401) {
            $request->session()->forget(['auth_token', 'payment_admin']);
            abort(401, 'Your dashboard session expired. Sign in again.');
        }
        abort_unless($response->successful(), 503, 'Unable to verify your dashboard account.');
        $user = $response->json();
        abort_unless(is_array($user) && ($user['role'] ?? null) === 'admin' && ($user['is_active'] ?? false), 403, 'Only active administrators can use the dashboard.');

        return $user;
    }
}
