<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AuthHandoffController extends Controller
{
    public function receive(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:64', 'regex:/^[A-Za-z0-9]+$/'],
            'intent' => ['sometimes', 'in:book,browse,manage'],
            'package_id' => ['sometimes', 'integer', 'min:1'],
        ]);
        $intent = $validated['intent'] ?? 'book';
        $audience = match ($intent) {
            'browse' => 'booking_browse',
            'manage' => 'booking_management',
            default => 'booking',
        };
        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        $secret = (string) config('services.auth_service.profile_handoff_secret');
        abort_if($authUrl === '' || $secret === '', 503, 'Secure login handoff is not configured.');

        try {
            $handoff = Http::withHeaders(['X-Profile-Handoff-Secret' => $secret])
                ->acceptJson()->timeout(5)
                ->post($authUrl . '/api/profile-handoff/redeem', [
                    'code' => $validated['code'], 'audience' => $audience,
                ]);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }

        if (!$handoff->successful()) {
            \Illuminate\Support\Facades\Log::warning('Auth Service handoff redemption failed.', ['service' => 'Auth', 'endpoint' => '/api/profile-handoff/redeem', 'status' => $handoff->status(), 'error' => $handoff->json('message')]);
            abort($handoff->serverError() ? 503 : 401, 'This sign-in handoff expired or could not be verified. Return to Authentication and try again.');
        }
        $token = $handoff->json('token');
        $id = $handoff->json('user_id');
        $allowedRoles = $intent === 'manage' ? ['admin', 'photographer'] : ['client'];
        abort_unless(is_string($token) && $token !== '' && $id, 401, 'Invalid sign-in handoff.');

        try {
            $userResponse = Http::withToken($token)->acceptJson()->timeout(5)->get($authUrl . '/api/user');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        $user = $userResponse->json();
        abort_unless(
            $userResponse->successful() && (int) ($user['id'] ?? 0) === (int) $id
            && in_array($user['role'] ?? null, $allowedRoles, true) && ($user['is_active'] ?? false),
            403,
            'This account cannot access the requested Booking Service area.'
        );

        $request->session()->regenerate();
        if ($intent === 'manage') {
            $request->session()->put(['user' => $user, 'token' => $token]);
            return redirect()->route('schedule.index');
        }

        $request->session()->put([
            'auth_token' => $token,
            'auth_user_id' => (int) $id,
            'auth_user_name' => (string) ($user['name'] ?? ''),
            'booking_intent' => $intent === 'book',
        ]);

        if ($intent === 'book' && isset($validated['package_id'])) {
            return redirect()->route('booking.slots', ['packageId' => (int) $validated['package_id']]);
        }

        return redirect()->route('booking.packages');
    }
}
