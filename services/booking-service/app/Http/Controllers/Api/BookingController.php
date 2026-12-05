<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\Package;
use App\Services\AuthDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    // GET /api/bookings
    // client -> own bookings | photographer -> assigned bookings | admin/service -> all
    public function index(Request $request): JsonResponse
    {
        $user  = $request->attributes->get('auth_user');
        $query = Booking::with(['package', 'availability'])->orderByDesc('id');

        if ($user['role'] === 'client') {
            $query->where('client_id', $user['id']);
        } elseif ($user['role'] === 'photographer') {
            $query->where('photographer_id', $user['id']);
        }

        if ($request->filled('status') && in_array($request->query('status'), Booking::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }

        return response()->json([
            'data' => $query->get()->map(fn (Booking $b) => $b->toApi())->values(),
        ]);
    }

    // GET /api/bookings/{id}   (Dana's Reviews service calls this)
    public function show(Request $request, int $id): JsonResponse
    {
        $booking = Booking::with(['package', 'availability'])->findOrFail($id);

        if (!$this->canView($request->attributes->get('auth_user'), $booking)) {
            return response()->json(['message' => 'You do not have permission to view this booking.'], 403);
        }

        return response()->json(['booking' => $booking->toApi()]);
    }

    // POST /api/bookings   (client, admin)
    public function store(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');

        $data = $request->validate([
            'package_id'      => ['required', 'integer', 'exists:packages,id'],
            'availability_id' => ['required', 'integer', 'exists:availabilities,id'],
            'client_id'       => [$user['role'] === 'admin' ? 'required' : 'nullable', 'integer', 'min:1'],
        ]);

        // A client always books for themselves. Admin-selected clients must exist
        // and be active in the Auth Service (the databases are intentionally separate).
        $clientId = $user['role'] === 'client' ? (int) $user['id'] : (int) $data['client_id'];
        if ($user['role'] === 'admin') {
            $client = AuthDirectory::activeClient($request->attributes->get('auth_token'), $clientId);
            if ($client === null) {
                return response()->json(['message' => 'Auth service unavailable or client could not be verified.'], 503);
            }
            if ($client === []) {
                return response()->json(['message' => 'client_id must belong to an active client account.'], 422);
            }
        }

        $package = Package::findOrFail($data['package_id']);

        $result = DB::transaction(function () use ($data, $clientId, $package) {
            // Lock the slot row so two people cannot take it at the same moment
            $slot = Availability::whereKey($data['availability_id'])->lockForUpdate()->first();

            if (!$slot) {
                return ['error' => 'The selected time slot no longer exists.', 'code' => 404];
            }
            if ($slot->is_booked) {
                return ['error' => 'This time slot is already booked.', 'code' => 409];
            }

            $start = Carbon::parse($slot->date->format('Y-m-d') . ' ' . $slot->start_time);
            if ($start->isPast()) {
                return ['error' => 'This time slot is in the past.', 'code' => 422];
            }

            $slotMinutes = Carbon::parse($slot->start_time)->diffInMinutes(Carbon::parse($slot->end_time));
            if ($slotMinutes < $package->duration) {
                return ['error' => "This slot ({$slotMinutes} min) is shorter than the package duration ({$package->duration} min).", 'code' => 422];
            }

            $booking = Booking::create([
                'client_id'       => $clientId,
                'photographer_id' => $slot->photographer_id,
                'package_id'      => $package->id,
                'availability_id' => $slot->id,
                'status'          => 'pending',
            ]);

            $slot->update(['is_booked' => true]);

            return ['booking' => $booking];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['code']);
        }

        return response()->json([
            'message' => 'Booking created successfully.',
            'booking' => $result['booking']->load(['package', 'availability'])->toApi(),
        ], 201);
    }

    // PUT /api/bookings/{id}   body: { "status": "confirmed|completed|cancelled" }
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $data = $request->validate(['status' => ['required', 'in:' . implode(',', Booking::STATUSES)]]);
        $newStatus = $data['status'];

        $allowed = match ($user['role']) {
            'admin'        => ['confirmed', 'completed', 'cancelled'],
            'photographer' => ['confirmed', 'completed'],
            'client'       => ['cancelled'],
            default        => [],
        };
        if (!in_array($newStatus, $allowed, true)) {
            return response()->json(['message' => "Your role cannot set the status to '{$newStatus}'."], 403);
        }

        $result = DB::transaction(function () use ($id, $user, $newStatus) {
            $booking = Booking::whereKey($id)->lockForUpdate()->firstOrFail();

            if (!$this->canView($user, $booking)) {
                return ['error' => 'You do not have permission to change this booking.', 'code' => 403];
            }

            if (!in_array($newStatus, Booking::TRANSITIONS[$booking->status] ?? [], true)) {
                return ['error' => "A {$booking->status} booking cannot become {$newStatus}.", 'code' => 422];
            }

            if ($newStatus === 'cancelled') {
                $slot = Availability::whereKey($booking->availability_id)->lockForUpdate()->first();
                if ($slot) {
                    $slot->update(['is_booked' => false]);
                }
            }

            $booking->update(['status' => $newStatus]);

            return ['booking' => $booking->fresh()->load(['package', 'availability'])];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['code']);
        }

        return response()->json([
            'message' => 'Booking updated successfully.',
            'booking' => $result['booking']->toApi(),
        ]);
    }

    // DELETE /api/bookings/{id}   -> cancel (record is kept for payments/reviews)
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');

        if (!in_array($user['role'], ['admin', 'client'], true)) {
            return response()->json(['message' => 'Only the booking client or an admin can cancel this booking.'], 403);
        }

        $result = DB::transaction(function () use ($id, $user) {
            $booking = Booking::whereKey($id)->lockForUpdate()->firstOrFail();

            if (!$this->canView($user, $booking)) {
                return ['error' => 'You can only cancel your own bookings.', 'code' => 403];
            }

            if (!in_array('cancelled', Booking::TRANSITIONS[$booking->status] ?? [], true)) {
                return ['error' => "A {$booking->status} booking cannot be cancelled.", 'code' => 422];
            }

            $slot = Availability::whereKey($booking->availability_id)->lockForUpdate()->first();
            if ($slot) {
                $slot->update(['is_booked' => false]);
            }

            $booking->update(['status' => 'cancelled']);

            return ['booking' => $booking->fresh()->load(['package', 'availability'])];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], $result['code']);
        }

        return response()->json([
            'message' => 'Booking cancelled successfully.',
            'booking' => $result['booking']->toApi(),
        ]);
    }

    private function canView(array $user, Booking $booking): bool
    {
        return match ($user['role']) {
            'admin', 'service' => true,
            'client'           => $booking->client_id === (int) $user['id'],
            'photographer'     => $booking->photographer_id === (int) $user['id'],
            default            => false,
        };
    }
}
