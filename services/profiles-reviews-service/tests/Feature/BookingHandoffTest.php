<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingHandoffTest extends TestCase
{
    public function test_auth_role_rejection_is_not_reported_as_a_service_outage(): void
    {
        config([
            'services.auth_service.url' => 'http://auth.test',
            'services.booking_service.url' => 'http://booking.test',
        ]);
        Http::fake([
            'auth.test/api/profile-handoff' => Http::response(['message' => 'This account cannot book.'], 403),
        ]);

        $this->withSession(['auth_token' => 'client-token'])
            ->post('/booking/start')
            ->assertForbidden();
    }
}
