<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\ReviewController;
use App\Models\Review;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ReviewPageController extends Controller
{
    public function index(Request $request, \App\Http\Controllers\Api\ProfileController $api)
    {
        $reviews = Review::latest()->get();
        $photographers = [];
        $token = $request->session()->get('auth_token');
        if ($token) {
            foreach ($reviews->pluck('photographer_id')->unique() as $id) {
                $lookup = Request::create('/api/photographers/'.$id.'/profile', 'GET');
                $lookup->headers->set('Authorization', 'Bearer '.$token);
                $response = $api->photographerProfile($lookup, $id);
                if ($response->isSuccessful()) {
                    $data = $response->getData(true);
                    $photographers[] = array_merge($data['photographer'], ['average_rating' => $data['average_rating']]);
                }
            }
        }
        return view('reviews.index', compact('reviews', 'photographers'));
    }

    private function authenticatedClient(Request $request): array
    {
        $token = $request->session()->get('auth_token');
        abort_unless(is_string($token) && $token !== '', 401, 'Please log in first.');
        $authUrl = config('services.auth_service.url');
        abort_unless($authUrl, 503, 'Authentication service is not configured.');
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(5)
                ->get(rtrim($authUrl, '/') . '/api/user');
        } catch (ConnectionException $e) {
            abort(503, 'Authentication service unavailable.');
        }
        abort_unless($response->successful(), 401, 'Your login session is invalid.');
        $user = $response->json();
        abort_unless(is_array($user) && isset($user['id']) &&
            ($user['role'] ?? '') === 'client' && ($user['is_active'] ?? false),
            403, 'Only active clients can submit reviews.');
        return [$user, $token];
    }

    private function paidBookingIds(string $token, int $clientId): array
    {
        $paymentUrl = config('services.payment_service.url');
        if (!$paymentUrl) {
            return [];
        }
        try {
            $res = Http::withToken($token)->acceptJson()->timeout(5)
                ->get(rtrim($paymentUrl, '/') . '/api/payments');
            if (!$res->successful()) {
                return [];
            }
            $items = $res->json('data') ?? $res->json('payments') ?? $res->json();
            if (!is_array($items)) {
                return [];
            }
            return collect($items)
                ->filter(fn ($p) => is_array($p)
                    && (int) ($p['client_id'] ?? 0) === $clientId
                    && ($p['status'] ?? '') === 'paid'
                    && filter_var($p['booking_id'] ?? null, FILTER_VALIDATE_INT))
                ->map(fn ($p) => (int) $p['booking_id'])
                ->unique()
                ->values()
                ->all();
        } catch (ConnectionException) {
            return [];
        }
    }

    // List purchased (confirmed, completed, or paid) bookings belonging to the current authenticated client.
    public function availableBookings(Request $request, \App\Http\Controllers\Api\ProfileController $profileApi)
    {
        [$user, $token] = $this->authenticatedClient($request);
        $url = config('services.booking_service.url');
        abort_unless($url, 503, 'Booking service is not configured.');
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(5)
                ->get(rtrim($url, '/') . '/api/bookings');
        } catch (ConnectionException $e) {
            abort(503, 'Booking service unavailable.');
        }
        abort_unless($response->successful(), 503, 'Could not retrieve bookings.');
        $payload = $response->json();
        $records = $payload['data'] ?? $payload['bookings'] ?? $payload;
        abort_unless(is_array($records), 503, 'Unexpected booking response.');
        $alreadyReviewed = Review::pluck('booking_id')->map(fn ($v) => (int) $v)->all();
        $paidIds = $this->paidBookingIds($token, (int) $user['id']);

        $available = collect($records)->filter(function ($b) use ($user, $alreadyReviewed, $paidIds) {
            if (!is_array($b)) {
                return false;
            }
            $bookingId = (int) ($b['id'] ?? 0);
            $status = (string) ($b['status'] ?? '');
            $isPurchased = in_array($status, ['confirmed', 'completed'], true)
                || ($status !== 'cancelled' && in_array($bookingId, $paidIds, true));

            return $isPurchased
                && (int) ($b['client_id'] ?? 0) === (int) $user['id']
                && filter_var($b['id'] ?? null, FILTER_VALIDATE_INT)
                && filter_var($b['photographer_id'] ?? null, FILTER_VALIDATE_INT)
                && !in_array($bookingId, $alreadyReviewed, true);
        })->map(function ($b) use ($profileApi, $token) {
            $photographerId = (int) $b['photographer_id'];
            $photographerName = null;
            $lookup = Request::create('/api/photographers/'.$photographerId.'/profile', 'GET');
            $lookup->headers->set('Authorization', 'Bearer '.$token);
            $pRes = $profileApi->photographerProfile($lookup, $photographerId);
            if ($pRes->isSuccessful()) {
                $pData = $pRes->getData(true);
                $photographerName = $pData['photographer']['name'] ?? null;
            }
            return [
                'id' => (int) $b['id'],
                'photographer_id' => $photographerId,
                'photographer_name' => $photographerName,
                'package_name' => $b['package']['name'] ?? ($b['package_name'] ?? null),
            ];
        })->values();

        return response()->json($available);
    }

    public function submit(Request $request, ReviewController $api)
    {
        [, $token] = $this->authenticatedClient($request);
        $apiRequest = Request::create('/api/reviews', 'POST',
            $request->only(['booking_id', 'photographer_id', 'rating', 'comment']));
        $apiRequest->headers->set('Authorization', 'Bearer ' . $token);
        $apiRequest->headers->set('Accept', 'application/json');
        return $api->store($apiRequest);
    }
}