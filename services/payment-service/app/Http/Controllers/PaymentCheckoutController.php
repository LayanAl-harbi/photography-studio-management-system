<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class PaymentCheckoutController extends Controller
{
    private function bookingBaseUrl(): string
    {
        return rtrim((string) config('services.booking_service.url'), '/');
    }

    public function handoff(Request $request)
    {
        $v = $request->validate([
            'code' => ['required', 'string', 'size:64', 'regex:/^[A-Za-z0-9]+$/'],
            'booking_id' => ['required', 'integer', 'min:1'],
            'client_id' => ['required', 'integer', 'min:1'],
            'client_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'package_name' => ['required', 'string', 'max:255'],
            'photographer_name' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'duration_hours' => ['required', 'integer', 'in:2,4,6'],
            'booking_status' => ['required', 'in:pending'],
            'package_id' => ['required', 'integer', 'min:1'],
            'package_image_url' => ['nullable', 'string', 'max:2048'],
            'signature' => ['required', 'string', 'size:64'],
        ]);

        $secret = (string) config('services.booking_checkout.secret');
        abort_if($secret === '', 503, 'Secure checkout is not configured.');
        $canonical = [
            (string) $v['booking_id'],
            (string) $v['client_id'],
            (string) $v['client_name'],
            number_format((float) $v['amount'], 2, '.', ''),
            (string) $v['package_name'],
            (string) ($v['photographer_name'] ?? ''),
            (string) $v['starts_at'],
            (string) $v['ends_at'],
            (string) $v['duration_hours'],
            (string) $v['booking_status'],
            (string) $v['package_id'],
            (string) ($v['package_image_url'] ?? ''),
        ];
        $expected = hash_hmac('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE), $secret);
        abort_unless(hash_equals($expected, $v['signature']), 403, 'Booking details could not be verified.');

        $auth = rtrim((string) config('services.auth_service.url'), '/');
        $handoffSecret = (string) config('services.auth_service.profile_handoff_secret');
        abort_if($auth === '' || $handoffSecret === '', 503, 'Authentication handoff is not configured.');
        try {
            $redeem = Http::withHeaders(['X-Profile-Handoff-Secret' => $handoffSecret])
                ->acceptJson()->timeout(5)
                ->post($auth . '/api/profile-handoff/redeem', ['code' => $v['code'], 'audience' => 'payments']);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($redeem->successful(), 401, 'Your checkout sign-in expired. Please return to your profile and try again.');
        $token = $redeem->json('token');
        abort_unless(is_string($token) && $token !== '', 401, 'Invalid checkout sign-in.');
        try {
            $user = Http::withToken($token)->acceptJson()->timeout(5)->get($auth . '/api/user');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($user->successful() && (int) $user->json('id') === (int) $v['client_id'] && $user->json('role') === 'client' && $user->json('is_active'), 403, 'The booking does not belong to this active client.');

        $request->session()->regenerate();
        $request->session()->forget('payment_confirmation');
        $request->session()->put('payment_client', ['id' => (int) $v['client_id'], 'name' => $v['client_name']]);
        $request->session()->put('auth_token', $token);
        $request->session()->put('checkout', array_merge(collect($v)->except(['code', 'signature'])->all(), ['signature' => $v['signature']]));
        return redirect()->route('cart');
    }

    public function sessionHandoff(Request $request)
    {
        $v = $request->validate(['code' => ['required', 'string', 'size:64', 'regex:/^[A-Za-z0-9]+$/']]);
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        $secret = (string) config('services.auth_service.profile_handoff_secret');
        abort_if($auth === '' || $secret === '', 503, 'Authentication handoff is not configured.');
        try {
            $r = Http::withHeaders(['X-Profile-Handoff-Secret' => $secret])
                ->acceptJson()->timeout(5)
                ->post($auth . '/api/profile-handoff/redeem', ['code' => $v['code'], 'audience' => 'payments']);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($r->successful(), 401, 'The sign-in handoff expired. Please try again.');
        $token = $r->json('token');
        $id = $r->json('user_id');
        try {
            $u = Http::withToken($token)->acceptJson()->timeout(5)->get($auth . '/api/user');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($u->successful() && (int) $u->json('id') === (int) $id && $u->json('role') === 'client' && $u->json('is_active'), 403, 'This active client account could not be verified.');
        $request->session()->regenerate();
        $request->session()->put(['auth_token' => $token, 'payment_client' => ['id' => (int) $id, 'name' => (string) $u->json('name')]]);
        return redirect('/');
    }

    public function dashboardHandoff(Request $request)
    {
        $validated = $request->validate(['code' => ['required', 'string', 'size:64', 'regex:/^[A-Za-z0-9]+$/']]);
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        $secret = (string) config('services.auth_service.profile_handoff_secret');
        abort_if($auth === '' || $secret === '', 503, 'Authentication handoff is not configured.');
        try {
            $handoff = Http::withHeaders(['X-Profile-Handoff-Secret' => $secret])->acceptJson()->timeout(5)
                ->post($auth . '/api/profile-handoff/redeem', ['code' => $validated['code'], 'audience' => 'payments_dashboard']);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($handoff->successful(), 401, 'The dashboard sign-in handoff expired.');
        $token = $handoff->json('token');
        $id = $handoff->json('user_id');
        abort_unless(is_string($token) && $token !== '' && $id, 401, 'Invalid dashboard sign-in handoff.');
        try {
            $user = Http::withToken($token)->acceptJson()->timeout(5)->get($auth . '/api/user');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($user->successful() && (int) $user->json('id') === (int) $id
            && $user->json('role') === 'admin' && $user->json('is_active'), 403, 'Only active administrators can use the dashboard.');
        $request->session()->regenerate();
        $request->session()->put(['auth_token' => $token, 'payment_admin' => $user->json()]);

        return redirect()->route('dashboard');
    }

    public function continueBooking(Request $request)
    {
        $token = $request->session()->get('auth_token');
        abort_unless(is_string($token) && $token !== '', 401, 'Please sign in to continue.');
        $packageId = $request->query('package_id');
        $hasPackage = is_numeric($packageId) && (int) $packageId > 0;
        $intent = $hasPackage ? 'book' : 'browse';
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        try {
            $issue = Http::withToken($token)->acceptJson()->timeout(5)->post($auth . '/api/profile-handoff', ['audience' => $hasPackage ? 'booking' : 'booking_browse']);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($issue->successful() && is_string($issue->json('code')), 503, 'Could not continue to packages securely.');
        $query = ['intent' => $intent];
        if ($hasPackage) {
            $query['package_id'] = (int) $packageId;
        }
        $target = $this->bookingBaseUrl() . '/auth/handoff?' . http_build_query($query);
        return response()->view('payment-session-handoff', ['target' => $target, 'code' => $issue->json('code'), 'intent' => $intent]);
    }

    public function cart(Request $request)
    {
        if (!$request->session()->has('checkout')) {
            if ($request->session()->has('payment_confirmation')) {
                return redirect()->route('payment.confirmation');
            }
            return redirect()->away($this->bookingBaseUrl() . '/packages')->with('message', 'Choose a package and time before checking out.');
        }
        return view('cart', ['checkout' => $request->session()->get('checkout'), 'client' => $request->session()->get('payment_client')]);
    }

    public function payment(Request $request)
    {
        if (!$request->session()->has('checkout')) {
            if ($request->session()->has('payment_confirmation')) {
                return redirect()->route('payment.confirmation');
            }
            return redirect()->away($this->bookingBaseUrl() . '/packages')->with('message', 'Choose a package and time before checking out.');
        }
        return view('payment', ['checkout' => $request->session()->get('checkout'), 'client' => $request->session()->get('payment_client')]);
    }

    public function cancel(Request $request)
    {
        $checkout = $request->session()->get('checkout');
        $token = (string) $request->session()->get('auth_token', '');
        if (is_array($checkout) && !empty($checkout['booking_id']) && $token !== '' && $this->bookingBaseUrl() !== '') {
            try {
                Http::withToken($token)->acceptJson()->timeout(5)
                    ->put($this->bookingBaseUrl() . '/api/bookings/' . (int) $checkout['booking_id'], [
                        'status' => 'cancelled',
                    ]);
            } catch (ConnectionException) {
            }
        }
        $request->session()->forget('checkout');
        return redirect()->away($this->bookingBaseUrl() . '/packages');
    }

    public function confirmation(Request $request)
    {
        $data = $request->session()->get('payment_confirmation');
        $client = $request->session()->get('payment_client');
        $checkout = is_array($data) ? ($data['checkout'] ?? null) : null;
        if (!is_array($client) || empty($client['id'])) {
            return redirect()->away($this->bookingBaseUrl() . '/packages')->with('message', 'No completed payment is available in this session.');
        }

        $bookingId = is_array($checkout) ? ($checkout['booking_id'] ?? null) : (is_array($data) ? ($data['booking_id'] ?? null) : null);
        $paymentQuery = Payment::query()->where('client_id', (int) $client['id'])->where('status', 'paid');
        $payment = $bookingId
            ? $paymentQuery->where('booking_id', (int) $bookingId)->first()
            : $paymentQuery->latest('id')->first();
        if (!$payment) {
            return redirect()->route('cart')->with('message', 'Payment confirmation could not be found.');
        }

        $checkout ??= [
            'booking_id' => $payment->booking_id,
            'client_id' => $payment->client_id,
            'package_name' => app()->isLocale('ar') ? 'جلسة تصوير' : 'Photography session',
        ];

        return view('payment-confirmation', ['payment' => $payment, 'checkout' => $checkout]);
    }

    public function returnToProfile(Request $request)
    {
        $token = $request->session()->get('auth_token');
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        $profiles = rtrim((string) config('services.profiles_service.url'), '/');
        abort_if($auth === '' || $profiles === '', 503, 'Profile sign-in handoff is not configured.');

        if (!is_string($token) || $token === '') {
            return redirect()->away($auth . '/login');
        }

        try {
            $issued = Http::withToken($token)->acceptJson()->connectTimeout(1)->timeout(3)
                ->post($auth . '/api/profile-handoff', ['audience' => 'profiles_reviews']);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable. Please try again.');
        }

        if ($issued->status() === 401) {
            $request->session()->forget(['auth_token', 'payment_client']);
            return redirect()->away($auth . '/login');
        }

        abort_unless($issued->successful() && is_string($issued->json('code')), 503, 'Could not reopen your profile securely. Please try again.');

        return response()->view('payment-session-handoff', [
            'target' => $profiles . '/auth/handoff',
            'code' => $issued->json('code'),
            'intent' => 'profile',
        ]);
    }

    public function complete(Request $request)
    {
        $confirmation = $request->session()->get('payment_confirmation');
        $sessionClient = $request->session()->get('payment_client');
        $confirmedCheckout = is_array($confirmation) ? ($confirmation['checkout'] ?? null) : null;
        if (is_array($confirmedCheckout) && is_array($sessionClient) && (int) ($sessionClient['id'] ?? 0) === (int) ($confirmedCheckout['client_id'] ?? -1)) {
            return redirect()->route('payment.confirmation');
        }

        $minYear = (int) now()->year + 1;

        $validator = Validator::make($request->all(), [
            'payment_method' => ['required', 'in:card,online'],
            'cardholder_name' => ['required_if:payment_method,card', 'nullable', 'string', 'min:2', 'max:100'],
            'card_number' => ['required_if:payment_method,card', 'nullable', 'string', 'regex:/^[0-9 ]{15,23}$/'],
            'expiry_month' => ['required_if:payment_method,card', 'nullable', 'string', 'regex:/^(0[1-9]|1[0-2])$/'],
            'expiry_year' => ['required_if:payment_method,card', 'nullable', 'integer', 'min:' . $minYear, 'max:' . ($minYear + 15)],
            'cvv' => ['required_if:payment_method,card', 'nullable', 'string', 'regex:/^[0-9]{3,4}$/'],
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->input('payment_method') !== 'card') {
                return;
            }

            $number = preg_replace('/\s+/', '', (string) $request->input('card_number'));
            $isAmex = preg_match('/^3[47]/', $number) === 1;
            $expectedDigits = $isAmex ? 15 : 16;

            if ($number !== '' && (strlen($number) !== $expectedDigits || !$this->passesLuhnCheck($number))) {
                $validator->errors()->add('card_number', app()->isLocale('ar')
                    ? "أدخلي رقم بطاقة صحيحًا مكونًا من {$expectedDigits} رقمًا."
                    : "Enter a valid {$expectedDigits}-digit card number.");
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except(['card_number', 'pan_display', 'cvv']));
        }

        $method = $request->input('payment_method');
        $checkout = $request->session()->get('checkout');
        $client = $request->session()->get('payment_client');
        if (!is_array($checkout) || !is_array($client) || (int) ($client['id'] ?? 0) !== (int) ($checkout['client_id'] ?? -1)) {
            if (is_array($client) && !empty($client['id'])) {
                $recentPaid = Payment::query()->where('client_id', (int) $client['id'])->where('status', 'paid')
                    ->where('created_at', '>=', now()->subMinutes(10))->latest('id')->first();
                if ($recentPaid) {
                    $request->session()->put('payment_confirmation', ['booking_id' => $recentPaid->booking_id]);
                    return redirect()->route('payment.confirmation');
                }
            }
            return redirect()->away($this->bookingBaseUrl() . '/packages')->with('message', 'Your checkout session expired. Please choose the package and time again.');
        }

        $secret = (string) config('services.booking_checkout.secret');
        $canonical = [
            (string) $checkout['booking_id'],
            (string) $checkout['client_id'],
            (string) $client['name'],
            number_format((float) $checkout['amount'], 2, '.', ''),
            (string) $checkout['package_name'],
            (string) ($checkout['photographer_name'] ?? ''),
            (string) $checkout['starts_at'],
            (string) $checkout['ends_at'],
            (string) $checkout['duration_hours'],
            (string) $checkout['booking_status'],
            (string) $checkout['package_id'],
            (string) ($checkout['package_image_url'] ?? ''),
        ];
        $expected = hash_hmac('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE), $secret);
        abort_unless(hash_equals($expected, (string) $checkout['signature']), 403, 'Checkout details have changed.');

        $clientToken = (string) $request->session()->get('auth_token', '');
        abort_if($clientToken === '', 401, 'Sign in again before completing checkout.');
        app(\App\Services\BookingPaymentVerifier::class)->verify(
            $clientToken,
            'client',
            (int) $checkout['booking_id'],
            (int) $client['id'],
            (float) $checkout['amount'],
            (string) $checkout['package_name'],
            (string) $checkout['booking_status']
        );

        $payment = app(\App\Services\PaymentRecordingService::class)->record([
            'booking_id' => (int) $checkout['booking_id'],
            'client_id' => (int) $client['id'],
            'amount' => $checkout['amount'],
            'payment_method' => $method,
            'status' => 'paid',
            'payment_date' => now(),
        ]);

        if ($this->bookingBaseUrl() !== '') {
            try {
                Http::withToken($clientToken)->acceptJson()->timeout(5)
                    ->put($this->bookingBaseUrl() . '/api/bookings/' . (int) $checkout['booking_id'], [
                        'status' => 'confirmed',
                    ]);
            } catch (ConnectionException) {
            }
        }

        $request->session()->put('payment_confirmation', ['checkout' => $checkout]);
        $request->session()->forget('checkout');
        return redirect()->route('payment.confirmation');
    }

    private function passesLuhnCheck(string $number): bool
    {
        if (!ctype_digit($number)) {
            return false;
        }

        $sum = 0;
        $double = false;
        for ($index = strlen($number) - 1; $index >= 0; $index--) {
            $digit = (int) $number[$index];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
            $double = !$double;
        }

        return $sum % 10 === 0;
    }
}
