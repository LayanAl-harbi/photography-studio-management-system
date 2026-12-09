<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
class AvailabilityController extends Controller
{
    public function index(Request $request):JsonResponse{$data=$request->validate(['photographer_id'=>['required','integer','min:1'],'from'=>['sometimes','date']]);$slots=Availability::where('photographer_id',$data['photographer_id'])->where('is_available',true)->where('starts_at','>',now())->when(isset($data['from']),fn($q)=>$q->where('starts_at','>=',$data['from']))->whereNotIn('id',Booking::select('availability_id'))->orderBy('starts_at')->get();return response()->json(['data'=>$slots]);}
    public function adminIndex(Request $request): JsonResponse
    {
        $data = $request->validate(['photographer_id' => ['sometimes', 'integer', 'min:1']]);
        $slots = Availability::query()->where('starts_at', '>', now())
            ->when(isset($data['photographer_id']), fn ($query) => $query->where('photographer_id', $data['photographer_id']))
            ->withCount('bookings')->orderBy('starts_at')->get();

        return response()->json(['data' => $slots]);
    }

    public function storeForPhotographer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'photographer_id' => ['required', 'integer', 'min:1'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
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

        $overlap = Availability::query()->where('photographer_id', $data['photographer_id'])
            ->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists();
        if ($overlap) {
            return response()->json(['message' => 'This time overlaps an existing availability slot.'], 422);
        }

        $slot = Availability::query()->create([
            'photographer_id' => (int) $data['photographer_id'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'is_available' => true,
        ]);

        return response()->json(['data' => $slot], 201);
    }
    public function store(Request $request):JsonResponse
    {
        $data=$request->validate(['starts_at'=>['required','date','after:now'],'ends_at'=>['required','date','after:starts_at']]);
        $data['photographer_id']=(int)$request->attributes->get('authenticated_user')['id'];$data['is_available']=true;
        $overlap = Availability::where('photographer_id', $data['photographer_id'])
            ->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists();
        if ($overlap) return response()->json(['message' => 'This time overlaps an existing availability slot.'], 422);
        $slot=Availability::create($data);return response()->json(['data'=>$slot],201);
    }
}
