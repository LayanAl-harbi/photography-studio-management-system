<?php
namespace App\Services;
use App\Models\Availability;use App\Models\Booking;use App\Models\PhotographyPackage;use Illuminate\Support\Facades\DB;use Illuminate\Validation\ValidationException;
class BookingCreationService
{
    public function create(int $clientId, int $packageId, int $availabilityId): Booking
    {
        return DB::transaction(function () use ($clientId, $packageId, $availabilityId) {
            $package = PhotographyPackage::where('is_active', true)->findOrFail($packageId);
            $slot = Availability::query()->lockForUpdate()->findOrFail($availabilityId);
            $this->expirePendingForSlot($slot);
            $fits = $slot->ends_at->greaterThanOrEqualTo($slot->starts_at->addMinutes((int) $package->duration));
            $taken = Booking::where('availability_id', $slot->id)->whereIn('status', ['pending', 'confirmed', 'completed'])->exists();

            if (!$slot->is_available || $slot->starts_at->isPast() || !$fits
                || (int) $slot->photographer_id !== (int) $package->photographer_id || $taken) {
                throw ValidationException::withMessages(['availability_id' => 'This time slot is no longer available. Please choose another slot.']);
            }

            $booking = Booking::create([
                'client_id' => $clientId,
                'package_id' => $package->id,
                'photographer_id' => $package->photographer_id,
                'availability_id' => $slot->id,
                'status' => 'pending',
                'expires_at' => now()->addMinutes((int) config('booking.pending_minutes', 15)),
            ]);
            $slot->update(['is_available' => false]);

            return $booking;
        });
    }

    public function expirePendingBookings(): int
    {
        return DB::transaction(function (): int {
            $expired = Booking::query()->where('status', 'pending')->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())->lockForUpdate()->get();
            foreach ($expired as $booking) {
                $booking->update(['status' => 'failed']);
                Availability::query()->whereKey($booking->availability_id)->where('starts_at', '>', now())
                    ->update(['is_available' => true]);
            }
            return $expired->count();
        });
    }

    private function expirePendingForSlot(Availability $slot): void
    {
        $expired = Booking::query()->where('availability_id', $slot->id)->where('status', 'pending')
            ->whereNotNull('expires_at')->where('expires_at', '<=', now())->lockForUpdate()->get();
        foreach ($expired as $booking) {
            $booking->update(['status' => 'failed']);
        }
        if ($expired->isNotEmpty() && $slot->starts_at->isFuture()) {
            $slot->update(['is_available' => true]);
        }
    }
}
