<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\PhotographyPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class AvailabilityController extends Controller
{
    public function index(Request $request):JsonResponse
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $data=$request->validate([
            'photographer_id'=>['required','integer','min:1'],
            'from'=>['sometimes','date'],
            'duration_hours'=>['sometimes','integer','in:2,4,6'],
            'package_id'=>['sometimes','integer','min:1'],
        ]);
        $packageId = isset($data['package_id']) ? (int) $data['package_id'] : null;
        if ($packageId !== null) {
            $package = PhotographyPackage::query()->where('is_active', true)->findOrFail($packageId);
            abort_unless((int) $package->photographer_id === (int) $data['photographer_id'], 422, 'The selected package belongs to another photographer.');
        }
        if (isset($data['duration_hours'])) {
            $slots = app(\App\Services\AvailabilitySlotService::class)->forPhotographer((int)$data['photographer_id'], (int)$data['duration_hours'], $packageId);
            if (isset($data['from'])) {
                $slots = array_values(array_filter($slots, fn ($slot) => $slot['starts_at'] >= $data['from']));
            }
            return response()->json(['data'=>$slots]);
        }
        $slots=Availability::where('photographer_id',$data['photographer_id'])->where('is_available',true)
            ->when($packageId !== null, fn ($query) => $query->where(fn ($available) => $available->where('package_id', $packageId)->orWhereNull('package_id')))
            ->orderBy('starts_at')->get();
        return response()->json(['data'=>$slots]);
    }
    public function adminIndex(Request $request): JsonResponse
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $data = $request->validate(['photographer_id' => ['sometimes', 'integer', 'min:1']]);
        $slots = Availability::query()->where('starts_at', '>', now())
            ->when(isset($data['photographer_id']), fn ($query) => $query->where('photographer_id', $data['photographer_id']))
            ->withCount('bookings')->orderBy('starts_at')->get();

        return response()->json(['data' => $slots]);
    }

    public function ownIndex(Request $request): JsonResponse
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $user = $request->attributes->get('authenticated_user');
        $slots = Availability::query()->where('photographer_id', (int) $user['id'])
            ->withCount('bookings')->orderBy('starts_at')->get();

        return response()->json(['data' => $slots]);
    }

    public function storeForPhotographer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'photographer_id' => ['required', 'integer', 'min:1'],
            'package_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'duration_hours' => ['sometimes', 'nullable', 'integer', 'in:2,4,6'],
        ]);

        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        abort_if($authUrl === '', 503, 'Authentication Service is not configured.');
        try {
            $response = Http::withToken((string) $request->bearerToken())->acceptJson()->timeout(5)
                ->get($authUrl . '/api/admin/photographers');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($response->successful(), 503, 'Unable to verify the selected photographer.');
        $photographer = collect($response->json('photographers', []))->first(
            fn ($user) => (int) ($user['id'] ?? 0) === (int) $data['photographer_id']
                && (bool) ($user['is_active'] ?? false)
        );
        abort_unless($photographer, 422, 'Select an active photographer.');
        $package = isset($data['package_id']) ? PhotographyPackage::query()->where('is_active', true)->findOrFail($data['package_id']) : null;
        if ($package) abort_unless((int) $package->photographer_id === (int) $data['photographer_id'], 422, 'The selected package belongs to another photographer.');

        $slot = app(\App\Services\AvailabilitySchedulingService::class)->create((int) $data['photographer_id'], [
            'photographer_name' => $photographer['name'] ?? null,
            'package_id' => $package?->id,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'duration_hours' => $data['duration_hours'] ?? null,
            'is_available' => true,
        ]);

        return response()->json(['data' => $slot], 201);
    }

    public function updateForPhotographer(Request $request, int $availability): JsonResponse
    {
        $slot = Availability::query()->findOrFail($availability);

        $data = $request->validate([
            'photographer_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'package_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'duration_hours' => ['sometimes', 'nullable', 'integer', 'in:2,4,6'],
        ]);

        $photographerId = (int) ($data['photographer_id'] ?? $slot->photographer_id);
        $packageId = isset($data['package_id']) ? (int) $data['package_id'] : $slot->package_id;
        $startsAt = $data['starts_at'] ?? $slot->starts_at;
        $endsAt = $data['ends_at'] ?? $slot->ends_at;

        if (isset($data['photographer_id'])) {
            $authUrl = rtrim((string) config('services.auth_service.url'), '/');
            abort_if($authUrl === '', 503, 'Authentication Service is not configured.');
            try {
                $response = Http::withToken((string) $request->bearerToken())->acceptJson()->timeout(5)
                    ->get($authUrl . '/api/admin/photographers');
            } catch (ConnectionException) {
                abort(503, 'Authentication Service is unavailable.');
            }
            abort_unless($response->successful(), 503, 'Unable to verify the selected photographer.');
            $photographer = collect($response->json('photographers', []))->first(
                fn ($user) => (int) ($user['id'] ?? 0) === $photographerId && (bool) ($user['is_active'] ?? false)
            );
            abort_unless($photographer, 422, 'Select an active photographer.');
            $data['photographer_name'] = $photographer['name'] ?? null;
        }
        if ($packageId !== null) {
            $package = PhotographyPackage::query()->where('is_active', true)->findOrFail($packageId);
            abort_unless((int) $package->photographer_id === $photographerId, 422, 'The selected package belongs to another photographer.');
        }

        $updated = app(\App\Services\AvailabilitySchedulingService::class)->update($slot, $photographerId, [
            'photographer_name' => $data['photographer_name'] ?? $slot->photographer_name,
            'package_id' => $packageId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'duration_hours' => $data['duration_hours'] ?? $slot->duration_hours,
        ]);

        return response()->json(['data' => $updated], 200);
    }

    public function updateOwn(Request $request, int $availability): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');
        $data = $request->validate([
            'package_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'duration_hours' => ['sometimes', 'nullable', 'integer', 'in:2,4,6'],
        ]);

        $slot = Availability::query()->findOrFail($availability);
        $packageId = isset($data['package_id']) ? (int) $data['package_id'] : $slot->package_id;
        if ($packageId !== null) {
            $package = PhotographyPackage::query()->where('is_active', true)->findOrFail($packageId);
            abort_unless((int) $package->photographer_id === (int) $user['id'], 422, 'The selected package belongs to another photographer.');
            $data['package_id'] = $packageId;
        }
        $updated = app(\App\Services\AvailabilitySchedulingService::class)->update(
            $slot,
            (int) $user['id'],
            $data,
            (int) $user['id'],
        );
        return response()->json(['data' => $updated], 200);
    }

    public function destroyOwn(Request $request, int $availability): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');

        return DB::transaction(function () use ($availability, $user): JsonResponse {
            $slot = Availability::query()->lockForUpdate()->findOrFail($availability);
            abort_unless((int) $slot->photographer_id === (int) $user['id'], 403, 'You can only delete your own availability.');
            abort_if($slot->bookings()->exists(), 409, 'A booked availability cannot be deleted.');
            $slot->delete();

            return response()->json(['message' => 'Availability deleted.']);
        });
    }

    public function destroy(Request $request, int $availability): JsonResponse
    {
        DB::transaction(function () use ($availability): void {
            $slot = Availability::query()->lockForUpdate()->findOrFail($availability);
            abort_if($slot->bookings()->exists(), 409, 'A booked availability cannot be deleted.');
            $slot->delete();
        });

        return response()->json(['message' => 'Availability deleted.']);
    }
    public function store(Request $request):JsonResponse
    {
        $data=$request->validate([
            'package_id'=>['sometimes','nullable','integer','min:1'],
            'starts_at'=>['required','date','after:now'],
            'ends_at'=>['required','date','after:starts_at'],
            'duration_hours'=>['sometimes','nullable','integer','in:2,4,6'],
        ]);
        $user = $request->attributes->get('authenticated_user');
        if (isset($data['package_id'])) {
            $package = PhotographyPackage::query()->where('is_active', true)->findOrFail($data['package_id']);
            abort_unless((int) $package->photographer_id === (int) $user['id'], 422, 'The selected package belongs to another photographer.');
        }
        $data['photographer_id']=(int)$user['id'];$data['photographer_name']=$user['name'] ?? null;$data['is_available']=true;
        $slot = app(\App\Services\AvailabilitySchedulingService::class)->create((int) $data['photographer_id'], $data);
        return response()->json(['data' => $slot], 201);
    }
}
