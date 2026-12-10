<?php

namespace Tests\Unit;

use App\Models\Booking;
use PHPUnit\Framework\TestCase;

class BookingStatusTest extends TestCase
{
    public function test_pending_booking_can_be_confirmed_cancelled_or_failed(): void
    {
        self::assertSame(['confirmed', 'cancelled', 'failed'], Booking::TRANSITIONS['pending']);
    }

    public function test_confirmed_booking_can_be_completed_or_cancelled(): void
    {
        self::assertSame(['completed', 'cancelled'], Booking::TRANSITIONS['confirmed']);
    }

    public function test_completed_cancelled_and_failed_bookings_are_terminal(): void
    {
        self::assertSame([], Booking::TRANSITIONS['completed']);
        self::assertSame([], Booking::TRANSITIONS['cancelled']);
        self::assertSame([], Booking::TRANSITIONS['failed']);
    }

    public function test_only_supported_booking_statuses_are_declared(): void
    {
        self::assertSame(
            ['pending', 'confirmed', 'completed', 'cancelled', 'failed'],
            Booking::STATUSES
        );
    }
}
