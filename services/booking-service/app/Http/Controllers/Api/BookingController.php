<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $clientId = (int) $request->attributes->get('authenticated_client')['id'];
        return response()->json(['data' => Booking::where('client_id', $clientId)->latest()->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'min:1'],
            'availability_id' => ['required', 'integer', 'min:1'],
        ]);
        $clientId = (int) $request->attributes->get('authenticated_client')['id'];
        $booking = app(\App\Services\BookingCreationService::class)->create(
            $clientId,
            (int) $data['package_id'],
            (int) $data['availability_id'],
        );

        return response()->json(['message' => 'Booking created successfully.', 'data' => $booking], 201);
    }
}

