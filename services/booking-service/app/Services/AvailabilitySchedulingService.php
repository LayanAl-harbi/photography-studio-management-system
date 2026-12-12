<?php

namespace App\Services;

use App\Models\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AvailabilitySchedulingService
{
    public function create(int $photographerId, array $attributes): Availability
    {
        return DB::transaction(function () use ($photographerId, $attributes): Availability {
            $this->assertBusinessHours($attributes['starts_at'], $attributes['ends_at']);
            $this->assertDurationFitsWindow($attributes['starts_at'], $attributes['ends_at'], $attributes['duration_hours'] ?? null);
            $this->lockPhotographers([$photographerId]);
            $this->assertNoOverlap($photographerId, $attributes['starts_at'], $attributes['ends_at'], null, $attributes['duration_hours'] ?? null, $attributes['package_id'] ?? null);

            return Availability::query()->create($attributes + ['photographer_id' => $photographerId]);
        });
    }

    public function update(Availability $availability, int $photographerId, array $attributes, ?int $ownerId = null): Availability
    {
        return DB::transaction(function () use ($availability, $photographerId, $attributes, $ownerId): Availability {
            $this->lockPhotographers([$availability->photographer_id, $photographerId]);
            $slot = Availability::query()->lockForUpdate()->findOrFail($availability->id);
            if ($ownerId !== null) {
                abort_unless((int) $slot->photographer_id === $ownerId, 403, 'You can only edit your own availability.');
            }
            abort_if($slot->bookings()->exists(), 409, 'A booked availability cannot be changed.');
            $this->assertBusinessHours($attributes['starts_at'], $attributes['ends_at']);
            $this->assertDurationFitsWindow($attributes['starts_at'], $attributes['ends_at'], $attributes['duration_hours'] ?? $slot->duration_hours);

            $this->assertNoOverlap($photographerId, $attributes['starts_at'], $attributes['ends_at'], $slot->id, $attributes['duration_hours'] ?? $slot->duration_hours, $attributes['package_id'] ?? $slot->package_id);
            $slot->update($attributes + ['photographer_id' => $photographerId]);

            return $slot->fresh();
        });
    }

    private function assertBusinessHours(mixed $startsAt, mixed $endsAt): void
    {
        $start = CarbonImmutable::parse($startsAt, AvailabilitySlotService::TIMEZONE);
        $end = CarbonImmutable::parse($endsAt, AvailabilitySlotService::TIMEZONE);
        if ($start->toDateString() !== $end->toDateString()
            || $start->format('H:i:s') < '08:00:00'
            || $end->format('H:i:s') > '22:00:00'
            || !$end->greaterThan($start)) {
            throw ValidationException::withMessages([
                'starts_at' => 'Choose an available time on the same date between 08:00 and 22:00.',
            ]);
        }
    }

    private function assertDurationFitsWindow(mixed $startsAt, mixed $endsAt, ?int $durationHours): void
    {
        if ($durationHours === null) {
            return;
        }

        $start = CarbonImmutable::parse($startsAt, AvailabilitySlotService::TIMEZONE);
        $end = CarbonImmutable::parse($endsAt, AvailabilitySlotService::TIMEZONE);
        if ($start->diffInMinutes($end) < $durationHours * 60) {
            throw ValidationException::withMessages([
                'ends_at' => "The availability window must be at least {$durationHours} hours long.",
            ]);
        }
    }

    private function lockPhotographers(array $photographerIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $photographerIds)));
        sort($ids);
        foreach ($ids as $id) {
            DB::table('photographer_availability_locks')->insertOrIgnore([
                'photographer_id' => $id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('photographer_availability_locks')->where('photographer_id', $id)->lockForUpdate()->first();
        }
    }

    private function assertNoOverlap(int $photographerId, mixed $startsAt, mixed $endsAt, ?int $exceptId = null, ?int $durationHours = null, ?int $packageId = null): void
    {
        $overlap = Availability::query()->where('photographer_id', $photographerId)
            ->where(function ($query) use ($durationHours): void {
                $durationHours === null
                    ? $query->whereNull('duration_hours')
                    : $query->where('duration_hours', $durationHours);
            })
            ->where('package_id', $packageId)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'starts_at' => 'This time overlaps an existing availability slot.',
            ]);
        }
    }
}
