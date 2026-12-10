<?php

namespace Tests\Integration;

use App\Models\Review;
use Tests\TestCase;

class IsolatedMySqlProfileIntegrationTest extends TestCase
{
    public function test_photographer_profile_combines_the_real_auth_response_with_persisted_reviews(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertStringStartsWith('qa2_profiles_', (string) config('database.connections.mysql.database'));
        $this->assertSame('http://127.0.0.1:18102', rtrim((string) config('services.auth_service.url'), '/'));

        $reviews = Review::query()->where('photographer_id', 2)->latest()->get();
        $this->assertNotEmpty($reviews, 'The isolated MySQL fixture must contain persisted reviews.');

        $response = $this->getJson('/api/photographers/2/profile')
            ->assertOk()
            ->assertJsonPath('photographer.id', 2)
            ->assertJsonPath('photographer.name', 'Test Photographer')
            ->assertJsonPath('photographer.role', 'photographer');

        $this->assertEquals($reviews->avg('rating'), $response->json('average_rating'));
        $this->assertCount($reviews->count(), $response->json('reviews'));

        foreach ($reviews as $review) {
            $response->assertJsonFragment([
                'rating' => $review->rating,
                'comment' => $review->comment,
            ]);
        }
    }
}
