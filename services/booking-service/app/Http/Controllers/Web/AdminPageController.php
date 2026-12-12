<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\PhotographyPackage;
use App\Models\Availability;
use App\Models\Booking;
use App\Services\AuthDirectory;
use App\Support\CallsApi;
use Illuminate\Http\Request;

class AdminPageController extends Controller
{
    use CallsApi;

    // ---------------- Packages (admin) ----------------
    public function packages()
    {
        $photographers = AuthDirectory::photographers(session('token')) ?? collect();

        return view('admin.packages', [
            'packages' => Package::withCount('bookings')->orderBy('id')->get(),
            'photographers' => $photographers->where('is_active', true),
        ]);
    }

    public function storePackage(Request $request)
    {
        [$status, $json] = $this->callApi(
            PackageController::class,
            'store',
            $request->only('name', 'description', 'price', 'photographer_id', 'image_url', 'is_active'),
            'POST',
            [],
            $request->hasFile('image') ? ['image' => $request->file('image')] : [],
        );

        return $this->flash($status, $json, 'Package created successfully.');
    }

    public function updatePackage(Request $request, int $id)
    {
        [$status, $json] = $this->callApi(
            PackageController::class,
            'update',
            $request->only('name', 'description', 'price', 'photographer_id', 'image_url', 'is_active'),
            'PUT',
            [$id],
            $request->hasFile('image') ? ['image' => $request->file('image')] : [],
        );

        return $this->flash($status, $json, 'Package updated successfully.');
    }

    public function destroyPackage(int $id)
    {
        [$status, $json] = $this->callApi(PackageController::class, 'destroy', [], 'DELETE', [$id]);

        return $this->flash($status, $json, 'Package deleted successfully.');
    }

    public function togglePackage(int $id)
    {
        $package = Package::query()->findOrFail($id);
        [$status, $json] = $this->callApi(PackageController::class, 'update', ['is_active' => !$package->is_active], 'PATCH', [$id]);

        return $this->flash($status, $json, $package->is_active ? 'Package deactivated.' : 'Package activated.');
    }

    public function bookings(Request $request)
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,confirmed,completed,cancelled,failed'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $bookings = Booking::query()->with(['package', 'availability'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($search) use ($term) {
                    if (ctype_digit($term)) {
                        $search->whereKey((int) $term)->orWhere('client_id', (int) $term)->orWhere('photographer_id', (int) $term);
                    }
                });
            })
            ->latest()->paginate(25)->withQueryString();
        $photographerNames = (AuthDirectory::photographers(session('token')) ?? collect())
            ->mapWithKeys(fn ($photographer) => [(int) ($photographer['id'] ?? 0) => $photographer['name'] ?? ''])
            ->all();

        return view('admin.bookings', compact('bookings', 'filters', 'photographerNames'));
    }

    public function updateBooking(Request $request, int $id)
    {
        $data = $request->validate(['status' => ['required', 'in:confirmed,completed,cancelled']]);
        [$status, $json] = $this->callApi(\App\Http\Controllers\Api\BookingController::class, 'update', $data, 'PUT', [$id]);

        return $this->flash($status, $json, 'Booking updated successfully.');
    }

    // ---------------- Availability (admin, photographer) ----------------
    public function schedule()
    {
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        $slots = Availability::query()->with('package')->where('starts_at', '>', now())
            ->when(session('user.role') === 'photographer', fn ($query) => $query->where('photographer_id', (int) session('user.id')))
            ->withCount(['bookings', 'bookings as active_bookings_count' => fn ($query) => $query->whereIn('status', ['pending', 'confirmed', 'completed'])])->orderBy('starts_at')->get()
            ->map(fn (Availability $slot) => [
                'id' => $slot->id,
                'photographer_id' => $slot->photographer_id,
                'photographer_name' => $slot->photographer_name,
                'package_id' => $slot->package_id,
                'package_name' => $slot->package?->name,
                'starts_at' => $slot->starts_at->toIso8601String(),
                'ends_at' => $slot->ends_at->toIso8601String(),
                'duration_hours' => $slot->duration_hours,
                'is_booked' => $slot->active_bookings_count > 0,
            ])->all();

        $packages = PhotographyPackage::query()->where('is_active', true)
            ->when(session('user.role') === 'photographer', fn ($query) => $query->where('photographer_id', (int) session('user.id')))
            ->orderBy('name')->get(['id', 'name', 'photographer_id']);

        return view('admin.schedule', ['slots' => $slots, 'packages' => $packages]);
    }

    public function storeSlot(Request $request)
    {
        $rules = [
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'package_id' => ['required', 'integer', 'min:1'],
            'duration_hours' => ['required', 'integer', 'in:2,4,6'],
        ];
        $data = $request->validate($rules);
        $package = PhotographyPackage::query()->where('is_active', true)->findOrFail($data['package_id']);
        if (session('user.role') === 'photographer') {
            abort_unless((int) $package->photographer_id === (int) session('user.id'), 403, 'Choose one of your own packages.');
        }
        $input = [
            'package_id' => (int) $package->id,
            'starts_at' => $data['date'] . ' ' . $data['start_time'] . ':00',
            'ends_at' => $data['date'] . ' ' . $data['end_time'] . ':00',
            'duration_hours' => (int) $data['duration_hours'],
        ];
        $method = 'store';
        if (session('user.role') === 'admin') {
            $method = 'storeForPhotographer';
            $input['photographer_id'] = (int) $package->photographer_id;
        }
        [$status, $json] = $this->callApi(AvailabilityController::class, $method, $input);

        return $this->flash($status, $json, 'Availability created successfully.');
    }

    public function updateSlot(Request $request, int $id)
    {
        $rules = [
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'package_id' => ['required', 'integer', 'min:1'],
            'duration_hours' => ['required', 'integer', 'in:2,4,6'],
        ];
        $data = $request->validate($rules);
        $package = PhotographyPackage::query()->where('is_active', true)->findOrFail($data['package_id']);
        if (session('user.role') === 'photographer') {
            abort_unless((int) $package->photographer_id === (int) session('user.id'), 403, 'Choose one of your own packages.');
        }
        $input = [
            'package_id' => (int) $package->id,
            'starts_at' => $data['date'] . ' ' . $data['start_time'] . ':00',
            'ends_at' => $data['date'] . ' ' . $data['end_time'] . ':00',
            'duration_hours' => (int) $data['duration_hours'],
        ];

        $slot = Availability::query()->findOrFail($id);
        if (session('user.role') === 'photographer') {
            abort_unless((int) $slot->photographer_id === (int) session('user.id'), 403);
            [$status, $json] = $this->callApi(AvailabilityController::class, 'updateOwn', $input, 'PATCH', [$id]);
        } else {
            $input['photographer_id'] = (int) $package->photographer_id;
            [$status, $json] = $this->callApi(AvailabilityController::class, 'updateForPhotographer', $input, 'PATCH', [$id]);
        }

        return $this->flash($status, $json, 'Availability updated successfully.');
    }

    public function destroySlot(int $id)
    {
        $slot = Availability::query()->findOrFail($id);
        if (session('user.role') === 'photographer') {
            abort_unless((int) $slot->photographer_id === (int) session('user.id'), 403);
        }

        $method = session('user.role') === 'photographer' ? 'destroyOwn' : 'destroy';
        [$status, $json] = $this->callApi(AvailabilityController::class, $method, [], 'DELETE', [$id]);

        return $this->flash($status, $json, 'Availability deleted successfully.');
    }
}
