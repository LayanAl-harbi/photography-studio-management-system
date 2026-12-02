<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\Package;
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

        // A client always books for themselves
        $clientId = $user['role'] === 'client' ? (int) $user['id'] : (int) $data['client_id'];
        $package  = Package::findOrFail($data['package_id']);

        $result = DB::transaction(function () use ($data, $clientId, $package) {
            // Lock the slot row so two people cannot take it at the same moment
            $slot = Availability::whereKey($data['availability_id'])->lockForUpdate()->first();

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
        $user    = $request->attributes->get('auth_user');
        $booking = Booking::findOrFail($id);

        if (!$this->canView($user, $booking)) {
            return response()->json(['message' => 'You do not have permission to change this booking.'], 403);
        }

        $data = $request->validate(['status' => ['required', 'in:' . implode(',', Booking::STATUSES)]]);
        $new  = $data['status'];

        // Who may set which status (matches the RBAC matrix)
        $allowed = match ($user['role']) {
            'admin'        => ['confirmed', 'completed', 'cancelled'],
            'photographer' => ['confirmed', 'completed'],   // photographers cannot cancel
            'client'       => ['cancelled'],                // clients can only cancel their own
            default        => [],
        };
        if (!in_array($new, $allowed, true)) {
            return response()->json(['message' => "Your role cannot set the status to '{$new}'."], 403);
        }

        if (!in_array($new, Booking::TRANSITIONS[$booking->status], true)) {
            return response()->json(['message' => "A {$booking->status} booking cannot become {$new}."], 422);
        }

        DB::transaction(function () use ($booking, $new) {
            $booking->update(['status' => $new]);
            if ($new === 'cancelled') {
                Availability::whereKey($booking->availability_id)->update(['is_booked' => false]); // free the slot
            }
        });

        return response()->json([
            'message' => 'Booking updated successfully.',
            'booking' => $booking->fresh()->load(['package', 'availability'])->toApi(),
        ]);
    }

    // DELETE /api/bookings/{id}   -> cancel (record is kept for payments/reviews)
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user    = $request->attributes->get('auth_user');
        $booking = Booking::findOrFail($id);

        if ($user['role'] === 'client' && $booking->client_id !== (int) $user['id']) {
            return response()->json(['message' => 'You can only cancel your own bookings.'], 403);
        }
        if (!in_array('cancelled', Booking::TRANSITIONS[$booking->status], true)) {
            return response()->json(['message' => "A {$booking->status} booking cannot be cancelled."], 422);
        }

        DB::transaction(function () use ($booking) {
            $booking->update(['status' => 'cancelled']);
            Availability::whereKey($booking->availability_id)->update(['is_booked' => false]);
        });

        return response()->json([
            'message' => 'Booking cancelled successfully.',
            'booking' => $booking->fresh()->load(['package', 'availability'])->toApi(),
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
