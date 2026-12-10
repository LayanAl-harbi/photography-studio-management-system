<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.payment_service.url' => 'http://payment.test']);
    }

    public function test_admin_payment_proxy_forwards_authentication_and_returns_empty_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('qa-admin')->plainTextToken;
        Http::fake(['payment.test/api/payments' => Http::response([], 200)]);

        $this->withToken($token)->getJson('/api/admin/payments')->assertOk()->assertExactJson([]);

        Http::assertSent(fn (ClientRequest $request) =>
            $request->url() === 'http://payment.test/api/payments'
            && $request->hasHeader('Authorization', 'Bearer ' . $token)
        );
    }

    public function test_admin_payment_proxy_returns_existing_payment_rows(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('qa-admin')->plainTextToken;
        Http::fake(['payment.test/api/payments' => Http::response([
            ['id' => 4, 'booking_id' => 71, 'client_id' => 31, 'amount' => '125.00', 'status' => 'paid'],
        ], 200)]);

        $this->withToken($token)->getJson('/api/admin/payments')->assertOk()
            ->assertJsonPath('0.booking_id', 71)->assertJsonPath('0.status', 'paid');
    }

    public function test_browser_api_preflight_allows_local_service_origins(): void
    {
        $this->withHeaders([
            'Origin' => 'http://127.0.0.1:8001',
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'authorization,accept',
        ])->options('/api/admin/payments')->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:8001');
    }
}
