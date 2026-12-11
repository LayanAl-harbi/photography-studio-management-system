<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\Package;
use App\Support\CallsApi;
use Illuminate\Http\Request;

class BookingPageController extends Controller
{
    use CallsApi;

    // GET / -> package catalogue (public)
    public function home()
    {
        return view('home', [
            'packages' => Package::orderBy('id')->get()
        ]);
    }

    // GET /packages -> package catalogue
    public function packages()
    {
        return view('home', [
            'packages' => Package::orderBy('id')->get()
        ]);
    }

    // GET /book?package=ID&photographer_id=ID
    public function create(Request $request)
    {
        $packages = Package::orderBy('id')->get();

        $selected = $packages->firstWhere(
            'id',
            (int) $request->query('package')
        ) ?? $packages->first();

        $slots = Availability::where('is_booked', false)
            ->whereDate('date', '>=', now()->toDateString())
            ->when(
                $request->filled('photographer_id'),
                fn ($q) => $q->where(
                    'photographer_id',
                    (int) $request->query('photographer_id')
                )
            )
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->filter(
                fn ($s) => !$selected ||
                    (strtotime($s->end_time) - strtotime($s->start_time)) / 60 >= $selected->duration
            );

        $photographers = Availability::select(
            'photographer_id',
            'photographer_name'
        )->distinct()->get();

        return view('book.create', [
            'packages'       => $packages,
            'selected'       => $selected,
            'slotsByDate'    => $slots->groupBy(
                fn ($s) => $s->date->format('Y-m-d')
            ),
            'photographers'  => $photographers,
            'photographerId' => $request->query('photographer_id'),
        ]);
    }

    // POST /book
    public function store(Request $request)
    {
        [$status, $json] = $this->callApi(
            BookingController::class,
            'store',
            $request->only(
                'package_id',
                'availability_id',
                'client_id'
            )
        );

        if ($status === 201) {

            // Get the actual booking ID from the API response
            $bookingId = $json['booking']['id'] ?? null;

            if (!$bookingId) {
                return redirect('/my-bookings')
                    ->with(
                        'success',
                        __('Booking created successfully.')
                    );
            }

            // Redirect to Payment Service Cart
            return redirect()->away(
                rtrim((string) config('services.payment_service.url'), '/') . '/cart?booking_id=' . $bookingId
            );
        }

        return back()
            ->withInput()
            ->with(
                'error',
                __($json['message'] ?? 'Something went wrong.')
            );
    }

    // GET /my-bookings
    public function index()
    {
        [, $json] = $this->callApi(
            BookingController::class,
            'index',
            [],
            'GET'
        );

        return view('bookings.index', [
            'bookings' => $json['data'] ?? []
        ]);
    }

    // POST /bookings/{id}/cancel
    public function cancel(int $id)
    {
        [$status, $json] = $this->callApi(
            BookingController::class,
            'destroy',
            [],
            'DELETE',
            [$id]
        );

        return $this->flash(
            $status,
            $json,
            'Booking cancelled successfully.'
        );
    }

    // POST /bookings/{id}/status
    // Photographer / Admin
    public function updateStatus(Request $request, int $id)
    {
        [$status, $json] = $this->callApi(
            BookingController::class,
            'update',
            $request->only('status'),
            'PUT',
            [$id]
        );

        return $this->flash(
            $status,
            $json,
            'Booking updated successfully.'
        );
    }
}
