<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    // GET /api/packages  (public: clients browse, dashboard reads)
    public function index(): JsonResponse
    {
        return response()->json(['data' => Package::orderBy('id')->get()]);
    }

    // GET /api/packages/{id}
    public function show(int $id): JsonResponse
    {
        return response()->json(['package' => Package::findOrFail($id)]);
    }

    // POST /api/packages  (admin)
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price'       => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'duration'    => ['required', 'integer', 'min:15', 'max:1440'], // minutes
        ]);

        $package = Package::create($data);

        return response()->json(['message' => 'Package created successfully.', 'package' => $package], 201);
    }

    // PUT /api/packages/{id}  (admin)
    public function update(Request $request, int $id): JsonResponse
    {
        $package = Package::findOrFail($id);

        $data = $request->validate([
            'name'        => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'price'       => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999.99'],
            'duration'    => ['sometimes', 'required', 'integer', 'min:15', 'max:1440'],
        ]);

        $package->update($data);

        return response()->json(['message' => 'Package updated successfully.', 'package' => $package->fresh()]);
    }

    // DELETE /api/packages/{id}  (admin)
    public function destroy(int $id): JsonResponse
    {
        $package = Package::findOrFail($id);

        if ($package->bookings()->exists()) {
            return response()->json([
                'message' => 'This package has bookings and cannot be deleted.',
            ], 409);
        }

        $package->delete();

        return response()->json(['message' => 'Package deleted successfully.']);
    }
}
