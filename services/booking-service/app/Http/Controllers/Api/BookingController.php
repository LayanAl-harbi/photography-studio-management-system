<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $clientId = (int) $request->attributes->get('authenticated_client')['id'];
        return response()->json(['data' => Booking::with(['package', 'availability'])->where('client_id', $clientId)->latest()->get()]);
    }

    public function show(Request $request, int $booking): JsonResponse
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $clientId = (int) $request->attributes->get('authenticated_client')['id'];
        $record = Booking::with(['package', 'availability'])->findOrFail($booking);

        abort_unless((int) $record->client_id === $clientId, 403, 'You cannot view another client booking.');

        return response()->json(['booking' => $record]);
    }

    public function update(Request $request, int $booking): JsonResponse
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $data = $request->validate(['status' => ['required', 'in:' . implode(',', Booking::STATUSES)]]);
        $user = $request->attributes->get('auth_user');

        return DB::transaction(function () use ($booking, $data, $user): JsonResponse {
            $record = Booking::query()->lockForUpdate()->findOrFail($booking);
            $role = $user['role'] ?? null;
            $userId = (int) ($user['id'] ?? 0);
            $next = $data['status'];
            $allowed = match ($role) {
                'admin' => true,
                'client' => $record->client_id === $userId && in_array($next, ['confirmed', 'cancelled'], true),
                'photographer' => $record->photographer_id === $userId && in_array($next, ['confirmed', 'completed'], true),
                default => false,
            };

            abort_unless($allowed, 403, 'You cannot change this booking.');
            if (!($role === 'client' && $record->status === 'pending' && $next === 'confirmed')) {
                abort_unless(in_array($next, Booking::TRANSITIONS[$record->status] ?? [], true), 409, 'This booking status transition is not allowed.');
            }

            $record->update(['status' => $next, 'expires_at' => null]);
            return response()->json(['booking' => $record->fresh()]);
        });
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'min:1'],
            'availability_id' => ['required', 'integer', 'min:1'],
            'starts_at' => ['required', 'date'],
            'duration_hours' => ['required', 'integer', 'in:2,4,6'],
        ]);
        $clientId = (int) $request->attributes->get('authenticated_client')['id'];
        $booking = app(\App\Services\BookingCreationService::class)->create(
            $clientId,
            (int) $data['package_id'],
            (int) $data['availability_id'],
            (string) $data['starts_at'],
            (int) $data['duration_hours'],
        );

        return response()->json(['message' => 'Booking created successfully.', 'data' => $booking], 201);
    }
}
