<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileHandoffController extends Controller
{
    private const CODE_LIFETIME_SECONDS = 60;

    public function issue(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'audience' => ['sometimes', 'required', 'string', Rule::in(['booking', 'booking_browse', 'booking_management', 'profiles_reviews', 'payments', 'payments_dashboard'])],
        ]);

        // Keep the existing Profiles/Reviews login flow working when it omits audience.
        $audience = $validated['audience'] ?? 'profiles_reviews';
        $user = $request->user();
        $token = $request->bearerToken();

        if (!$user || !$token || !$user->isActive()) {
            return response()->json([
                'message' => __('ui.api.token_required'),
            ], 401);
        }

        $allowedRoles = match ($audience) {
            'booking', 'booking_browse', 'payments' => ['client'],
            'booking_management' => ['admin', 'photographer'],
            'payments_dashboard' => ['admin'],
            default => ['client', 'photographer'],
        };

        if (!in_array($user->role, $allowedRoles, true)) {
            return response()->json([
                'message' => in_array($audience, ['booking', 'booking_browse'], true)
                    ? 'Only client accounts can book sessions.'
                    : __('ui.api.forbidden'),
            ], 403);
        }

        $code = Str::random(64);
        $key = $this->codeKey($code);

        Cache::put($key, [
            'token' => Crypt::encryptString($token),
            'user_id' => $user->id,
            'role' => $user->role,
            'audience' => $audience,
        ], now()->addSeconds(self::CODE_LIFETIME_SECONDS));

        return response()->json([
            'code' => $code,
            'expires_in' => self::CODE_LIFETIME_SECONDS,
        ]);
    }

    public function redeem(Request $request): JsonResponse
    {
        $expectedSecret = (string) config('services.profile_handoff.secret');
        $providedSecret = (string) $request->header('X-Profile-Handoff-Secret');

        if ($expectedSecret === '') {
            return response()->json([
                'message' => __('ui.api.handoff_unconfigured'),
            ], 503);
        }

        if ($providedSecret === '' || !hash_equals($expectedSecret, $providedSecret)) {
            return response()->json([
                'message' => __('ui.api.service_not_authorized'),
            ], 403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:64', 'regex:/^[A-Za-z0-9]+$/'],
            'audience' => ['required', 'string', Rule::in(['booking', 'booking_browse', 'booking_management', 'profiles_reviews', 'payments', 'payments_dashboard'])],
        ]);

        $key = $this->codeKey($validated['code']);
        $lock = Cache::lock($key . ':redeem-lock', 10);

        if (!$lock->get()) {
            return response()->json([
                'message' => __('ui.api.handoff_redeeming'),
            ], 409);
        }

        try {
            $handoff = Cache::get($key);

            if (!$handoff || ($handoff['audience'] ?? null) !== $validated['audience']) {
                return response()->json([
                    'message' => __('ui.api.handoff_invalid'),
                ], 410);
            }

            try {
                $token = Crypt::decryptString($handoff['token']);
            } catch (DecryptException) {
                Cache::forget($key);

                return response()->json([
                    'message' => __('ui.api.handoff_invalid'),
                ], 410);
            }

            Cache::forget($key);

            return response()->json([
                'token' => $token,
                'user_id' => $handoff['user_id'],
                'role' => $handoff['role'],
            ]);
        } finally {
            $lock->release();
        }
    }

    private function codeKey(string $code): string
    {
        return 'profile-handoff:' . hash('sha256', $code);
    }
}
