<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    public function stats(Request $request): JsonResponse
    {
        return response()->json($this->buildMetrics($request->bearerToken()));
    }

    public function summary(Request $request): JsonResponse
    {
        return response()->json($this->buildMetrics($request->bearerToken()));
    }

    public function publicInsights(Request $request): JsonResponse
    {
        return response()->json($this->buildMetrics($request->bearerToken()));
    }

    private function buildMetrics(?string $token = null): array
    {
        $bookingUrl = rtrim((string) config('services.booking_service.url'), '/');
        $authUrl = rtrim((string) config('services.auth_service.url'), '/');
        $profilesUrl = rtrim((string) config('services.profiles_service.url'), '/');

        // 1. Live Payment Metrics from local Payment_db
        $totalTransactions = Payment::count();
        $paidTransactions = Payment::where('status', 'paid')->count();
        $unpaidTransactions = Payment::where('status', '!=', 'paid')->count();
        $totalRevenue = (float) Payment::where('status', 'paid')->sum('amount');
        $paidBookingIds = Payment::where('status', 'paid')
            ->pluck('booking_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        // 2. Fetch live packages and admin bookings from booking-service (8001)
        $packages = $this->fetchJson($bookingUrl . '/api/packages');
        $bookings = $token
            ? $this->fetchJson($bookingUrl . '/api/admin/bookings', $token)
            : [];

        // 3. Fetch live active photographers from auth-service (8002)
        $photographersList = collect($this->fetchJson($authUrl . '/api/photographers'))->values();

        // 4. Fetch live reviews from profiles-reviews-service (8003)
        $reviews = $this->fetchJson($profilesUrl . '/api/reviews');

        // Normalize bookings (excluding cancelled/expired from active demand counts)
        $bookingCollection = collect($bookings)->map(function ($b) use ($paidBookingIds) {
            $id = (int) ($b['id'] ?? 0);
            $rawStatus = strtolower((string) ($b['status'] ?? 'pending'));
            if ($rawStatus === 'pending' && in_array($id, $paidBookingIds, true)) {
                $rawStatus = 'confirmed';
            }
            $b['effective_status'] = $rawStatus;
            return $b;
        });

        $activeBookings = $bookingCollection->filter(
            fn ($b) => !in_array($b['effective_status'], ['cancelled', 'expired'], true)
        );

        $totalBookings = $activeBookings->count();
        $pendingBookings = $activeBookings->filter(
            fn ($b) => in_array($b['effective_status'], ['pending', 'awaiting_payment'], true)
        )->count();
        $completedBookings = $activeBookings->filter(
            fn ($b) => in_array($b['effective_status'], ['confirmed', 'completed', 'paid'], true)
        )->count();

        // Compute Package Popularity & Progress Bars
        $pkgCounts = $activeBookings->groupBy('package_id')->map->count();
        $maxPkgCount = max(1, (int) $pkgCounts->max());
        $packageRows = collect($packages)->map(function ($pkg) use ($pkgCounts, $maxPkgCount) {
            $id = $pkg['id'] ?? null;
            $count = (int) ($pkgCounts[$id] ?? 0);
            return [
                'id' => $id,
                'name' => $pkg['name'] ?? ('Package #' . $id),
                'price' => (float) ($pkg['price'] ?? 0),
                'count' => $count,
                'percent' => $count > 0 ? (int) round(($count / $maxPkgCount) * 100) : 0,
            ];
        })->sortByDesc('count')->values();

        $topPkgCandidate = $packageRows->first();
        $popularPackage = ($topPkgCandidate && ($topPkgCandidate['count'] ?? 0) > 0)
            ? $topPkgCandidate
            : null;

        // Compute Photographer Activity, Profiles & Ratings
        $phCounts = $activeBookings->groupBy('photographer_id')->map->count();
        $maxPhCount = max(1, (int) $phCounts->max());
        $reviewCollection = collect($reviews);

        $photographerRows = $photographersList->map(function ($ph) use ($phCounts, $maxPhCount, $reviewCollection, $profilesUrl) {
            $id = $ph['id'] ?? null;
            $sessions = (int) ($phCounts[$id] ?? 0);
            $phReviews = $reviewCollection->filter(fn ($r) => (int) ($r['photographer_id'] ?? 0) === (int) $id);
            $avgRating = $phReviews->count() > 0 ? round((float) $phReviews->avg('rating'), 1) : null;
            $profile = $id ? $this->fetchJson($profilesUrl . '/api/photographers/' . $id . '/profile') : [];

            return [
                'id' => $id,
                'name' => $ph['name'] ?? ('Photographer #' . $id),
                'specialty' => $profile['specialty'] ?? $profile['bio'] ?? null,
                'image' => $profile['avatar_url'] ?? $profile['photo_url'] ?? $profile['image'] ?? null,
                'sessions' => $sessions,
                'rating' => $avgRating,
                'percent' => $sessions > 0 ? (int) round(($sessions / $maxPhCount) * 100) : 0,
            ];
        })->sortByDesc('sessions')->values();

        $topPhCandidate = $photographerRows->first();
        $topPhotographer = ($topPhCandidate && ($topPhCandidate['sessions'] ?? 0) > 0)
            ? $topPhCandidate
            : null;

        // Compute Most Requested Time Slots from actual bookings
        $slotCounts = $activeBookings
            ->map(function ($row) {
                $avail = is_array($row['availability'] ?? null) ? $row['availability'] : [];
                $start = $row['starts_at'] ?? $avail['starts_at'] ?? null;
                $end = $row['ends_at'] ?? $avail['ends_at'] ?? null;
                if (!$start) {
                    return null;
                }
                $startFmt = Carbon::parse($start)->format('g:i A');
                $endFmt = $end ? Carbon::parse($end)->format('g:i A') : null;
                return $endFmt ? "{$startFmt} – {$endFmt}" : $startFmt;
            })
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(5)
            ->map(fn ($count, $slot) => ['slot' => $slot, 'count' => $count])
            ->values();

        return [
            'booking_summary' => [
                'total' => $totalBookings,
                'pending' => $pendingBookings,
                'completed' => $completedBookings,
            ],
            'requested_times' => $slotCounts,
            'top_photographer' => $topPhotographer,
            'popular_package' => $popularPackage,
            'active_packages' => collect($packages)->count(),
            'staff_count' => $photographersList->count(),
            'packages' => $packageRows,
            'photographers' => $photographerRows,
            'payment_summary' => [
                'total_revenue' => $totalRevenue,
                'total_transactions' => $totalTransactions,
                'paid_transactions' => $paidTransactions,
                'unpaid_transactions' => $unpaidTransactions,
            ],
        ];
    }

    private function fetchJson(string $url, ?string $token = null): array
    {
        if ($url === '' || str_starts_with($url, '/')) {
            return [];
        }
        try {
            $client = Http::acceptJson()->timeout(4);
            if ($token) {
                $client = $client->withToken($token);
            }
            $response = $client->get($url);
            if (!$response->successful()) {
                return [];
            }
            $json = $response->json();
            if (isset($json['data']) && is_array($json['data'])) {
                return $json['data'];
            }
            return is_array($json) ? $json : [];
        } catch (ConnectionException) {
            return [];
        }
    }
}