<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates the caller by asking the Auth Service (GET /api/user).
 * This service never touches auth_db directly.
 *
 * Also accepts a service-to-service key (X-Service-Key) so the
 * Payments/Dashboard service can read bookings and packages.
 */
class RemoteAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1) Service-to-service call (e.g. Jana's dashboard)
        $serviceKey = (string) config('services.service_api_key');
        $sentKey    = (string) $request->header('X-Service-Key', '');

        if ($serviceKey !== '' && $sentKey !== '' && hash_equals($serviceKey, $sentKey)) {
            $request->attributes->set('auth_user', [
                'id' => 0, 'name' => 'service', 'role' => 'service', 'is_active' => true,
            ]);
            return $next($request);
        }

        // 2) Normal user call: validate the Sanctum token through the Auth Service
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        if ($authUrl === '') {
            return response()->json(['message' => 'Auth service is not configured.'], 503);
        }

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(5)->get($authUrl . '/api/user');
        } catch (ConnectionException $e) {
            return response()->json(['message' => 'Auth service unavailable.'], 503);
        }

        if ($response->status() === 401) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if (!$response->successful()) {
            return response()->json(['message' => 'Could not verify the user.'], 503);
        }

        $user = $response->json();
        if (!is_array($user) || !isset($user['id'], $user['role']) || !($user['is_active'] ?? false)) {
            return response()->json(['message' => 'Account is not active.'], 403);
        }

        $request->attributes->set('auth_user', $user);
        $request->attributes->set('auth_token', $token);

        return $next($request);
    }
}
