<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_client_and_returns_a_valid_sanctum_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Client',
            'email' => 'new-client@example.test',
            'password' => 'ClientPass123',
            'password_confirmation' => 'ClientPass123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Registration successful.')
            ->assertJsonPath('user.name', 'New Client')
            ->assertJsonPath('user.email', 'new-client@example.test')
            ->assertJsonPath('user.role', 'client')
            ->assertJsonStructure(['token']);

        $this->withToken($response->json('token'))
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', 'new-client@example.test')
            ->assertJsonPath('role', 'client');
    }

    public function test_duplicate_email_is_rejected_without_creating_another_user(): void
    {
        User::factory()->create(['email' => 'existing@example.test']);

        $response = $this->postJson('/api/register', [
            'name' => 'Duplicate Client',
            'email' => 'existing@example.test',
            'password' => 'ClientPass123',
            'password_confirmation' => 'ClientPass123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('email')
            ->assertJsonMissingPath('token');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_registration_data_is_rejected_without_creating_a_user(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Client',
            'email' => 'new-client@example.test',
            'password' => 'ClientPass123',
            'password_confirmation' => 'DifferentPass123',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('password')
            ->assertJsonMissingPath('token');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_existing_login_flow_still_returns_a_token_for_registered_users(): void
    {
        User::factory()->create([
            'email' => 'login-client@example.test',
            'password' => 'ClientPass123',
            'role' => 'client',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'login-client@example.test',
            'password' => 'ClientPass123',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonPath('user.email', 'login-client@example.test')
            ->assertJsonStructure(['token']);

        $this->withToken($response->json('token'))
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', 'login-client@example.test');
    }
}
