<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class BookingPageController extends Controller
{
    public function start(Request $request)
    {
        $token = $request->session()->get('auth_token');
        abort_unless(is_string($token) && $token !== '', 401, 'Please sign in again to book a session.');
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        $booking = rtrim((string) config('services.booking_service.url'), '/');
        abort_if($auth === '' || $booking === '', 503, 'Booking sign-in handoff is not configured.');
        try {
            // The Auth Service validates the client role when issuing this one-time handoff.
            $issued = Http::withToken($token)->acceptJson()->connectTimeout(1)->timeout(3)
                ->post($auth.'/api/profile-handoff', ['audience' => 'booking']);
            if ($issued->status() === 401) {
                $request->session()->forget(['auth_token', 'auth_user_id']);
                return redirect()->away(rtrim($auth, '/').'/login')->with('error', 'Your session expired. Please sign in again.');
            }
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        if (!$issued->successful() || !is_string($issued->json('code'))) {
            Log::warning('Auth Service rejected the booking handoff.', [
                'endpoint' => '/api/profile-handoff',
                'status' => $issued->status(),
                'error' => $issued->json('message'),
            ]);

            if ($issued->status() === 403) {
                abort(403, $issued->json('message') ?: 'Only client accounts can start a booking.');
            }

            abort($issued->serverError() ? 503 : 502, 'Authentication Service could not start a secure booking session.');
        }
        return response()->view('handoff', ['target' => $booking.'/auth/handoff', 'code' => $issued->json('code'), 'intent' => 'book']);
    }
}
