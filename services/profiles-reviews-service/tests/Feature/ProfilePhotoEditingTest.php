<?php

namespace Tests\Feature;

use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoEditingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.auth_service.url' => 'http://auth.test']);
        Storage::fake('public');
    }

    public function test_profile_edit_form_has_no_photo_upload_control(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 22, 'name' => 'Dana', 'role' => 'photographer', 'is_active' => true,
        ], 200)]);

        $this->withSession(['auth_token' => 'photographer-token'])
            ->get('/profile/edit')
            ->assertOk()
            ->assertSee('name="phone"', false)
            ->assertSee('name="address"', false)
            ->assertDontSee('profile_image')
            ->assertDontSee('type="file"', false)
            ->assertDontSee('multipart/form-data');
    }

    public function test_profile_form_update_ignores_uploaded_photo_and_saves_other_fields(): void
    {
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 22, 'name' => 'Dana', 'role' => 'photographer', 'is_active' => true,
        ], 200)]);

        $this->withSession(['auth_token' => 'photographer-token'])
            ->put('/profile/edit', [
                'phone' => '0501234567',
                'address' => 'Riyadh',
                'profile_image' => UploadedFile::fake()->image('photo.jpg'),
            ])
            ->assertRedirect(route('photographer.profile'));

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => 22,
            'phone' => '0501234567',
            'address' => 'Riyadh',
            'profile_image' => null,
        ]);
        $this->assertSame([], Storage::disk('public')->allFiles('profile-images'));
    }

    public function test_profile_api_update_ignores_profile_image_url_and_preserves_existing_photo(): void
    {
        UserProfile::create([
            'user_id' => 22,
            'phone' => '0500000000',
            'profile_image' => '/storage/profile-images/existing.jpg',
        ]);
        Http::fake(['auth.test/api/user' => Http::response([
            'id' => 22, 'name' => 'Dana', 'role' => 'photographer', 'is_active' => true,
        ], 200)]);

        $this->withToken('photographer-token')->putJson('/api/profiles/22', [
            'phone' => '0501234567',
            'profile_image' => 'https://example.test/new-photo.jpg',
        ])->assertOk();

        $this->assertDatabaseHas('user_profiles', [
            'user_id' => 22,
            'phone' => '0501234567',
            'profile_image' => '/storage/profile-images/existing.jpg',
        ]);
    }
}
