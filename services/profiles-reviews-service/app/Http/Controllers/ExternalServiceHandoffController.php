<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ExternalServiceHandoffController extends Controller
{
    public function go(Request $request, string $service)
    {
        abort_unless(in_array($service, ['booking', 'payment'], true), 404);
        $token = $request->session()->get('auth_token');
        abort_unless(is_string($token) && $token !== '', 401, 'Please sign in again.');
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        try {
            $user = Http::withToken($token)->acceptJson()->timeout(5)->get($auth . '/api/user');
            if ($user->status() === 401) {
                $request->session()->forget(['auth_token', 'auth_user_id']);
                abort(401, 'Your session expired. Please sign in again.');
            }
            abort_unless($user->successful() && $user->json('role') === 'client' && $user->json('is_active'), 403, 'Only active clients can continue.');
            $audience = $service === 'booking' ? 'booking_browse' : 'payments';
            $issued = Http::withToken($token)->acceptJson()->timeout(5)
                ->post($auth . '/api/profile-handoff', ['audience' => $audience]);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($issued->successful() && is_string($issued->json('code')), 503, 'Could not continue securely.');

        $target = $service === 'booking'
            ? rtrim((string) config('services.booking_service.url'), '/') . '/auth/handoff?intent=browse'
            : rtrim((string) config('services.payment_service.url'), '/') . '/auth/session-handoff';

        return response()->view('handoff', [
            'target' => $target,
            'code' => $issued->json('code'),
            'intent' => $service === 'booking' ? 'browse' : '',
        ]);
    }

    public function manageBooking(Request $request)
    {
        $token = $request->session()->get('auth_token');
        abort_unless(is_string($token) && $token !== '', 401, 'Please sign in again.');
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        $booking = rtrim((string) config('services.booking_service.url'), '/');
        abort_if($auth === '' || $booking === '', 503, 'Booking Service is not configured.');

        try {
            $user = Http::withToken($token)->acceptJson()->timeout(5)->get($auth . '/api/user');
            abort_unless($user->successful() && $user->json('role') === 'photographer' && $user->json('is_active'), 403, 'Only active photographers can manage availability.');
            $issued = Http::withToken($token)->acceptJson()->timeout(5)
                ->post($auth . '/api/profile-handoff', ['audience' => 'booking_management']);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($issued->successful() && is_string($issued->json('code')), 503, 'Could not continue securely.');

        return response()->view('handoff', [
            'target' => $booking . '/auth/handoff?intent=manage',
            'code' => $issued->json('code'),
            'intent' => 'manage',
        ]);
    }
}
