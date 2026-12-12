<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BookingPaymentVerifier
{
    public function verify(
        string $token,
        string $role,
        int $bookingId,
        int $clientId,
        float $amount,
        string $packageName,
        string $expectedStatus
    ): array {
        $base = rtrim((string) config('services.booking_service.url'), '/');
        abort_if($base === '', 503, 'Booking Service is not configured.');
        $path = $role === 'admin'
            ? '/api/admin/bookings/' . $bookingId
            : '/api/bookings/' . $bookingId;

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(5)->get($base . $path);
        } catch (ConnectionException) {
            Log::warning('Booking Service connection failed during payment verification.', ['service' => 'Booking', 'endpoint' => $path, 'error' => 'Connection or timeout']);
            abort(503, 'Booking Service is unavailable; payment was not recorded.');
        }

        if (in_array($response->status(), [403, 404], true)) {
            abort($response->status(), 'This booking could not be accessed for payment.');
        }
        if (!$response->successful()) {
            Log::warning('Booking Service rejected payment verification request.', ['service' => 'Booking', 'endpoint' => $path, 'status' => $response->status(), 'error' => $response->json('message')]);
            abort($response->serverError() ? 503 : 502, 'Booking Service could not verify the payment.');
        }
        $booking = $response->json('booking') ?? $response->json();
        abort_unless(
            is_array($booking)
            && (int) ($booking['id'] ?? 0) === $bookingId
            && (int) ($booking['client_id'] ?? 0) === $clientId
            && ($booking['status'] ?? null) === $expectedStatus
            && is_array($booking['package'] ?? null)
            && (string) ($booking['package']['name'] ?? '') === $packageName
            && number_format((float) ($booking['price'] ?? $booking['package']['price'] ?? -1), 2, '.', '') === number_format($amount, 2, '.', ''),
            422,
            'Booking status, client, package, or amount does not match the verified checkout.'
        );

        return $booking;
    }
}
