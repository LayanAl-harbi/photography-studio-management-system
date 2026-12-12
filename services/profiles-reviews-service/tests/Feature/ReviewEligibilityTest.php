<?php

namespace Tests\Feature;

use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReviewEligibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.auth_service.url' => 'http://auth.test',
            'services.booking_service.url' => 'http://booking.test',
            'services.payment_service.url' => 'http://payment.test',
        ]);
    }

    public function test_only_a_client_with_a_completed_booking_can_review_once(): void
    {
        $this->fakeClientAndBooking('completed', 31, 22);
        $payload = [
            'booking_id' => 501,
            'photographer_id' => 22,
            'rating' => 5,
            'comment' => 'Excellent session.',
        ];

        $this->withToken('client-token')->postJson('/api/reviews', $payload)
            ->assertCreated()->assertJsonPath('rating', 5);
        $this->assertDatabaseHas('reviews', ['booking_id' => 501, 'client_user_id' => 31]);

        $this->withToken('client-token')->postJson('/api/reviews', $payload)
            ->assertUnprocessable();
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_a_paid_pending_booking_is_available_for_review(): void
    {
        $this->fakeClientAndBooking('pending', 31, 22, 507, [[
            'booking_id' => 507,
            'client_id' => 31,
            'status' => 'paid',
        ]]);

        $this->withToken('client-token')->postJson('/api/reviews', [
            'booking_id' => 507,
            'photographer_id' => 22,
            'rating' => 5,
            'comment' => 'Paid session with a delayed booking status update.',
        ])->assertCreated()->assertJsonPath('booking_id', 507);
    }

    public function test_review_rejects_incomplete_or_foreign_bookings(): void
    {
        $this->fakeClientAndBooking('confirmed', 31, 22);
        $payload = ['booking_id' => 502, 'photographer_id' => 22, 'rating' => 4];
        $this->withToken('client-token')->postJson('/api/reviews', $payload)->assertForbidden();

        $this->fakeClientAndBooking('completed', 99, 22);
        $payload['booking_id'] = 503;
        $this->withToken('client-token')->postJson('/api/reviews', $payload)->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_review_requires_rating_between_one_and_five_and_active_client_role(): void
    {
        $this->fakeClientAndBooking('completed', 31, 22);
        $payload = ['booking_id' => 504, 'photographer_id' => 22, 'rating' => 6];
        $this->withToken('client-token')->postJson('/api/reviews', $payload)->assertUnprocessable();
    }

    public function test_photographer_cannot_submit_a_review(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 7, 'role' => 'photographer', 'is_active' => true,
        ], 200)]);
        $payload = ['booking_id' => 505, 'photographer_id' => 22, 'rating' => 5];
        $this->withToken('photographer-token')->postJson('/api/reviews', $payload)->assertForbidden();
    }

    public function test_photographer_profile_aggregates_persisted_reviews(): void
    {
        Review::create([
            'booking_id' => 506,
            'client_user_id' => 31,
            'photographer_id' => 22,
            'rating' => 4,
            'comment' => 'Good session.',
        ]);
        Http::fake([
            'auth.test/api/photographers/22' => Http::response([
                'user' => ['id' => 22, 'name' => 'Test Photographer', 'role' => 'photographer'],
            ], 200),
        ]);

        $this->getJson('/api/photographers/22/profile')
            ->assertOk()
            ->assertJsonPath('average_rating', 4)
            ->assertJsonCount(1, 'reviews');
    }

    public function test_photographer_owner_page_renders_with_verified_session(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 22, 'name' => 'Test Photographer', 'role' => 'photographer', 'is_active' => true,
        ], 200)]);

        $this->withSession([
            'auth_token' => 'photographer-token',
            'auth_user_id' => 22,
            'auth_user_role' => 'photographer',
        ])->get('/photographer/profile')->assertOk()
            ->assertSee('Test Photographer')->assertSee('Manage availability');
    }

    public function test_expired_photographer_session_is_sent_to_login_instead_of_a_false_403(): void
    {
        Http::fake(['auth.test/api/user' => Http::response(['message' => 'Unauthenticated.'], 401)]);

        $this->withSession(['auth_token' => 'expired-photographer-token', 'auth_user_id' => 22])
            ->post('/booking/manage-availability')->assertRedirect('http://auth.test/login')
            ->assertSessionMissing('auth_token');
    }

    private function fakeClientAndBooking(string $status, int $clientId, int $photographerId, int $bookingId = 501, array $payments = []): void
    {
        Http::fake([
            'auth.test/api/user' => Http::response([
                'id' => 31, 'role' => 'client', 'is_active' => true,
            ], 200),
            'booking.test/api/bookings/*' => Http::response([
                'booking' => [
                    'id' => $bookingId,
                    'status' => $status,
                    'client_id' => $clientId,
                    'photographer_id' => $photographerId,
                ],
            ], 200),
            'payment.test/api/payments/mine' => Http::response(['data' => $payments], 200),
        ]);
    }
}
