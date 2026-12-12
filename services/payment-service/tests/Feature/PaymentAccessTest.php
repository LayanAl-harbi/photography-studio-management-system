<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use App\Models\Payment;
use App\Services\PaymentRecordingService;
use Tests\TestCase;

class PaymentAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.auth_service.url' => 'http://auth.test',
            'services.booking_service.url' => 'http://booking.test',
            'services.profiles_service.url' => 'http://profiles.test',
        ]);
    }

    public function test_payment_records_are_private_to_admins(): void
    {
        $this->getJson('/api/payments')->assertUnauthorized();
    }

    public function test_clients_cannot_read_payment_records(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 31, 'role' => 'client', 'is_active' => true,
        ], 200)]);
        $this->withToken('client-token')->getJson('/api/payments')->assertForbidden();
    }

    public function test_client_can_only_read_their_own_payment_records(): void
    {
        Payment::create(['booking_id' => 81, 'client_id' => 31, 'amount' => 125, 'payment_method' => 'card', 'status' => 'paid']);
        Payment::create(['booking_id' => 82, 'client_id' => 32, 'amount' => 90, 'payment_method' => 'online', 'status' => 'paid']);
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 31, 'role' => 'client', 'is_active' => true,
        ], 200)]);

        $this->withToken('client-token')->getJson('/api/payments/mine')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.booking_id', 81);
    }

    public function test_admin_can_read_payment_records(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 1, 'role' => 'admin', 'is_active' => true,
        ], 200)]);
        $this->withToken('admin-token')->getJson('/api/payments')->assertOk()->assertExactJson([]);
    }

    public function test_payment_creation_requires_an_active_authenticated_user(): void
    {
        $this->postJson('/api/payments', [])->assertUnauthorized();

        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 31, 'role' => 'client', 'is_active' => false,
        ], 200)]);
        $this->withToken('client-token')->postJson('/api/payments', [])->assertForbidden();
    }

    public function test_dashboard_aggregates_known_service_records_and_local_payments(): void
    {
        Payment::create(['booking_id' => 71, 'client_id' => 31, 'amount' => 125, 'payment_method' => 'card', 'status' => 'paid']);
        Payment::create(['booking_id' => 72, 'client_id' => 31, 'amount' => 25, 'payment_method' => 'online', 'status' => 'unpaid']);
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 1, 'name' => 'Admin', 'role' => 'admin', 'is_active' => true], 200),
            'booking.test/api/admin/bookings' => Http::response(['data' => [
                ['id' => 71, 'client_id' => 31, 'photographer_id' => 22, 'package_id' => 8, 'status' => 'pending', 'availability' => ['starts_at' => '2026-12-29 10:00:00', 'ends_at' => '2026-12-29 11:00:00']],
                ['id' => 72, 'client_id' => 32, 'photographer_id' => 22, 'package_id' => 8, 'status' => 'completed', 'availability' => ['starts_at' => '2026-12-30 10:00:00', 'ends_at' => '2026-12-30 11:00:00']],
                ['id' => 73, 'client_id' => 33, 'photographer_id' => 22, 'package_id' => 8, 'status' => 'cancelled', 'availability' => ['starts_at' => '2026-12-31 14:00:00', 'ends_at' => '2026-12-31 15:30:00']],
            ]], 200),
            'booking.test/api/packages' => Http::response(['data' => [['id' => 8, 'name' => 'Test Portrait', 'price' => '125.00']]], 200),
            'auth.test/api/admin/users' => Http::response(['users' => [['id' => 31, 'role' => 'client']]], 200),
            'auth.test/api/admin/photographers' => Http::response(['photographers' => [['id' => 22, 'name' => 'Test Photographer', 'is_active' => true]]], 200),
            'profiles.test/api/reviews' => Http::response([
                ['photographer_id' => 22, 'rating' => 5],
                ['photographer_id' => 22, 'rating' => 4],
            ], 200),
        ]);

        $this->withToken('admin-token')->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('contract_version', 1)
            ->assertJsonPath('booking_summary.total', 3)
            ->assertJsonPath('booking_summary.pending', 1)
            ->assertJsonPath('booking_summary.completed', 1)
            ->assertJsonPath('requested_times.0.slot', '10:00–11:00')
            ->assertJsonPath('requested_times.0.count', 2)
            ->assertJsonPath('top_photographer.name', 'Test Photographer')
            ->assertJsonPath('top_photographer.rating', 4.5)
            ->assertJsonPath('popular_package.name', 'Test Portrait')
            ->assertJsonPath('popular_package.count', 3)
            ->assertJsonPath('payment_summary.total_revenue', 125)
            ->assertJsonPath('payment_summary.total_transactions', 2)
            ->assertJsonPath('payment_summary.unpaid_transactions', 1);
    }

    public function test_dashboard_reports_service_failure_without_placeholder_values(): void
    {
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 1, 'role' => 'admin', 'is_active' => true], 200),
            'booking.test/api/admin/bookings' => Http::response(['message' => 'failed'], 500),
        ]);

        $this->withToken('admin-token')->getJson('/api/dashboard/stats')
            ->assertStatus(503)
            ->assertJsonFragment(['message' => 'Dashboard data is unavailable because a required service returned an error.']);
    }

    public function test_dashboard_web_page_requires_admin_session_and_has_no_fake_statistics(): void
    {
        $this->get('/dashboard')->assertRedirect('http://auth.test/login');
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 1, 'name' => 'Admin', 'role' => 'admin', 'is_active' => true,
        ], 200)]);

        $this->withSession(['auth_token' => 'admin-token'])
            ->get('/dashboard')->assertOk()->assertSee('LIVE DATA')->assertSee('No bookings')->assertDontSee('Lina Carter')->assertDontSee('48');
    }

    public function test_signed_payment_requires_a_matching_live_booking_and_is_idempotent(): void
    {
        config(['services.booking_checkout.secret' => 'test-booking-secret']);
        $canonical = ['101', '31', '125.00', 'Portrait', 'pending'];
        $signature = hash_hmac('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE), 'test-booking-secret');
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 31, 'role' => 'client', 'is_active' => true], 200),
            'booking.test/api/bookings/101' => Http::response(['booking' => [
                'id' => 101, 'client_id' => 31, 'status' => 'pending',
                'package' => ['name' => 'Portrait', 'price' => '125.00'],
            ]], 200),
        ]);

        $payload = [
            'booking_id' => 101, 'client_id' => 31, 'amount' => 125,
            'payment_method' => 'card', 'status' => 'paid',
            'package_name' => 'Portrait', 'booking_status' => 'pending',
            'booking_signature' => $signature,
        ];
        $this->withToken('client-token')->postJson('/api/payments', $payload)->assertCreated();
        $this->assertDatabaseCount('payments', 1);
        $this->withToken('client-token')->postJson('/api/payments', $payload)->assertCreated();
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['booking_id' => 101, 'client_id' => 31, 'status' => 'paid']);
    }

    public function test_signed_payment_uses_the_duration_adjusted_price_saved_on_the_booking(): void
    {
        config(['services.booking_checkout.secret' => 'test-booking-secret']);
        $canonical = ['103', '31', '187.50', 'Portrait', 'pending'];
        $signature = hash_hmac('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE), 'test-booking-secret');
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 31, 'role' => 'client', 'is_active' => true], 200),
            'booking.test/api/bookings/103' => Http::response(['booking' => [
                'id' => 103, 'client_id' => 31, 'status' => 'pending', 'price' => '187.50',
                'package' => ['name' => 'Portrait', 'price' => '125.00'],
            ]], 200),
        ]);

        $this->withToken('client-token')->postJson('/api/payments', [
            'booking_id' => 103, 'client_id' => 31, 'amount' => 187.50,
            'payment_method' => 'card', 'status' => 'paid',
            'package_name' => 'Portrait', 'booking_status' => 'pending',
            'booking_signature' => $signature,
        ])->assertCreated();

        $this->assertDatabaseHas('payments', ['booking_id' => 103, 'amount' => 187.50, 'status' => 'paid']);
    }

    public function test_booking_handoff_verifies_payload_and_opens_cart_with_session_details(): void
    {
        config([
            'services.booking_checkout.secret' => 'test-booking-secret',
            'services.auth_service.profile_handoff_secret' => 'test-profile-secret',
        ]);
        $canonical = [
            '104', '31', 'Client', '225.00', 'Portrait', 'Dana',
            '2027-01-15T10:00:00+03:00', '2027-01-15T14:00:00+03:00',
            '4', 'pending', '44', '',
        ];
        $signature = hash_hmac('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE), 'test-booking-secret');
        Http::fake([
            'auth.test/api/profile-handoff/redeem' => Http::response([
                'token' => 'client-token', 'user_id' => 31, 'role' => 'client',
            ], 200),
            'auth.test/api/user' => Http::response([
                'id' => 31, 'name' => 'Client', 'role' => 'client', 'is_active' => true,
            ], 200),
        ]);

        $this->post('/auth/handoff', [
            'code' => str_repeat('a', 64),
            'booking_id' => 104,
            'client_id' => 31,
            'client_name' => 'Client',
            'amount' => '225.00',
            'package_name' => 'Portrait',
            'photographer_name' => 'Dana',
            'starts_at' => '2027-01-15T10:00:00+03:00',
            'ends_at' => '2027-01-15T14:00:00+03:00',
            'duration_hours' => 4,
            'booking_status' => 'pending',
            'package_id' => 44,
            'package_image_url' => '',
            'signature' => $signature,
        ])->assertRedirect(route('cart'));

        $this->get('/cart')->assertOk()
            ->assertSee('Portrait')
            ->assertSee('Dana')
            ->assertSee('Jan 15, 2027')
            ->assertSee('4 hours')
            ->assertSee('225.00 SAR');
    }

    public function test_payment_is_not_recorded_when_booking_service_is_unavailable(): void
    {
        config(['services.booking_checkout.secret' => 'test-booking-secret']);
        $canonical = ['102', '31', '125.00', 'Portrait', 'pending'];
        $signature = hash_hmac('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE), 'test-booking-secret');
        Http::fake([
            'auth.test/api/user' => Http::response(['id' => 31, 'role' => 'client', 'is_active' => true], 200),
            'booking.test/api/bookings/102' => Http::response(['message' => 'unavailable'], 500),
        ]);

        $this->withToken('client-token')->postJson('/api/payments', [
            'booking_id' => 102, 'client_id' => 31, 'amount' => 125,
            'payment_method' => 'card', 'status' => 'paid',
            'package_name' => 'Portrait', 'booking_status' => 'pending',
            'booking_signature' => $signature,
        ])->assertStatus(503);

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_repeated_payment_recording_is_idempotent_and_cannot_change_booking_amount(): void
    {
        $service = app(PaymentRecordingService::class);
        $first = $service->record(['booking_id' => 201, 'client_id' => 31, 'amount' => 75, 'payment_method' => 'online', 'status' => 'unpaid']);
        $second = $service->record(['booking_id' => 201, 'client_id' => 31, 'amount' => 75, 'payment_method' => 'card', 'status' => 'paid']);
        $retry = $service->record(['booking_id' => 201, 'client_id' => 31, 'amount' => 75, 'payment_method' => 'online', 'status' => 'paid']);

        $this->assertSame($first->id, $second->id);
        $this->assertSame($first->id, $retry->id);
        $this->assertSame('paid', $retry->status);
        $this->assertDatabaseCount('payments', 1);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $service->record(['booking_id' => 201, 'client_id' => 31, 'amount' => 76, 'payment_method' => 'online', 'status' => 'paid']);
    }
}
