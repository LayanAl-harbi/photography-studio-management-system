<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Services\AuthDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    // GET /api/availabilities?photographer_id=&date=&available=1
    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');

        $query = Availability::query();

        if ($request->filled('photographer_id')) {
            $query->where('photographer_id', (int) $request->query('photographer_id'));
        }
        if ($request->filled('date')) {
            $query->whereDate('date', $request->query('date'));
        }

        // Clients only ever see free, upcoming slots.
        // Admin/photographer can pass available=0 to also see booked ones.
        $onlyFree = $user['role'] === 'client' || filter_var($request->query('available', true), FILTER_VALIDATE_BOOLEAN);
        if ($onlyFree) {
            $query->where('is_booked', false)->whereDate('date', '>=', now()->toDateString());
        }

        // A photographer manages only their own schedule
        if ($user['role'] === 'photographer' && !$request->filled('photographer_id')) {
            $query->where('photographer_id', $user['id']);
        }

        return response()->json([
            'data' => $query->orderBy('date')->orderBy('start_time')->get(),
        ]);
    }

    // POST /api/availabilities  (admin, photographer)
    public function store(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');

        $data = $request->validate([
            'photographer_id' => [$user['role'] === 'admin' ? 'required' : 'nullable', 'integer', 'min:1'],
            'date'            => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'      => ['required', 'date_format:H:i'],
            'end_time'        => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        // A photographer can only create slots for themselves
        if ($user['role'] === 'photographer') {
            $data['photographer_id']   = $user['id'];
            $data['photographer_name'] = $user['name'] ?? null;
        } else {
            $photographers = AuthDirectory::photographers($request->attributes->get('auth_token'));
            if ($photographers === null) {
                return response()->json(['message' => 'Auth service unavailable.'], 503);
            }
            $match = $photographers->first(fn ($p) => (int) ($p['id'] ?? 0) === (int) $data['photographer_id'] && ($p['is_active'] ?? false));
            if (!$match) {
                return response()->json(['message' => 'photographer_id is not an active photographer account.'], 422);
            }
            $data['photographer_name'] = $match['name'] ?? null;
        }

        if ($this->overlaps($data['photographer_id'], $data['date'], $data['start_time'], $data['end_time'])) {
            return response()->json(['message' => 'This slot overlaps an existing slot for the photographer.'], 422);
        }

        $slot = Availability::create($data + ['is_booked' => false]);

        return response()->json(['message' => 'Availability created successfully.', 'availability' => $slot], 201);
    }

    // PUT /api/availabilities/{id}  (admin, photographer-own)
    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $slot = Availability::findOrFail($id);

        if ($user['role'] === 'photographer' && $slot->photographer_id !== (int) $user['id']) {
            return response()->json(['message' => 'You can only edit your own availability.'], 403);
        }
        if ($slot->is_booked) {
            return response()->json(['message' => 'A booked slot cannot be changed.'], 409);
        }

        $data = $request->validate([
            'date'       => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'end_time'   => ['sometimes', 'required', 'date_format:H:i'],
        ]);

        $date  = $data['date']       ?? $slot->date->format('Y-m-d');
        $start = $data['start_time'] ?? substr($slot->start_time, 0, 5);
        $end   = $data['end_time']   ?? substr($slot->end_time, 0, 5);

        if ($end <= $start) {
            return response()->json(['message' => 'end_time must be after start_time.'], 422);
        }
        if ($this->overlaps($slot->photographer_id, $date, $start, $end, $slot->id)) {
            return response()->json(['message' => 'This slot overlaps an existing slot for the photographer.'], 422);
        }

        $slot->update(['date' => $date, 'start_time' => $start, 'end_time' => $end]);

        return response()->json(['message' => 'Availability updated successfully.', 'availability' => $slot->fresh()]);
    }

    // DELETE /api/availabilities/{id}  (admin, photographer-own)
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $slot = Availability::findOrFail($id);

        if ($user['role'] === 'photographer' && $slot->photographer_id !== (int) $user['id']) {
            return response()->json(['message' => 'You can only delete your own availability.'], 403);
        }
        if ($slot->is_booked || $slot->bookings()->exists()) {
            return response()->json(['message' => 'A slot with bookings cannot be deleted.'], 409);
        }

        $slot->delete();

        return response()->json(['message' => 'Availability deleted successfully.']);
    }

    private function overlaps(int $photographerId, string $date, string $start, string $end, ?int $ignoreId = null): bool
    {
        return Availability::where('photographer_id', $photographerId)
            ->whereDate('date', $date)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $end . ':00')
            ->where('end_time', '>', $start . ':00')
            ->exists();
    }
}
