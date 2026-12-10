<?php

namespace App\Services;

use App\Models\Availability;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AvailabilitySchedulingService
{
    public function create(int $photographerId, array $attributes): Availability
    {
        return DB::transaction(function () use ($photographerId, $attributes): Availability {
            $this->lockPhotographers([$photographerId]);
            $this->assertNoOverlap($photographerId, $attributes['starts_at'], $attributes['ends_at']);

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

            $this->assertNoOverlap($photographerId, $attributes['starts_at'], $attributes['ends_at'], $slot->id);
            $slot->update($attributes + ['photographer_id' => $photographerId]);

            return $slot->fresh();
        });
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

    private function assertNoOverlap(int $photographerId, mixed $startsAt, mixed $endsAt, ?int $exceptId = null): void
    {
        $overlap = Availability::query()->where('photographer_id', $photographerId)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'starts_at' => 'This time overlaps an existing availability slot.',
            ]);
        }
    }
}
