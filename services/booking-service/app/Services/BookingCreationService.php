<?php

namespace App\Services;

use App\Models\Availability;
use App\Models\Booking;
use App\Models\PhotographyPackage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingCreationService
{
    public function create(int $clientId, int $packageId, int $availabilityId, string $startsAt, int $durationHours): Booking
    {
        if (!in_array($durationHours, AvailabilitySlotService::DURATIONS, true)) {
            throw ValidationException::withMessages(['duration_hours' => 'Session duration must be 2, 4, or 6 hours.']);
        }

        return DB::transaction(function () use ($clientId, $packageId, $availabilityId, $startsAt, $durationHours): Booking {
            $package = PhotographyPackage::query()->where('is_active', true)->findOrFail($packageId);
            $photographerId = (int) $package->photographer_id;
            $this->lockPhotographer($photographerId);
            $window = Availability::query()->lockForUpdate()->findOrFail($availabilityId);
            $this->expirePendingForPhotographer($photographerId);

            $start = CarbonImmutable::parse($startsAt, AvailabilitySlotService::TIMEZONE);
            $end = $start->addHours($durationHours);
            $windowStart = CarbonImmutable::parse($window->getRawOriginal('starts_at'), AvailabilitySlotService::TIMEZONE);
            $windowEnd = CarbonImmutable::parse($window->getRawOriginal('ends_at'), AvailabilitySlotService::TIMEZONE);
            $workStart = $start->setTime(8, 0);
            $workEnd = $start->setTime(22, 0);

            $validWindow = (int) $window->photographer_id === $photographerId
                && $window->is_available
                && ($window->package_id === null || (int) $window->package_id === $packageId)
                && ($window->duration_hours === null || (int) $window->duration_hours === $durationHours)
                && $windowStart->toDateString() === $start->toDateString()
                && $start->greaterThan(CarbonImmutable::now(AvailabilitySlotService::TIMEZONE))
                && !$start->lt($workStart)
                && !$end->gt($workEnd)
                && !$start->lt($windowStart)
                && !$end->gt($windowEnd);

            $conflict = Booking::query()
                ->where('photographer_id', $photographerId)
                ->whereIn('status', ['pending', 'confirmed'])
                ->where(function ($query) use ($start, $end): void {
                    $query->where(function ($timed) use ($start, $end): void {
                        $timed->whereNotNull('starts_at')->whereNotNull('ends_at')
                            ->where('starts_at', '<', $end->format('Y-m-d H:i:s'))
                            ->where('ends_at', '>', $start->format('Y-m-d H:i:s'));
                    })->orWhere(function ($legacy) use ($start): void {
                        $legacy->whereNull('starts_at')->whereHas('availability', function ($availability) use ($start): void {
                            $availability->whereDate('starts_at', $start->toDateString());
                        });
                    });
                })->exists();

            if (!$validWindow || $conflict) {
                throw ValidationException::withMessages([
                    'starts_at' => 'This time is unavailable or overlaps another session. Please choose another time.',
                ]);
            }

            $price = round((float) $package->price * match ($durationHours) {
                4 => 1.5,
                6 => 2,
                default => 1,
            }, 2);

            return Booking::query()->create([
                'client_id' => $clientId,
                'package_id' => $package->id,
                'photographer_id' => $photographerId,
                'availability_id' => $window->id,
                'starts_at' => $start->format('Y-m-d H:i:s'),
                'ends_at' => $end->format('Y-m-d H:i:s'),
                'duration_hours' => $durationHours,
                'price' => number_format($price, 2, '.', ''),
                'status' => 'pending',
                'expires_at' => now()->addMinutes((int) config('booking.pending_minutes', 15)),
            ]);
        });
    }

    public function expirePendingBookings(): int
    {
        return DB::transaction(function (): int {
            $expired = Booking::query()->where('status', 'pending')->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())->lockForUpdate()->get();
            foreach ($expired as $booking) {
                $booking->update(['status' => 'failed']);
            }
            return $expired->count();
        });
    }

    private function expirePendingForPhotographer(int $photographerId): void
    {
        Booking::query()->where('photographer_id', $photographerId)->where('status', 'pending')
            ->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->lockForUpdate()->update(['status' => 'failed']);
    }

    private function lockPhotographer(int $photographerId): void
    {
        DB::table('photographer_availability_locks')->insertOrIgnore([
            'photographer_id' => $photographerId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('photographer_availability_locks')->where('photographer_id', $photographerId)->lockForUpdate()->first();
    }
}
