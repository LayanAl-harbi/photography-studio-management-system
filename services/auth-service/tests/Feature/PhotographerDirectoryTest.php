<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhotographerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_photographer_identity_is_available_to_profile_consumers(): void
    {
        $photographer = User::create([
            'name' => 'Test Photographer',
            'email' => 'photographer@example.test',
            'password' => 'secret-password',
            'role' => 'photographer',
            'is_active' => true,
        ]);

        $this->getJson('/api/photographers/' . $photographer->id)
            ->assertOk()
            ->assertJsonPath('user.id', $photographer->id)
            ->assertJsonPath('user.role', 'photographer')
            ->assertJsonMissingPath('user.email');
    }

    public function test_inactive_users_and_non_photographers_are_not_in_public_directory(): void
    {
        $client = User::create([
            'name' => 'Client', 'email' => 'client@example.test',
            'password' => 'secret-password', 'role' => 'client', 'is_active' => true,
        ]);
        $inactivePhotographer = User::create([
            'name' => 'Inactive Photographer', 'email' => 'inactive@example.test',
            'password' => 'secret-password', 'role' => 'photographer', 'is_active' => false,
        ]);

        $this->getJson('/api/photographers/' . $client->id)->assertNotFound();
        $this->getJson('/api/photographers/' . $inactivePhotographer->id)->assertNotFound();
    }
}
