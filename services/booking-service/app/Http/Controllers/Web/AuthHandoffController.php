<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AuthHandoffController extends Controller
{
    public function receive(Request $request)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'size:64',
                'regex:/^[A-Za-z0-9]+$/',
            ],
            'destination' => [
                'nullable',
                'in:book,packages',
            ],
        ]);

        $destination = $validated['destination'] ?? 'book';

        $authUrl = rtrim(
            config('services.auth_service.url'),
            '/'
        );

        $secret = config('services.profile_handoff.secret');

        if (!$authUrl || !$secret) {
            return response()->json([
                'stage' => 'configuration',
                'message' => 'Authentication handoff is not configured.',
            ], 503);
        }

        try {
            // Step 1: Redeem the one-time handoff code.
            $response = Http::withHeaders([
                'X-Profile-Handoff-Secret' => $secret,
            ])
                ->acceptJson()
                ->timeout(5)
                ->post($authUrl . '/api/profile-handoff/redeem', [
                    'code' => $validated['code'],
                    'audience' => 'booking',
                ]);

            if (!$response->successful()) {
                return response()->json([
                    'stage' => 'handoff_redemption',
                    'status' => $response->status(),
                    'message' => $response->json('message')
                        ?? 'Failed to redeem handoff code.',
                ], 401);
            }

            $handoff = $response->json();

            $token = $handoff['token'] ?? null;
            $userId = $handoff['user_id'] ?? null;
            $role = $handoff['role'] ?? null;

            if (
                !is_string($token) ||
                $token === '' ||
                !$userId ||
                $role !== 'client'
            ) {
                return response()->json([
                    'stage' => 'handoff_response',
                    'message' => 'Invalid booking handoff response.',
                ], 401);
            }

            // Step 2: Verify the user token with Auth Service.
            $verification = Http::withToken($token)
                ->acceptJson()
                ->timeout(5)
                ->get($authUrl . '/api/user');

            if (!$verification->successful()) {
                return response()->json([
                    'stage' => 'user_verification',
                    'status' => $verification->status(),
                    'message' => $verification->json('message')
                        ?? 'Unable to verify the user.',
                ], 401);
            }

            $user = $verification->json();

            if (
                !is_array($user) ||
                (string) ($user['id'] ?? '') !== (string) $userId ||
                ($user['role'] ?? null) !== 'client' ||
                !($user['is_active'] ?? false)
            ) {
                return response()->json([
                    'stage' => 'user_validation',
                    'message' => 'This account cannot access booking.',
                ], 403);
            }

            // Step 3: Create the Booking Service session.
            $request->session()->regenerate();

            $request->session()->put([
                'user' => $user,
                'token' => $token,
            ]);

            return redirect('/' . $destination);

        } catch (ConnectionException $e) {
            return response()->json([
                'stage' => 'connection',
                'message' => 'Authentication service is unavailable.',
            ], 503);
        }
    }
}
