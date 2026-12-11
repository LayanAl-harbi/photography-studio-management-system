<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class RemoteRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $internalUserId = (string) $request->header('X-Internal-User-Id', '');
        $internalRole = (string) $request->header('X-Internal-User-Role', '');
        $internalTimestamp = (string) $request->header('X-Internal-Timestamp', '');
        $internalSignature = (string) $request->header('X-Internal-Signature', '');
        $secret = (string) config('services.auth_service.profile_handoff_secret', '');

        if (
            $internalUserId !== '' &&
            $internalRole !== '' &&
            $internalTimestamp !== '' &&
            $internalSignature !== '' &&
            $secret !== '' &&
            ctype_digit($internalTimestamp) &&
            abs(now()->timestamp - (int) $internalTimestamp) <= 60
        ) {
            $expectedSignature = hash_hmac('sha256', "{$internalUserId}|{$internalRole}|{$internalTimestamp}", $secret);

            if (hash_equals($expectedSignature, $internalSignature)) {
                abort_unless(in_array($internalRole, $roles, true), 403, 'You cannot access this payment resource.');

                $request->attributes->set('auth_user', [
                    'id' => (int) $internalUserId,
                    'role' => $internalRole,
                    'is_active' => true,
                ]);

                return $next($request);
            }
        }

        $token = $request->bearerToken();
        abort_unless($token, 401, 'Authentication required.');

        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        abort_if($authUrl === '', 503, 'Authentication Service is not configured.');

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(5)->get($authUrl . '/api/user');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }

        if ($response->status() === 401) {
            abort(401, 'Unauthenticated.');
        }
        abort_unless($response->successful(), 503, 'Unable to verify the account.');

        $user = $response->json();
        abort_unless(is_array($user) && isset($user['id'], $user['role']) && ($user['is_active'] ?? false), 403, 'Account is not active.');
        abort_unless(in_array($user['role'], $roles, true), 403, 'You cannot access this payment resource.');

        $request->attributes->set('auth_user', $user);

        return $next($request);
    }
}