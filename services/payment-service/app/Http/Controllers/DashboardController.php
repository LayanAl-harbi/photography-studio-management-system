<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $token = (string) $request->bearerToken();
        abort_if($token === '', 401, 'Authentication required.');

        $bookings = $this->serviceList('services.booking_service.url', '/api/admin/bookings', $token, 'data');
        $packages = $this->serviceList('services.booking_service.url', '/api/packages', $token, 'data');
        $users = $this->serviceList('services.auth_service.url', '/api/admin/users', $token, 'users');
        $photographers = $this->serviceList('services.auth_service.url', '/api/admin/photographers', $token, 'photographers');
        $reviews = $this->serviceList('services.profiles_service.url', '/api/reviews', $token, null);

        $bookingRows = collect($bookings);
        $packageMap = collect($packages)->keyBy('id');
        $photographerMap = collect($photographers)->keyBy('id');
        $ratings = collect($reviews)->groupBy('photographer_id')
            ->map(fn (Collection $rows) => $rows->avg('rating'));

        $photographerStats = $bookingRows->groupBy('photographer_id')
            ->map(function (Collection $rows, $id) use ($photographerMap, $ratings) {
                $person = $photographerMap->get($id, []);
                return [
                    'id' => (int) $id,
                    'name' => $person['name'] ?? ('Photographer #' . $id),
                    'sessions' => $rows->count(),
                    'rating' => $ratings->get($id),
                ];
            })->sortByDesc('sessions')->values();
        $maxPhotographerBookings = max(1, (int) $photographerStats->max('sessions'));
        $photographerStats = $photographerStats->map(fn (array $person) => $person + [
            'percent' => (int) round(($person['sessions'] / $maxPhotographerBookings) * 100),
        ])->values();

        $packageStats = $bookingRows->groupBy('package_id')
            ->map(function (Collection $rows, $id) use ($packageMap) {
                $package = $packageMap->get($id, []);
                return [
                    'id' => (int) $id,
                    'name' => $package['name'] ?? ('Package #' . $id),
                    'price' => isset($package['price']) ? (float) $package['price'] : null,
                    'count' => $rows->count(),
                ];
            })->sortByDesc('count')->values();
        $maxPackageBookings = max(1, (int) $packageStats->max('count'));
        $packageStats = $packageStats->map(fn (array $package) => $package + [
            'percent' => (int) round(($package['count'] / $maxPackageBookings) * 100),
        ])->values();

        $requestedTimes = $bookingRows->map(function (array $booking) {
            $availability = $booking['availability'] ?? [];
            $startsAt = $availability['starts_at'] ?? null;
            $endsAt = $availability['ends_at'] ?? null;
            abort_unless($startsAt && $endsAt, 503, 'Booking Service returned a booking without its availability time.');

            return date('H:i', strtotime($startsAt)) . '–' . date('H:i', strtotime($endsAt));
        })->countBy()->sortDesc()->take(3)
            ->map(fn (int $count, string $slot) => ['slot' => $slot, 'count' => $count])->values();

        $payments = Payment::query();
        $paidPayments = (clone $payments)->where('status', 'paid');
        $paymentSummary = [
            'total_revenue' => (float) (clone $paidPayments)->sum('amount'),
            'total_transactions' => (int) (clone $payments)->count(),
            'paid_transactions' => (int) (clone $payments)->where('status', 'paid')->count(),
            'unpaid_transactions' => (int) (clone $payments)->where('status', 'unpaid')->count(),
            'refunded_transactions' => (int) (clone $payments)->where('status', 'refunded')->count(),
        ];

        $topPhotographer = $photographerStats->first();
        $popularPackage = $packageStats->first();

        return response()->json([
            'contract_version' => 1,
            'source' => 'live',
            'booking_summary' => [
                'total' => $bookingRows->count(),
                'pending' => $bookingRows->where('status', 'pending')->count(),
                'completed' => $bookingRows->where('status', 'completed')->count(),
            ],
            'requested_times' => $requestedTimes,
            'top_photographer' => $topPhotographer,
            'popular_package' => $popularPackage,
            'packages' => $packageStats,
            'active_packages' => count($packages),
            'photographers' => $photographerStats,
            'staff_count' => collect($photographers)->where('is_active', true)->count(),
            'payment_summary' => $paymentSummary,
            'source_counts' => [
                'bookings' => $bookingRows->count(),
                'packages' => count($packages),
                'users' => count($users),
                'photographers' => count($photographers),
                'reviews' => count($reviews),
            ],
        ]);
    }

    public function summary(Request $request)
    {
        return $this->stats($request);
    }

    private function serviceList(string $serviceKey, string $path, string $token, ?string $rootKey): array
    {
        $base = rtrim((string) config($serviceKey), '/');
        abort_if($base === '', 503, 'A dashboard service URL is not configured.');

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(5)->get($base . $path);
        } catch (ConnectionException) {
            abort(503, 'Dashboard data is unavailable because a required service could not be reached.');
        }

        abort_unless($response->successful(), 503, 'Dashboard data is unavailable because a required service returned an error.');
        $json = $response->json();
        $data = $rootKey === null ? $json : ($json[$rootKey] ?? null);
        abort_unless(is_array($data) && array_is_list($data), 503, 'Dashboard data is unavailable because a service returned an unexpected response format.');

        return $data;
    }
}
