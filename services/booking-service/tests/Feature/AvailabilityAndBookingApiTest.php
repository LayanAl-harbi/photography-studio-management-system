<?php

namespace Tests\Feature;

use App\Models\Availability;
use App\Models\Booking;
use App\Models\PhotographyPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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
        $startsAt = Carbon::now()->addDays(3)->setTime(8, 0)->format('Y-m-d H:i:s');
        $endsAt = Carbon::parse($startsAt)->addHours(9)->format('Y-m-d H:i:s');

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
        $package = PhotographyPackage::create([
            'name' => 'Admin schedule package', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);

        $response = $this->withSession([
            'user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
            'token' => 'admin-token',
        ])->post('/schedule', [
            'package_id' => $package->id,
            'date' => $date,
            'duration_hours' => 4,
            'start_time' => '10:00',
            'end_time' => '14:00',
        ]);
        $response->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('availabilities', [
            'photographer_id' => 22,
            'package_id' => $package->id,
            'starts_at' => $date . ' 10:00:00',
            'ends_at' => $date . ' 14:00:00',
            'duration_hours' => 4,
        ]);

        $this->withSession([
            'user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'],
            'token' => 'admin-token',
        ])->get('/schedule')->assertOk()->assertSee($date)->assertSee('10:00')->assertSee('14:00')
            ->assertSee('2 hours')->assertSee('4 hours')->assertSee('6 hours');
    }

    public function test_duplicate_photographer_workday_is_rejected_and_another_day_is_allowed(): void
    {
        $this->fakeAdminAndPhotographer();
        $startsAt = Carbon::now()->addDays(3)->setTime(8, 0);
        Availability::create([
            'photographer_id' => 22,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9),
            'is_available' => true,
        ]);

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'starts_at' => $startsAt->copy()->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->setTime(17, 0)->format('Y-m-d H:i:s'),
        ])->assertUnprocessable();

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'starts_at' => $startsAt->copy()->addDay()->setTime(8, 0)->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDay()->setTime(17, 0)->format('Y-m-d H:i:s'),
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
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(4)->setTime(8, 0);
        $slot = Availability::create([
            'photographer_id' => 22,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9),
            'is_available' => true,
        ]);

        $this->withToken('client-token')->postJson('/api/bookings', [
            'package_id' => $package->id,
            'availability_id' => $slot->id,
            'starts_at' => $startsAt->copy()->setTime(10, 0)->format('Y-m-d H:i:s'),
            'duration_hours' => 2,
        ])->assertCreated();

        $this->withToken('client-token')->postJson('/api/bookings', [
            'package_id' => $package->id,
            'availability_id' => $slot->id,
            'starts_at' => $startsAt->copy()->setTime(10, 0)->format('Y-m-d H:i:s'),
            'duration_hours' => 2,
        ])->assertUnprocessable();

        $booking = Booking::firstOrFail();
        $this->withToken('client-token')->getJson('/api/bookings/' . $booking->id)
            ->assertOk()->assertJsonPath('booking.client_id', 31);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_duration_options_respect_the_8_to_22_workday_and_prevent_time_overlap(): void
    {
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $date = Carbon::now()->addDays(5)->toDateString();
        $window = Availability::create([
            'photographer_id' => 22,
            'starts_at' => $date . ' 08:00:00',
            'ends_at' => $date . ' 22:00:00',
            'is_available' => true,
        ]);
        $slots = app(\App\Services\AvailabilitySlotService::class);

        $this->assertCount(13, $slots->forPhotographer(22, 2));
        $this->assertCount(11, $slots->forPhotographer(22, 4));
        $this->assertCount(9, $slots->forPhotographer(22, 6));
        $this->assertSame($date . ' 20:00:00', $slots->forPhotographer(22, 2)[12]['starts_at']);
        $this->assertSame($date . ' 16:00:00', $slots->forPhotographer(22, 6)[8]['starts_at']);

        app(\App\Services\BookingCreationService::class)->create(31, $package->id, $window->id, $date . ' 08:00:00', 2);
        $this->assertDatabaseHas('availabilities', ['id' => $window->id, 'is_available' => 1]);
        $this->assertNotContains($date . ' 08:00:00', array_column($slots->forPhotographer(22, 2), 'starts_at'));
        $this->assertContains($date . ' 10:00:00', array_column($slots->forPhotographer(22, 2), 'starts_at'));
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\BookingCreationService::class)->create(32, $package->id, $window->id, $date . ' 09:00:00', 2);
    }

    public function test_photographer_can_publish_non_overlapping_package_slots_for_each_duration(): void
    {
        $this->fakeAdminAndPhotographer();
        $date = Carbon::now()->addDays(8)->toDateString();
        $packageIds = [];
        foreach ([2 => ['08:00', '10:00'], 4 => ['10:00', '14:00'], 6 => ['14:00', '20:00']] as $duration => [$startTime, $endTime]) {
            $package = PhotographyPackage::create([
                'name' => 'Package ' . $duration,
                'price' => 150,
                'duration' => 120,
                'photographer_id' => 22,
                'is_active' => true,
            ]);
            $packageIds[$duration] = $package->id;
            $this->withToken('admin-token')->postJson('/api/admin/availability', [
                'photographer_id' => 22,
                'package_id' => $package->id,
                'duration_hours' => $duration,
                'starts_at' => $date . ' ' . $startTime . ':00',
                'ends_at' => $date . ' ' . $endTime . ':00',
            ])->assertCreated();
        }

        $slots = app(\App\Services\AvailabilitySlotService::class);
        foreach ([2 => ['08:00', '10:00'], 4 => ['10:00', '14:00'], 6 => ['14:00', '20:00']] as $duration => [$startTime, $endTime]) {
            $offers = $slots->forPhotographer(22, $duration, $packageIds[$duration]);
            $this->assertCount(1, $offers);
            $this->assertSame($date . ' ' . $startTime . ':00', $offers[0]['starts_at']);
            $this->assertSame($date . ' ' . $endTime . ':00', $offers[0]['ends_at']);
        }
        $this->getJson('/api/availability?photographer_id=22&package_id=' . $packageIds[2])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.package_id', $packageIds[2]);
        $otherPackage = PhotographyPackage::create([
            'name' => 'Other photographer package', 'price' => 100, 'duration' => 120,
            'photographer_id' => 23, 'is_active' => true,
        ]);
        $this->assertSame([], $slots->forPhotographer(22, 2, $otherPackage->id));
    }

    public function test_availability_overlap_is_rejected_across_packages_and_durations(): void
    {
        $this->fakeAdminAndPhotographer();
        $date = Carbon::now()->addDays(9)->toDateString();
        $firstPackage = PhotographyPackage::create([
            'name' => 'Package A', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $secondPackage = PhotographyPackage::create([
            'name' => 'Package B', 'price' => 200, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'package_id' => $firstPackage->id,
            'duration_hours' => 2,
            'starts_at' => $date . ' 14:00:00',
            'ends_at' => $date . ' 16:00:00',
        ])->assertCreated();

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'package_id' => $secondPackage->id,
            'duration_hours' => 4,
            'starts_at' => $date . ' 15:00:00',
            'ends_at' => $date . ' 19:00:00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('starts_at')
            ->assertJsonPath('errors.starts_at.0', 'This time overlaps an existing availability slot for this photographer, regardless of package.');

        app()->setLocale('ar');
        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'package_id' => $secondPackage->id,
            'duration_hours' => 4,
            'starts_at' => $date . ' 15:00:00',
            'ends_at' => $date . ' 19:00:00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('starts_at')
            ->assertJsonPath('errors.starts_at.0', 'يتعارض هذا الوقت مع فترة إتاحة موجودة لهذا المصوّر، بغض النظر عن الباقة.');

        $this->assertDatabaseCount('availabilities', 1);
    }

    public function test_availability_window_must_fit_its_selected_session_duration(): void
    {
        $this->fakeAdminAndPhotographer();
        $package = PhotographyPackage::create([
            'name' => 'Two hour package', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $date = Carbon::now()->addDays(9)->toDateString();

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'package_id' => $package->id,
            'duration_hours' => 4,
            'starts_at' => $date . ' 10:00:00',
            'ends_at' => $date . ' 12:00:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('ends_at');

        $this->assertDatabaseCount('availabilities', 0);
    }

    public function test_photographer_availability_can_be_a_custom_period_inside_8_to_22(): void
    {
        $this->fakeAdminAndPhotographer();
        $date = Carbon::now()->addDays(6)->toDateString();

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'starts_at' => $date . ' 10:00:00',
            'ends_at' => $date . ' 14:00:00',
        ])->assertCreated()->assertJsonPath('data.starts_at', $date . 'T07:00:00.000000Z');

        $this->withToken('admin-token')->postJson('/api/admin/availability', [
            'photographer_id' => 22,
            'starts_at' => $date . ' 07:00:00',
            'ends_at' => $date . ' 09:00:00',
        ])->assertUnprocessable();

        $this->withToken('admin-token')->getJson('/api/availability?photographer_id=22&duration_hours=2')
            ->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.starts_at', $date . ' 10:00:00')
            ->assertJsonPath('data.2.ends_at', $date . ' 14:00:00');
    }

    public function test_authenticated_client_can_open_the_booking_times_page(): void
    {
        config(['services.profiles_reviews.url' => 'http://profiles.test']);
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 31, 'name' => 'Client', 'role' => 'client', 'is_active' => true], 200),
            'profiles.test/api/photographers/22/profile' => Http::response(['photographer' => ['name' => 'Photographer']], 200),
        ]);
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $date = Carbon::now()->addDays(5)->toDateString();
        Availability::create([
            'photographer_id' => 22, 'starts_at' => $date . ' 08:00:00',
            'ends_at' => $date . ' 17:00:00', 'is_available' => true,
        ]);

        $this->withSession(['auth_token' => 'client-token'])
            ->get('/packages/' . $package->id . '/availability?duration_hours=2')
            ->assertOk()->assertSee('Choose an available time')->assertSee('8:00 AM')->assertSee('2 hours');
    }

    public function test_package_booking_page_shows_matching_slots_and_duration_price(): void
    {
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 31, 'role' => 'client', 'is_active' => true], 200),
        ]);
        $package = PhotographyPackage::create([
            'name' => 'Package-specific Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $date = Carbon::now()->addDays(5)->toDateString();
        Availability::create([
            'photographer_id' => 22, 'package_id' => $package->id, 'duration_hours' => 4,
            'starts_at' => $date . ' 10:00:00', 'ends_at' => $date . ' 14:00:00',
            'is_available' => true,
        ]);

        $this->withSession(['auth_token' => 'client-token'])
            ->get('/packages/' . $package->id . '/availability?duration_hours=4')
            ->assertOk()->assertSee('225.00')->assertSee('10:00 AM')->assertSee('4 hours')
            ->assertDontSee('There are no upcoming available times right now.');
    }

    public function test_booking_checkout_persists_duration_price_and_hands_them_to_payment_service(): void
    {
        config([
            'services.payment_service.url' => 'http://payment.test',
            'services.payment_service.booking_checkout_secret' => 'checkout-test-secret',
        ]);
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 31, 'name' => 'Client', 'role' => 'client', 'is_active' => true], 200),
            'auth.test/api/profile-handoff' => Http::response(['code' => str_repeat('a', 64)], 200),
            'payment.test/up' => Http::response(['status' => 'ok'], 200),
        ]);
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(5)->setTime(10, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'package_id' => $package->id, 'duration_hours' => 4,
            'photographer_name' => 'Dana', 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(4), 'is_available' => true,
        ]);

        $response = $this->withSession([
            'auth_token' => 'client-token',
            'package_' . $package->id => $package->toArray(),
            'slots_' . $package->id . '_4' => [[
                'availability_id' => $slot->id,
                'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                'ends_at' => $startsAt->copy()->addHours(4)->format('Y-m-d H:i:s'),
                'duration_hours' => 4,
                'photographer_name' => 'Dana',
            ]],
        ])->post('/bookings', [
            'package_id' => $package->id,
            'availability_id' => $slot->id,
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'duration_hours' => 4,
        ])->assertOk();

        $booking = Booking::firstOrFail();
        $this->assertSame('225.00', $booking->price);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'price' => '225.00']);
        $this->assertSame(4, $booking->duration_hours);
        $response->assertSee('name="amount" value="225.00"', false)
            ->assertSee('name="duration_hours" value="4"', false);
    }

    public function test_booking_price_uses_the_package_base_price_for_all_session_durations(): void
    {
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        foreach ([2 => 150, 4 => 225, 6 => 300] as $duration => $expectedPrice) {
            $startsAt = Carbon::now()->addDays($duration + 3)->setTime(8, 0);
            $slot = Availability::create([
                'photographer_id' => 22,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addHours($duration),
                'is_available' => true,
            ]);

            $booking = app(\App\Services\BookingCreationService::class)->create(
                31, $package->id, $slot->id, $startsAt->format('Y-m-d H:i:s'), $duration,
            );

            $this->assertSame(number_format((float) $expectedPrice, 2, '.', ''), $booking->price);
            $this->assertSame($duration, $booking->duration_hours);
        }
    }

    public function test_cancelling_a_booking_releases_the_slot_for_rebooking(): void
    {
        Http::fake([
            'auth.test/api/user' => Http::response([
                'id' => 31, 'role' => 'client', 'is_active' => true,
            ], 200),
        ]);
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(4)->setTime(8, 0);
        $slot = Availability::create([
            'photographer_id' => 22,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9),
            'is_available' => true,
        ]);
        $booking = app(\App\Services\BookingCreationService::class)->create(31, $package->id, $slot->id, $startsAt->copy()->setTime(10, 0)->format('Y-m-d H:i:s'), 2);

        $this->withToken('client-token')->putJson('/api/bookings/' . $booking->id, [
            'status' => 'cancelled',
        ])->assertOk()->assertJsonPath('booking.status', 'cancelled');

        $this->assertDatabaseHas('availabilities', ['id' => $slot->id, 'is_available' => 1]);
        app(\App\Services\BookingCreationService::class)->create(32, $package->id, $slot->id, $startsAt->copy()->setTime(10, 0)->format('Y-m-d H:i:s'), 2);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_expired_pending_booking_is_preserved_as_failed_and_releases_future_slot(): void
    {
        $package = PhotographyPackage::create([
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(4)->setTime(8, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9), 'is_available' => true,
        ]);
        $booking = app(\App\Services\BookingCreationService::class)->create(31, $package->id, $slot->id, $startsAt->copy()->setTime(10, 0)->format('Y-m-d H:i:s'), 2);
        $this->assertTrue($slot->fresh()->is_available);
        $this->assertNotNull($booking->expires_at);

        Carbon::setTestNow(now()->addMinutes(16));
        app(\App\Services\BookingCreationService::class)->expirePendingBookings();
        Carbon::setTestNow();

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'failed']);
        $this->assertDatabaseHas('availabilities', ['id' => $slot->id, 'is_available' => 1]);
        $replacement = app(\App\Services\BookingCreationService::class)->create(32, $package->id, $slot->id, $startsAt->copy()->setTime(10, 0)->format('Y-m-d H:i:s'), 2);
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
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(4)->setTime(8, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9), 'is_available' => true,
        ]);
        $this->withSession([
            'auth_token' => 'client-token', 'booking_intent' => true,
            'package_' . $package->id => $package->toArray(),
            'slots_' . $package->id . '_2' => [[
                'availability_id' => $slot->id,
                'starts_at' => $startsAt->copy()->setTime(10, 0)->format('Y-m-d H:i:s'),
                'ends_at' => $startsAt->copy()->setTime(12, 0)->format('Y-m-d H:i:s'),
                'duration_hours' => 2,
            ]],
        ])->post('/bookings', [
            'package_id' => $package->id,
            'availability_id' => $slot->id,
            'starts_at' => $startsAt->copy()->setTime(10, 0)->format('Y-m-d H:i:s'),
            'duration_hours' => 2,
        ])
            ->assertStatus(503);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseHas('availabilities', ['id' => $slot->id, 'is_available' => 1]);
    }

    public function test_photographer_availability_api_is_owner_scoped_and_supports_crud(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 22, 'name' => 'Test Photographer', 'role' => 'photographer', 'is_active' => true,
        ], 200)]);
        $startsAt = Carbon::now()->addDays(8)->setTime(8, 0);
        $own = Availability::create([
            'photographer_id' => 22,
            'photographer_name' => 'Test Photographer',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9),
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
            'starts_at' => $startsAt->copy()->addDays(2)->setTime(8, 0)->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDays(2)->setTime(17, 0)->format('Y-m-d H:i:s'),
        ])->assertOk();

        $this->withToken('photographer-token')->patchJson('/api/photographer/availability/' . $other->id, [
            'starts_at' => $startsAt->copy()->addDays(3)->setTime(8, 0)->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDays(3)->setTime(17, 0)->format('Y-m-d H:i:s'),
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
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(9)->setTime(8, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9), 'is_available' => true,
        ]);
        Booking::create([
            'client_id' => 31, 'package_id' => $package->id,
            'photographer_id' => 22, 'availability_id' => $slot->id, 'status' => 'confirmed',
        ]);

        $this->withToken('photographer-token')->patchJson('/api/photographer/availability/' . $slot->id, [
            'starts_at' => $startsAt->copy()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => $startsAt->copy()->addDay()->setTime(17, 0)->format('Y-m-d H:i:s'),
        ])->assertStatus(409);
        $this->withToken('photographer-token')->deleteJson('/api/photographer/availability/' . $slot->id)
            ->assertStatus(409);
        $this->assertDatabaseHas('bookings', ['availability_id' => $slot->id, 'status' => 'confirmed']);
    }

    public function test_photographer_schedule_is_owner_scoped_and_admin_pages_are_forbidden(): void
    {
        $startsAt = Carbon::now()->addDays(10)->setTime(8, 0);
        $ownPackage = PhotographyPackage::create([
            'name' => 'Own schedule package', 'price' => 120, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $otherPackage = PhotographyPackage::create([
            'name' => 'Other schedule package', 'price' => 120, 'duration' => 120,
            'photographer_id' => 23, 'is_active' => true,
        ]);
        $own = Availability::create([
            'photographer_id' => 22, 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9), 'is_available' => true,
        ]);
        $other = Availability::create([
            'photographer_id' => 23, 'starts_at' => $startsAt->copy()->addDays(1),
            'ends_at' => $startsAt->copy()->addDays(1)->setTime(17, 0), 'is_available' => true,
        ]);

        $photographerSession = ['user' => ['id' => 22, 'name' => 'Photographer', 'role' => 'photographer']];
        $this->withSession($photographerSession)
            ->get('/schedule')->assertOk()->assertSee($startsAt->toDateString())
            ->assertDontSee($startsAt->copy()->addDay()->toDateString());
        $newDate = $startsAt->copy()->addDays(3)->toDateString();
        $this->withSession($photographerSession)->put('/schedule/' . $own->id, [
            'date' => $newDate, 'package_id' => $ownPackage->id, 'duration_hours' => 4, 'start_time' => '08:00', 'end_time' => '17:00',
        ])->assertRedirect();
        $this->assertDatabaseHas('availabilities', ['id' => $own->id, 'starts_at' => $newDate . ' 08:00:00']);
        $this->withSession($photographerSession)->put('/schedule/' . $other->id, [
            'date' => $newDate, 'package_id' => $otherPackage->id, 'duration_hours' => 4, 'start_time' => '08:00', 'end_time' => '17:00',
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
            'name' => 'Portrait', 'price' => 150, 'duration' => 120,
            'photographer_id' => 22, 'is_active' => true,
        ]);
        $startsAt = Carbon::now()->addDays(11)->setTime(8, 0);
        $slot = Availability::create([
            'photographer_id' => 22, 'photographer_name' => 'Test Photographer', 'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(9), 'is_available' => true,
        ]);
        Booking::create([
            'client_id' => 31, 'package_id' => $package->id,
            'photographer_id' => 22, 'availability_id' => $slot->id, 'status' => 'pending',
        ]);
        $admin = ['user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'], 'token' => 'admin-token'];

        $this->withSession($admin)->get('/admin/packages')->assertOk()->assertSee('Manage packages')->assertSee('Portrait')
            ->assertDontSee('new-duration')->assertDontSee('name="duration"');
        $this->withSession($admin)->get('/admin/bookings?status=pending')
            ->assertOk()->assertSee('Manage bookings')->assertSee('Portrait')->assertSee('Test Photographer')->assertSee('pending');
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
            'duration' => 120, 'photographer_id' => 22,
        ])->assertRedirect();
        $package = PhotographyPackage::firstOrFail();
        $this->assertSame('New Portrait', $package->name);
        $this->assertTrue($package->is_active);

        $this->withSession($admin)->put('/admin/packages/' . $package->id, [
            'name' => 'Updated Portrait', 'description' => 'Updated session.', 'price' => 135,
            'duration' => 240, 'photographer_id' => 22,
        ])->assertRedirect();
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'name' => 'Updated Portrait']);

        $this->withSession($admin)->post('/admin/packages/' . $package->id . '/toggle')->assertRedirect();
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_active' => 0]);
        $this->withSession($admin)->post('/admin/packages/' . $package->id . '/toggle')->assertRedirect();
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_active' => 1]);

        $this->withSession($admin)->delete('/admin/packages/' . $package->id)->assertRedirect();
        $this->assertDatabaseMissing('packages', ['id' => $package->id]);
    }

    public function test_admin_api_can_upload_a_package_image_and_store_its_public_url(): void
    {
        $this->fakeAdminAndPhotographer();
        Storage::fake('public');
        config(['app.url' => 'http://127.0.0.1:8001']);

        $response = $this->withToken('admin-token')->post('/api/packages', [
            'name' => 'Portrait Upload', 'description' => 'Package with an uploaded image.',
            'price' => 150, 'duration' => 120, 'photographer_id' => 22,
            'image' => UploadedFile::fake()->image('portrait.webp', 800, 600),
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $imageUrl = $response->json('data.image_url');
        $this->assertStringStartsWith('http://127.0.0.1:8001/storage/packages/', $imageUrl);
        $path = str_replace('http://127.0.0.1:8001/storage/', '', $imageUrl);
        Storage::disk('public')->assertExists($path);
        $this->assertDatabaseHas('packages', ['name' => 'Portrait Upload', 'image_url' => $imageUrl]);
    }

    public function test_package_duration_is_not_set_by_admin_and_client_chooses_session_length(): void
    {
        $this->fakeAdminAndPhotographer();
        $payload = [
            'name' => 'Duration choices', 'price' => 100,
            'photographer_id' => 22,
        ];

        $package = $this->withToken('admin-token')->postJson('/api/packages', $payload + ['duration' => 360])
            ->assertCreated()->assertJsonPath('data.duration', 120)->json('data');
        $this->assertDatabaseHas('packages', ['id' => $package['id'], 'duration' => 120]);

    }

    public function test_booking_service_admin_package_form_passes_uploaded_image_to_the_api_controller(): void
    {
        Http::fake(['auth.test/api/admin/photographers' => Http::response([
            'photographers' => [['id' => 22, 'name' => 'Test Photographer', 'is_active' => true]],
        ], 200)]);
        Storage::fake('public');
        config(['app.url' => 'http://127.0.0.1:8001']);

        $this->withSession([
            'user' => ['id' => 1, 'name' => 'Admin', 'role' => 'admin'], 'token' => 'admin-token',
        ])->post('/admin/packages', [
            'name' => 'Web Upload', 'description' => 'Uploaded from the admin form.',
            'price' => 150, 'duration' => 120, 'photographer_id' => 22,
            'image' => UploadedFile::fake()->image('web-upload.jpg', 700, 500),
        ])->assertRedirect();

        $package = PhotographyPackage::where('name', 'Web Upload')->firstOrFail();
        $this->assertStringStartsWith('http://127.0.0.1:8001/storage/packages/', $package->image_url);
        Storage::disk('public')->assertExists(str_replace('http://127.0.0.1:8001/storage/', '', $package->image_url));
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
