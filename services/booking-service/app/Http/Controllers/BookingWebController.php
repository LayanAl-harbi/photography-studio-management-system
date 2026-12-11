<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\PhotographyPackage;
use App\Models\Availability;
use App\Models\Booking;
use App\Services\BookingCreationService;
use App\Services\AvailabilitySlotService;
use Illuminate\Validation\ValidationException;

class BookingWebController extends Controller
{
    private function token(Request $request): string
    {
        $token = $request->session()->get('auth_token');
        abort_unless(is_string($token) && $token !== '', 401, 'Sign in before booking.');
        return $token;
    }

    private function verifyClient(Request $request): array
    {
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        abort_if($auth === '', 503, 'Authentication Service is not configured.');
        try {
            $response = Http::withToken($this->token($request))->acceptJson()->timeout(5)->get($auth.'/api/user');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        if ($response->status() === 401) {
            $request->session()->forget(['auth_token', 'auth_user_id']);
            abort(401, 'Your session expired. Please sign in again.');
        }
        if (!$response->successful()) {
            \Illuminate\Support\Facades\Log::warning('Auth Service rejected booking identity verification.', [
                'service' => 'Auth',
                'endpoint' => '/api/user',
                'status' => $response->status(),
                'error' => $response->json('message'),
            ]);
            abort($response->serverError() ? 503 : 502, 'Authentication Service could not verify your account.');
        }
        abort_unless($response->json('role') === 'client' && $response->json('is_active'), 403, 'Only active clients can book sessions.');
        $request->session()->put([
            'auth_user_id' => (int) $response->json('id'),
            'auth_user_name' => (string) $response->json('name'),
        ]);
        return $response->json();
    }

    public function logout(Request $request)
    {
        $token = $request->session()->get('auth_token');
        if ($token) {
            $auth = rtrim((string) config('services.auth_service.url'), '/');
            try {
                Http::withToken($token)->acceptJson()->timeout(5)->post($auth.'/api/logout');
            } catch (ConnectionException) {
            }
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->away(rtrim((string) config('services.auth_service.url'), '/').'/login');
    }

    public function continueHome(Request $request)
    {
        $token = $this->token($request);
        $this->verifyClient($request);
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        try {
            $issue = Http::withToken($token)->acceptJson()->timeout(5)->post($auth.'/api/profile-handoff', ['audience' => 'payments']);
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($issue->successful() && is_string($issue->json('code')), 503, 'Could not continue to home securely.');
        return response()->view('booking.handoff-payment', [
            'target' => rtrim((string) config('services.payment_service.url'), '/').'/auth/session-handoff',
            'code' => $issue->json('code'),
            'context' => [],
        ]);
    }

    public function packages(Request $request)
    {
        $packages = PhotographyPackage::where('is_active', true)->orderBy('name')->get()->toArray();
        $isClient = false;
        $canBook = false;
        if ($request->session()->has('auth_token')) {
            try {
                $this->verifyClient($request);
                $isClient = true;
                $canBook = true;
                $request->session()->put('booking_intent', true);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                if ($e->getStatusCode() === 401) {
                    $request->session()->forget(['auth_token', 'auth_user_id', 'auth_user_name']);
                } elseif ($e->getStatusCode() !== 403) {
                    throw $e;
                }
            }
        }
        return view('booking.packages', [
            'packages' => is_array($packages) ? $packages : [],
            'isClient' => $isClient,
            'canBook' => $canBook,
        ]);
    }

    public function slots(Request $request, int $packageId)
    {
        app(BookingCreationService::class)->expirePendingBookings();
        $this->verifyClient($request);
        $request->session()->put('booking_intent', true);

        $packageModel = PhotographyPackage::where('is_active', true)->findOrFail($packageId);
        $package = $packageModel->toArray();
        abort_unless(!empty($package['photographer_id']), 503, 'Package photographer information is missing.');

        $durationHours = (int) $request->query('duration_hours', (int) ($package['duration'] / 60));
        abort_unless(in_array($durationHours, AvailabilitySlotService::DURATIONS, true), 422, 'Choose a 2, 4, or 6 hour session.');
        $slots = app(AvailabilitySlotService::class)->forPhotographer((int) $package['photographer_id'], $durationHours);

        $photographerName = null;
        $profiles = rtrim((string) config('services.profiles_reviews.url'), '/');
        if ($profiles) {
            try {
                $p = Http::acceptJson()->timeout(5)->get($profiles.'/api/photographers/'.$package['photographer_id'].'/profile');
                if ($p->successful()) {
                    $photographerName = $p->json('photographer.name');
                }
            } catch (ConnectionException) {
            }
        }

        $request->session()->put('package_'.$packageId, $package);
        $request->session()->put('slots_'.$packageId.'_'.$durationHours, $slots);

        return view('booking.slots', [
            'package' => $package,
            'slots' => $slots,
            'durationHours' => $durationHours,
            'photographerName' => $photographerName,
        ]);
    }

    public function create(Request $request)
    {
        $user = $this->verifyClient($request);
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'min:1'],
            'availability_id' => ['required', 'integer', 'min:1'],
            'starts_at' => ['required', 'date'],
            'duration_hours' => ['required', 'integer', 'in:2,4,6'],
        ]);
        $package = $request->session()->get('package_'.$data['package_id']);
        $offers = $request->session()->get('slots_'.$data['package_id'].'_'.$data['duration_hours'], []);
        $slot = collect($offers)->first(
            fn ($item) => (int) ($item['availability_id'] ?? 0) === (int) $data['availability_id']
                && ($item['starts_at'] ?? null) === $data['starts_at']
                && (int) ($item['duration_hours'] ?? 0) === (int) $data['duration_hours']
        );
        abort_unless(is_array($package) && is_array($slot), 422, 'Your selected package or time expired. Please choose an available slot again.');

        $paymentUrl = rtrim((string) config('services.payment_service.url'), '/');
        $secret = (string) config('services.payment_service.booking_checkout_secret');
        $auth = rtrim((string) config('services.auth_service.url'), '/');
        abort_if($paymentUrl === '' || $secret === '' || $auth === '', 503, 'Secure checkout is not configured. No booking was created.');

        try {
            $paymentHealth = Http::acceptJson()->connectTimeout(2)->timeout(3)->get($paymentUrl.'/up');
        } catch (ConnectionException $exception) {
            \Illuminate\Support\Facades\Log::warning('Payment Service unavailable before booking reservation.', [
                'service' => 'Payment',
                'endpoint' => '/up',
                'error' => $exception->getMessage(),
            ]);
            abort(503, 'Payment Service is unavailable. No booking was created.');
        }
        if (!$paymentHealth->successful()) {
            \Illuminate\Support\Facades\Log::warning('Payment Service health check failed before booking reservation.', [
                'service' => 'Payment',
                'endpoint' => '/up',
                'status' => $paymentHealth->status(),
            ]);
            abort(503, 'Payment Service is unavailable. No booking was created.');
        }

        try {
            $issued = Http::withToken($request->session()->get('auth_token'))->acceptJson()->timeout(5)
                ->post($auth.'/api/profile-handoff', ['audience' => 'payments']);
        } catch (ConnectionException $exception) {
            report($exception);
            \Illuminate\Support\Facades\Log::warning('Booking checkout handoff failed before reservation.', [
                'service' => 'Auth',
                'endpoint' => '/api/profile-handoff',
                'error' => $exception->getMessage(),
            ]);
            abort(503, 'Authentication Service is unavailable. No booking was created.');
        }
        if (!$issued->successful() || !is_string($issued->json('code'))) {
            \Illuminate\Support\Facades\Log::warning('Booking checkout handoff was rejected before reservation.', [
                'service' => 'Auth',
                'endpoint' => '/api/profile-handoff',
                'status' => $issued->status(),
                'error' => $issued->json('message'),
            ]);
            abort($issued->serverError() ? 503 : 502, 'Authentication Service could not authorize checkout. No booking was created.');
        }

        try {
            $created = app(BookingCreationService::class)->create(
                (int) $user['id'], (int) $data['package_id'], (int) $data['availability_id'],
                (string) $data['starts_at'], (int) $data['duration_hours'],
            );
        } catch (ValidationException $e) {
            return redirect()->route('booking.slots', [
                'packageId' => $data['package_id'],
                'duration_hours' => $data['duration_hours'],
            ])
                ->with('booking_error', collect($e->errors())->flatten()->first() ?: 'That time slot is no longer available. Choose another slot.');
        }

        $booking = $created->toArray();
        $startsAt = \Illuminate\Support\Carbon::parse(
            $created->getRawOriginal('starts_at'), AvailabilitySlotService::TIMEZONE,
        )->toIso8601String();
        $endsAt = \Illuminate\Support\Carbon::parse(
            $created->getRawOriginal('ends_at'), AvailabilitySlotService::TIMEZONE,
        )->toIso8601String();
        $profiles = rtrim((string) config('services.profiles_reviews.url'), '/');
        $photographer = '';
        if ($profiles) {
            try {
                $p = Http::acceptJson()->timeout(5)->get($profiles.'/api/photographers/'.($package['photographer_id'] ?? 0).'/profile');
                if ($p->successful()) {
                    $photographer = $p->json('photographer.name', '');
                }
            } catch (ConnectionException) {
            }
        }

        $context = [
            'booking_id' => (string) $booking['id'],
            'client_id' => (string) $user['id'],
            'client_name' => (string) ($user['name'] ?? ''),
            'amount' => number_format((float) $package['price'], 2, '.', ''),
            'package_name' => (string) $package['name'],
            'photographer_name' => (string) $photographer,
            'starts_at' => (string) $startsAt,
            'ends_at' => (string) $endsAt,
            'duration_hours' => (string) $created->duration_hours,
            'booking_status' => (string) ($booking['status'] ?? 'pending'),
            'package_id' => (string) $package['id'],
            'package_image_url' => (string) ($package['image_url'] ?? ''),
        ];
        $context['signature'] = hash_hmac('sha256', json_encode(array_values($context), JSON_UNESCAPED_UNICODE), $secret);

        return response()->view('booking.handoff-payment', [
            'target' => $paymentUrl.'/auth/handoff',
            'code' => $issued->json('code'),
            'context' => $context,
        ]);
    }
}
