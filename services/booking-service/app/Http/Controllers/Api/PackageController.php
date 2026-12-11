<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\PhotographyPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
class PackageController extends Controller
{
    private function publicImageUrl(string $path): string
    {
        $url = Storage::disk('public')->url($path);
        return str_starts_with($url, '/') ? rtrim((string) config('app.url'), '/') . $url : $url;
    }

    private function verifyPhotographer(Request $request, int $photographerId): void
    {
        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        abort_if($authUrl === '', 503, 'Authentication Service is not configured.');
        try {
            $response = Http::withToken($request->bearerToken())->acceptJson()->timeout(5)->get($authUrl.'/api/admin/photographers');
        } catch (ConnectionException) {
            abort(503, 'Authentication Service is unavailable.');
        }
        abort_unless($response->successful(), 503, 'Unable to verify the selected photographer.');
        $photographers = $response->json('photographers', []);
        $match = collect($photographers)->first(fn ($person) => (int) ($person['id'] ?? 0) === $photographerId);
        abort_unless($match && ($match['is_active'] ?? false), 422, 'Select an active photographer.');
    }

    public function index():JsonResponse{return response()->json(['data'=>PhotographyPackage::where('is_active',true)->orderBy('name')->get()]);}
    public function show(int $package):JsonResponse{return response()->json(['data'=>PhotographyPackage::where('is_active',true)->findOrFail($package)]);}
    public function store(Request $request):JsonResponse
    {
        $data=$request->validate([
            'name'=>['required','string','max:160'],
            'description'=>['nullable','string','max:5000'],
            'price'=>['required','numeric','min:0'],
            'duration'=>['required','integer','in:120,240,360'],
            'image_url'=>['nullable','string','max:2048','url'],
            'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'photographer_id'=>['required','integer','min:1'],
            'is_active'=>['sometimes','boolean'],
        ]);
        $this->verifyPhotographer($request, (int) $data['photographer_id']);
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('packages', 'public');
            abort_unless($path, 500, 'Unable to save the package image.');
            $data['image_url'] = $this->publicImageUrl($path);
        }
        unset($data['image']);
        $package=PhotographyPackage::create($data+['is_active'=>$data['is_active']??true]); return response()->json(['data'=>$package],201);
    }
    public function update(Request $request,int $package):JsonResponse
    {
        $data=$request->validate([
            'name'=>['sometimes','required','string','max:160'],
            'description'=>['sometimes','nullable','string','max:5000'],
            'price'=>['sometimes','required','numeric','min:0'],
            'duration'=>['sometimes','integer','in:120,240,360'],
            'image_url'=>['sometimes','nullable','string','max:2048','url'],
            'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'photographer_id'=>['sometimes','integer','min:1'],
            'is_active'=>['sometimes','boolean'],
        ]);
        if (isset($data['photographer_id'])) $this->verifyPhotographer($request, (int) $data['photographer_id']);
        $record=PhotographyPackage::findOrFail($package);
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('packages', 'public');
            abort_unless($path, 500, 'Unable to save the package image.');
            $data['image_url'] = $this->publicImageUrl($path);
        }
        unset($data['image']);
        $record->update($data);return response()->json(['data'=>$record->fresh()]);
    }
    public function destroy(Request $request, int $package):JsonResponse
    {
        $record = PhotographyPackage::query()->withCount('bookings')->findOrFail($package);
        abort_if($record->bookings_count > 0, 409, 'Packages with bookings cannot be deleted; deactivate the package instead.');
        $record->delete();

        return response()->json(['message' => 'Package deleted.']);
    }
}
