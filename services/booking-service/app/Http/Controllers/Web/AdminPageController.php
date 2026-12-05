<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Services\AuthDirectory;
use App\Support\CallsApi;
use Illuminate\Http\Request;

class AdminPageController extends Controller
{
    use CallsApi;

    // ---------------- Packages (admin) ----------------
    public function packages()
    {
        return view('admin.packages', ['packages' => Package::withCount('bookings')->orderBy('id')->get()]);
    }

    public function storePackage(Request $request)
    {
        [$status, $json] = $this->callApi(PackageController::class, 'store', $request->only('name', 'description', 'price', 'duration'));

        return $this->flash($status, $json, 'Package created successfully.');
    }

    public function updatePackage(Request $request, int $id)
    {
        [$status, $json] = $this->callApi(PackageController::class, 'update', $request->only('name', 'description', 'price', 'duration'), 'PUT', [$id]);

        return $this->flash($status, $json, 'Package updated successfully.');
    }

    public function destroyPackage(int $id)
    {
        [$status, $json] = $this->callApi(PackageController::class, 'destroy', [], 'DELETE', [$id]);

        return $this->flash($status, $json, 'Package deleted successfully.');
    }

    // ---------------- Availability (admin, photographer) ----------------
    public function schedule()
    {
        [, $json] = $this->callApi(AvailabilityController::class, 'index', ['available' => 0], 'GET');

        $photographers = session('user.role') === 'admin'
            ? (AuthDirectory::photographers(session('token')) ?? collect())->where('is_active', true)
            : collect();

        return view('admin.schedule', ['slots' => $json['data'] ?? [], 'photographers' => $photographers]);
    }

    public function storeSlot(Request $request)
    {
        [$status, $json] = $this->callApi(AvailabilityController::class, 'store', $request->only('photographer_id', 'date', 'start_time', 'end_time'));

        return $this->flash($status, $json, 'Availability created successfully.');
    }

    public function destroySlot(int $id)
    {
        [$status, $json] = $this->callApi(AvailabilityController::class, 'destroy', [], 'DELETE', [$id]);

        return $this->flash($status, $json, 'Availability deleted successfully.');
    }
}
