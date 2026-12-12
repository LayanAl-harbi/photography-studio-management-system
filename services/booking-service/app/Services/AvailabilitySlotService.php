<?php

namespace App\Services;

use App\Models\Availability;
use App\Models\Booking;
use Carbon\CarbonImmutable;

class AvailabilitySlotService
{
    public const TIMEZONE = 'Asia/Riyadh';
    public const DURATIONS = [2, 4, 6];

    /** @return array<int, array{availability_id:int, starts_at:string, ends_at:string, duration_hours:int}> */
    public function forPhotographer(int $photographerId, int $durationHours, ?int $packageId = null): array
    {
        abort_unless(in_array($durationHours, self::DURATIONS, true), 422, 'Session duration must be 2, 4, or 6 hours.');

        $now = CarbonImmutable::now(self::TIMEZONE);
        $windows = $this->windowsFor($photographerId, $durationHours, $packageId);
        if ($windows->isEmpty() && $packageId !== null) {
            // Existing photographer-wide availability remains usable until
            // this package has its own schedule.
            $windows = $this->windowsFor($photographerId, $durationHours, null);
        }
        if ($windows->isEmpty()) {
            $windows = Availability::query()->where('photographer_id', $photographerId)
                ->where('is_available', true)->whereNull('package_id')->whereNull('duration_hours')
                ->orderBy('starts_at')->get();
        }
        $bookings = Booking::query()
            ->where('photographer_id', $photographerId)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get(['availability_id', 'starts_at', 'ends_at']);

        $result = [];
        foreach ($windows as $window) {
            $windowStart = CarbonImmutable::parse($window->getRawOriginal('starts_at'), self::TIMEZONE);
            $windowEnd = CarbonImmutable::parse($window->getRawOriginal('ends_at'), self::TIMEZONE);
            $workStart = $windowStart->setTime(8, 0);
            $workEnd = $windowStart->setTime(22, 0);
            $from = $windowStart->greaterThan($workStart) ? $windowStart : $workStart;
            $to = $windowEnd->lessThan($workEnd) ? $windowEnd : $workEnd;
            $start = $from->setMinute(0)->setSecond(0);
            if ($start->lessThan($from)) {
                $start = $start->addHour();
            }

            while ($start->addHours($durationHours)->lessThanOrEqualTo($to)) {
                $end = $start->addHours($durationHours);
                if ($start->greaterThan($now) && !$bookings->contains(function (Booking $booking) use ($window, $start, $end): bool {
                    if ((int) $booking->availability_id !== (int) $window->id && !$booking->starts_at) {
                        return false;
                    }
                    if (!$booking->starts_at || !$booking->ends_at) {
                        return (int) $booking->availability_id === (int) $window->id;
                    }
                    $bookedStart = CarbonImmutable::parse($booking->getRawOriginal('starts_at'), self::TIMEZONE);
                    $bookedEnd = CarbonImmutable::parse($booking->getRawOriginal('ends_at'), self::TIMEZONE);
                    return $bookedStart->lessThan($end) && $bookedEnd->greaterThan($start);
                })) {
                    $result[] = [
                        'availability_id' => (int) $window->id,
                        'photographer_name' => $window->photographer_name,
                        'starts_at' => $start->format('Y-m-d H:i:s'),
                        'ends_at' => $end->format('Y-m-d H:i:s'),
                        'duration_hours' => $durationHours,
                    ];
                }
                $start = $start->addHour();
            }
        }

        return $result;
    }

    private function windowsFor(int $photographerId, int $durationHours, ?int $packageId)
    {
        return Availability::query()
            ->where('photographer_id', $photographerId)
            ->where('is_available', true)
            ->where('duration_hours', $durationHours)
            ->where('package_id', $packageId)
            ->orderBy('starts_at')
            ->get();
    }
}
