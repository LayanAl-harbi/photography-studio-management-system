<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\PhotographyPackage;
use App\Services\BookingCreationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AdminBookingController extends Controller
{
    public function index(): JsonResponse
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $bookings = Booking::query()->with([
            'package:id,name,price,duration',
            'availability:id,starts_at,ends_at,is_available',
        ])->latest()->get();

        return response()->json(['data' => $bookings]);
    }

    public function show(int $booking): JsonResponse
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $record = Booking::query()->with([
            'package:id,name,price,duration',
            'availability:id,starts_at,ends_at,is_available',
        ])->findOrFail($booking);

        return response()->json(['booking' => $record]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'min:1'],
            'package_id' => ['required', 'integer', 'min:1'],
            'availability_id' => ['required', 'integer', 'min:1'],
            'starts_at' => ['required', 'date'],
            'duration_hours' => ['required', 'integer', 'in:2,4,6'],
        ]);

        $this->verifyActiveClient($request, (int) $data['client_id']);

        $booking = app(BookingCreationService::class)->create(
            (int) $data['client_id'],
            (int) $data['package_id'],
            (int) $data['availability_id'],
            (string) $data['starts_at'],
            (int) $data['duration_hours'],
        );

        return response()->json([
            'message' => 'Booking created successfully.',
            'data' => $booking->load([
                'package:id,name,price,duration',
                'availability:id,starts_at,ends_at,is_available',
            ]),
        ], 201);
    }

    private function verifyActiveClient(Request $request, int $clientId): void
    {
        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        abort_if($authUrl === '', 503, 'Authentication Service is not configured.');

        try {
            $response = Http::withToken((string) $request->bearerToken())
                ->acceptJson()->timeout(5)->get($authUrl . '/api/admin/users');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }

        abort_unless($response->successful(), 503, 'Unable to verify the selected client.');
        $client = collect($response->json('users', []))->first(
            fn ($user) => (int) ($user['id'] ?? 0) === $clientId
                && ($user['role'] ?? null) === 'client'
                && (bool) ($user['is_active'] ?? false)
        );
        abort_unless($client, 422, 'Select an active client account.');
    }
}
