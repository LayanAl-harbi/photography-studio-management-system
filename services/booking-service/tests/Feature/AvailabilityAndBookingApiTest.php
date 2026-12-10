<?php

namespace Tests\Feature;

use App\Models\Availability;
use App\Models\Booking;
use App\Models\PhotographyPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AvailabilityAndBookingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.auth_service.url' => 'http://auth.test']);
    }

    public function test_admin_created_availability_is_persisted_and_returned_by_admin_list(): void
    {
        $this->fakeAdminAndPhotographer();
        $startsAt = Carbon::now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s');
        $endsAt = Carbon::parse($startsAt)->addHour()->format('Y-m-d H:i:s');

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ])->assertCreated()->assertJsonPath('data.photographer_id', 22);

        $this->assertDatabaseHas('availabilities', [
            'photographer_id' => 22,
            'starts_at' => $startsAt,
            'is_available' => 1,
        ]);

        $this->withToken('admin-token')->getJson('/api/admin/availability')
            ->assertOk()->assertJsonPath('data.0.photographer_id', 22);
    }

    public function test_admin_schedule_form_creates_and_renders_the_saved_slot(): void
    {
        $this->fakeAdminAndPhotographer();
        $date = Carbon::now()->addDays(7)->toDateString();

        $this->withSession([
            'user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
            'token' => 'admin-token',
        ])->post('/schedule', [
            'photographer_id' => 22,
            'date' => $date,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('availabilities', [
            'photographer_id' => 22,
            'starts_at' => $date . ' 08:00:00',
        ]);

        $this->withSession([
            'user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
            'token' => 'admin-token',
        ])->get('/schedule')->assertOk()->assertSee($date)->assertSee('08:00')->assertSee('09:00');
    }

    public function test_overlapping_availability_is_rejected_but_adjacent_slot_is_allowed(): void
    {
        $this->fakeAdminAndPhotographer();
        $startsAt = Carbon::now()->addDays(3)->setTime(10, 0);
        Availability::create([
            'photographer_id' => 22,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'is_available' => true,
        ]);

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'starts_at' => $startsAt->copy()->addMinutes(30)->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addHours(2)->format('Y-m-d H:i:s'),
        ])->assertUnprocessable();

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'starts_at' => $startsAt->copy()->addHour()->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addHours(2)->format('Y-m-d H:i:s'),
        ])->assertCreated();
    }

    public function test_booking_claims_slot_once_and_is_private_to_its_client(): void
    {
        Http::fake([
            'auth.test/api/user' => Http::response([
                'id' => 31, 'role' => 'client', 'is_active' => true,
            ], 200),
        ]);
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 60,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(4)->setTime(10, 0);
        $slot = Availability::create([
            'photographer_id' => 22,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'is_available' => true,
        ]);

        $this->withToken('client-token')->postJson('/api/bookings', [
            'package_id' => $package->id,
            'availability_id' => $slot->id,
        ])->assertCreated();

        $this->withToken('client-token')->postJson('/api/bookings', [
            'package_id' => $package->id,
            'availability_id' => $slot->id,
        ])->assertUnprocessable();

        $booking = Booking::firstOrFail();
        $this->withToken('client-token')->getJson('/api/bookings/' . $booking->id)
            ->assertOk()->assertJsonPath('booking.client_id', 31);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_cancelling_a_booking_releases_the_slot_for_rebooking(): void
    {
        Http::fake([
            'auth.test/api/user' => Http::response([
                'id' => 31, 'role' => 'client', 'is_active' => true,
            ], 200),
        ]);
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 60,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(4)->setTime(10, 0);
        $slot = Availability::create([
            'photographer_id' => 22,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'is_available' => true,
        ]);
        $booking = app(\App\Services\BookingCreationService::class)->create(31, $package->id, $slot->id);

        $this->withToken('client-token')->putJson('/api/bookings/' . $booking->id, [
            'status' => 'cancelled',
        ])->assertOk()->assertJsonPath('booking.status', 'cancelled');

        $this->assertDatabaseHas('availabilities', ['id' => $slot->id, 'is_available' => 1]);
        app(\App\Services\BookingCreationService::class)->create(32, $package->id, $slot->id);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_expired_pending_booking_is_preserved_as_failed_and_releases_future_slot(): void
    {
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 60,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(4)->setTime(10, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(), 'is_available' => true,
        ]);
        $booking = app(\App\Services\BookingCreationService::class)->create(31, $package->id, $slot->id);
        $this->assertFalse($slot->fresh()->is_available);
        $this->assertNotNull($booking->expires_at);

        Carbon::setTestNow(now()->addMinutes(16));
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        Carbon::setTestNow();

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'failed']);
        $this->assertDatabaseHas('availabilities', ['id' => $slot->id, 'is_available' => 1]);
        $replacement = app(\App\Services\BookingCreationService::class)->create(32, $package->id, $slot->id);
        $this->assertNotSame($booking->id, $replacement->id);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_auth_checkout_failure_happens_before_slot_reservation(): void
    {
        config([
            'services.payment_service.url' => 'http://payment.test',
            'services.payment_service.booking_checkout_secret' => 'checkout-test-secret',
        ]);
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 31, 'role' => 'client', 'is_active' => true], 200),
            'auth.test/api/profile-handoff' => Http::response(['message' => 'unavailable'], 503),
            'payment.test/up' => Http::response(['status' => 'ok'], 200),
        ]);
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 60,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(4)->setTime(10, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(), 'is_available' => true,
        ]);
        $this->withSession([
            'auth_token' => 'client-token', 'booking_intent' => true,
            'package_' . $package->id => $package->toArray(),
            'slots_' . $package->id => [$slot->toArray()],
        ])->post('/bookings', ['package_id' => $package->id, 'availability_id' => $slot->id])
            ->assertStatus(503);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseHas('availabilities', ['id' => $slot->id, 'is_available' => 1]);
    }

    public function test_photographer_availability_api_is_owner_scoped_and_supports_crud(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 22, 'name' => 'Test Photographer', 'role' => 'photographer', 'is_active' => true,
        ], 200)]);
        $startsAt = Carbon::now()->addDays(8)->setTime(10, 0);
        $own = Availability::create([
            'photographer_id' => 22,
            'photographer_name' => 'Test Photographer',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'is_available' => true,
        ]);
        $other = Availability::create([
            'photographer_id' => 23,
            'starts_at' => $startsAt->copy()->addDays(1),
            'ends_at' => $startsAt->copy()->addDays(1)->addHour(),
            'is_available' => true,
        ]);

        $this->withToken('photographer-token')->getJson('/api/photographer/availability')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);
        $this->withToken('photographer-token')->patchJson('/api/photographer/availability/' . $own->id, [
            'starts_at' => $startsAt->copy()->addDays(2)->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDays(2)->addHour()->format('Y-m-d H:i:s'),
        ])->assertOk();

        $this->withToken('photographer-token')->patchJson('/api/photographer/availability/' . $other->id, [
            'starts_at' => $startsAt->copy()->addDays(3)->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDays(3)->addHour()->format('Y-m-d H:i:s'),
        ])->assertForbidden();
        $this->withToken('photographer-token')->deleteJson('/api/photographer/availability/' . $other->id)
            ->assertForbidden();
        $this->withToken('photographer-token')->deleteJson('/api/photographer/availability/' . $own->id)
            ->assertOk();
        $this->assertDatabaseMissing('availabilities', ['id' => $own->id]);
        $this->assertDatabaseHas('availabilities', ['id' => $other->id, 'photographer_id' => 23]);
    }

    public function test_photographer_cannot_edit_or_delete_an_availability_with_booking_history(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 22, 'role' => 'photographer', 'is_active' => true,
        ], 200)]);
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 60,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(9)->setTime(10, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(), 'is_available' => true,
        ]);
        Booking::create([
            'client_id' => 31, 'package_id' => $package->id,
            'photographer_id' => 22, 'availability_id' => $slot->id, 'status' => 'confirmed',
        ]);

        $this->withToken('photographer-token')->patchJson('/api/photographer/availability/' . $slot->id, [
            'starts_at' => $startsAt->copy()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDay()->addHour()->format('Y-m-d H:i:s'),
        ])->assertStatus(409);
        $this->withToken('photographer-token')->deleteJson('/api/photographer/availability/' . $slot->id)
            ->assertStatus(409);
        $this->assertDatabaseHas('bookings', ['availability_id' => $slot->id, 'status' => 'confirmed']);
    }

    public function test_photographer_schedule_is_owner_scoped_and_admin_pages_are_forbidden(): void
    {
        $startsAt = Carbon::now()->addDays(10)->setTime(10, 0);
        $own = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(), 'is_available' => true,
        ]);
        $other = Availability::create([
            'photographer_id' => 23, 'starts_at' => $startsAt->copy()->addDays(1),
            'ends_at' => $startsAt->copy()->addDays(1)->addHour(), 'is_available' => true,
        ]);

        $photographerSession = ['user' => ['id' => 22, 'name' => 'Photographer', 'role' => 'photographer']];
        $this->withSession($photographerSession)
            ->get('/schedule')->assertOk()->assertSee($startsAt->toDateString())
            ->assertDontSee($startsAt->copy()->addDay()->toDateString());
        $newDate = $startsAt->copy()->addDays(3)->toDateString();
        $this->withSession($photographerSession)->put('/schedule/' . $own->id, [
            'date' => $newDate, 'start_time' => '11:00', 'end_time' => '12:00',
        ])->assertRedirect();
        $this->assertDatabaseHas('availabilities', ['id' => $own->id, 'starts_at' => $newDate . ' 11:00:00']);
        $this->withSession($photographerSession)->put('/schedule/' . $other->id, [
            'date' => $newDate, 'start_time' => '11:00', 'end_time' => '12:00',
        ])->assertForbidden();
        $this->withSession($photographerSession)->post('/schedule/' . $other->id . '/delete')->assertForbidden();
        $this->withSession($photographerSession)
            ->get('/admin/packages')->assertForbidden();
        $this->withSession($photographerSession)
            ->get('/admin/bookings')->assertForbidden();
    }

    public function test_admin_can_open_package_and_filtered_booking_management_pages(): void
    {
        Http::fake(['auth.test/api/admin/photographers' => Http::response([
            'photographers' => [['id' => 22, 'name' => 'Test Photographer', 'is_active' => true]],
        ], 200)]);
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 60,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(11)->setTime(10, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(), 'is_available' => true,
        ]);
        Booking::create([
            'client_id' => 31, 'package_id' => $package->id,
            'photographer_id' => 22, 'availability_id' => $slot->id, 'status' => 'pending',
        ]);
        $admin = ['user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'], 'token' => 'admin-token'];

        $this->withSession($admin)->get('/admin/packages')->assertOk()->assertSee('Manage packages')->assertSee('Portrait');
        $this->withSession($admin)->get('/admin/bookings?status=pending')
            ->assertOk()->assertSee('Manage bookings')->assertSee('Portrait')->assertSee('pending');
        $this->withSession($admin)->post('/admin/bookings/' . Booking::first()->id . '/status', ['status' => 'confirmed'])
            ->assertRedirect();
        $this->assertDatabaseHas('bookings', ['status' => 'confirmed']);
    }

    public function test_admin_package_page_creates_edits_activates_deactivates_and_deletes(): void
    {
        Http::fake(['auth.test/api/admin/photographers' => Http::response([
            'photographers' => [['id' => 22, 'name' => 'Test Photographer', 'is_active' => true]],
        ], 200)]);
        $admin = ['user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'], 'token' => 'admin-token'];

        $this->withSession($admin)->post('/admin/packages', [
            'name' => 'New Portrait', 'description' => 'A portrait session.', 'price' => 125,
            'duration' => 45, 'photographer_id' => 22,
        ])->assertRedirect();
        $package = PhotographyPackage::firstOrFail();
        $this->assertSame('New Portrait', $package->name);
        $this->assertTrue($package->is_active);

        $this->withSession($admin)->put('/admin/packages/' . $package->id, [
            'name' => 'Updated Portrait', 'description' => 'Updated session.', 'price' => 135,
            'duration' => 50, 'photographer_id' => 22,
        ])->assertRedirect();
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'name' => 'Updated Portrait']);

        $this->withSession($admin)->post('/admin/packages/' . $package->id . '/toggle')->assertRedirect();
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_active' => 0]);
        $this->withSession($admin)->post('/admin/packages/' . $package->id . '/toggle')->assertRedirect();
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_active' => 1]);

        $this->withSession($admin)->delete('/admin/packages/' . $package->id)->assertRedirect();
        $this->assertDatabaseMissing('packages', ['id' => $package->id]);
    }

    private function fakeAdminAndPhotographer(): void
    {
        Http::fake([
            'auth.test/api/user' => Http::response([
                'id' => 1, 'role' => 'admin', 'is_active' => true,
            ], 200),
            'auth.test/api/admin/photographers' => Http::response([
                'photographers' => [[
                    'id' => 22, 'name' => 'Test Photographer', 'is_active' => true,
                ]],
            ], 200),
        ]);
    }
}
