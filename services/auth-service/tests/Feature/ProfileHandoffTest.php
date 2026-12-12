<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileHandoffTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-profile-handoff-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.profile_handoff.secret' => self::SECRET]);
    }

    public function test_client_can_request_booking_handoff(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->issue($user, 'booking')
            ->assertOk()
            ->assertJsonStructure(['code', 'expires_in'])
            ->assertJsonPath('expires_in', 60);
    }

    public function test_client_can_request_package_browse_handoff(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->issue($user, 'booking_browse')
            ->assertOk()
            ->assertJsonStructure(['code', 'expires_in']);
    }

    public function test_client_can_request_payment_handoff(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->issue($user, 'payments')
            ->assertOk()
            ->assertJsonStructure(['code', 'expires_in']);
    }

    public function test_client_can_request_profiles_reviews_handoff(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->issue($user, 'profiles_reviews')
            ->assertOk()
            ->assertJsonPath('expires_in', 60);
    }

    public function test_omitted_audience_defaults_to_profiles_reviews(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $token = $user->createToken('handoff-test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/profile-handoff');

        $response->assertOk();
        $this->redeem($response->json('code'), 'profiles_reviews')
            ->assertOk()
            ->assertJsonPath('user_id', $user->id);
    }

    public function test_photographer_can_request_profiles_reviews_handoff(): void
    {
        $user = User::factory()->create(['role' => 'photographer']);

        $this->issue($user, 'profiles_reviews')
            ->assertOk()
            ->assertJsonPath('expires_in', 60);
    }

    public function test_photographer_cannot_request_booking_handoff(): void
    {
        $user = User::factory()->create(['role' => 'photographer']);

        $this->issue($user, 'booking')->assertForbidden();
    }

    public function test_photographer_can_request_booking_management_handoff_only(): void
    {
        $user = User::factory()->create(['role' => 'photographer']);

        $this->issue($user, 'booking_management')->assertOk()->assertJsonStructure(['code', 'expires_in']);
        $this->issue($user, 'payments_dashboard')->assertForbidden();
    }

    public function test_admin_can_request_management_and_payment_dashboard_handoffs(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->issue($user, 'booking_management')->assertOk()->assertJsonStructure(['code', 'expires_in']);
        $this->issue($user, 'payments_dashboard')->assertOk()->assertJsonStructure(['code', 'expires_in']);
        $this->issue($user, 'payments')->assertForbidden();
    }

    public function test_client_cannot_request_privileged_service_handoffs(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->issue($user, 'booking_management')->assertForbidden();
        $this->issue($user, 'payments_dashboard')->assertForbidden();
    }

    public function test_admin_cannot_request_a_handoff(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $token = $user->createToken('handoff-test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/profile-handoff', ['audience' => 'booking'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Only client accounts can book sessions.');
    }

    public function test_redemption_requires_a_matching_audience(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $token = $user->createToken('handoff-test')->plainTextToken;
        $code = $this->withToken($token)
            ->postJson('/api/profile-handoff', ['audience' => 'booking'])
            ->assertOk()
            ->json('code');

        $this->redeem($code, 'profiles_reviews')->assertGone();

        $this->redeem($code, 'booking')
            ->assertOk()
            ->assertJsonPath('token', $token)
            ->assertJsonPath('user_id', $user->id)
            ->assertJsonPath('role', 'client');
    }

    public function test_expired_handoff_code_cannot_be_redeemed(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $code = $this->issue($user, 'booking')->assertOk()->json('code');

        $this->travel(61)->seconds();

        $this->redeem($code, 'booking')->assertGone();
    }

    public function test_handoff_code_can_only_be_redeemed_once(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $code = $this->issue($user, 'booking')->assertOk()->json('code');

        $this->redeem($code, 'booking')->assertOk();
        $this->redeem($code, 'booking')->assertGone();
    }

    private function issue(User $user, string $audience)
    {
        $token = $user->createToken('handoff-test')->plainTextToken;

        return $this->withToken($token)
            ->postJson('/api/profile-handoff', ['audience' => $audience]);
    }

    private function redeem(string $code, string $audience)
    {
        return $this->withHeader('X-Profile-Handoff-Secret', self::SECRET)
            ->postJson('/api/profile-handoff/redeem', [
                'code' => $code,
                'audience' => $audience,
            ]);
    }
}
