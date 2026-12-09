<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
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
            $user = Http::withToken($token)->acceptJson()->timeout(5)->get($auth.'/api/user');
            if ($user->status() === 401) {
                $request->session()->forget(['auth_token', 'auth_user_id']);
                return redirect()->away(rtrim($auth, '/').'/login')->with('error', 'Your session expired. Please sign in again.');
            }
            abort_unless($user->successful() && $user->json('role') === 'client' && $user->json('is_active'), 403, 'Only active clients can book.');
            $issued = Http::withToken($token)->acceptJson()->timeout(5)->post($auth.'/api/profile-handoff', ['audience' => 'booking']);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($issued->successful() && is_string($issued->json('code')), 503, 'Could not start a secure booking session.');
        return response()->view('handoff', ['target' => $booking.'/auth/handoff', 'code' => $issued->json('code'), 'intent' => 'book']);
    }
}
