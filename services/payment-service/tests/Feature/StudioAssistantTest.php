<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudioAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.booking_service.url' => 'http://booking.test',
            'services.auth_service.url' => 'http://auth.test',
            'services.profiles_service.url' => 'http://profiles.test',
            'services.studio_assistant.openai_api_key' => null,
            'services.studio_assistant.gemini_api_key' => null,
        ]);
    }

    public function test_local_assistant_answers_with_live_package_prices(): void
    {
        Http::fake([
            'booking.test/api/packages' => Http::response(['data' => [[
                'name' => 'Portrait',
                'description' => 'A studio portrait session.',
                'price' => '100.00',
            ]]], 200),
            'auth.test/api/photographers' => Http::response(['data' => []], 200),
        ]);

        $this->postJson('/api/assistant/ask', [
            'question' => 'How much is a 4-hour or 6-hour session?',
            'locale' => 'en',
        ])->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonPath('answer', fn (string $answer): bool => str_contains($answer, 'Portrait')
                && str_contains($answer, '100.00 SAR')
                && str_contains($answer, '150.00 SAR')
                && str_contains($answer, '200.00 SAR'));
    }

    public function test_assistant_falls_back_to_live_local_answers_when_ai_provider_fails(): void
    {
        config(['services.studio_assistant.openai_api_key' => 'test-key']);
        Http::fake([
            'booking.test/api/packages' => Http::response(['data' => [[
                'name' => 'Portrait', 'price' => '100.00',
            ]]], 200),
            'auth.test/api/photographers' => Http::response(['data' => []], 200),
            'api.openai.com/v1/chat/completions' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $this->postJson('/api/assistant/ask', [
            'question' => 'What packages do you offer?',
            'locale' => 'en',
        ])->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonPath('answer', fn (string $answer): bool => str_contains($answer, 'Portrait')
                && str_contains($answer, '150.00 SAR'));
    }

    public function test_local_assistant_supports_arabic_questions_and_digit_forms(): void
    {
        Http::fake([
            'booking.test/api/packages' => Http::response(['data' => [[
                'name' => 'Portrait', 'price' => '100.00',
            ]]], 200),
            'auth.test/api/photographers' => Http::response(['data' => []], 200),
        ]);

        $this->postJson('/api/assistant/ask', [
            'question' => 'كم سعر جلسة ٤ أو ٦ ساعات؟',
            'locale' => 'ar',
        ])->assertOk()
            ->assertJsonPath('source', 'local')
            ->assertJsonPath('answer', fn (string $answer): bool => str_contains($answer, 'الباقات والأسعار')
                && str_contains($answer, '150.00 ر.س')
                && str_contains($answer, '200.00 ر.س'));
    }

    public function test_local_assistant_includes_live_photographer_specialties_when_available(): void
    {
        Http::fake([
            'booking.test/api/packages' => Http::response(['data' => []], 200),
            'auth.test/api/photographers' => Http::response(['data' => [
                ['id' => 22, 'name' => 'Dana'],
            ]], 200),
            'profiles.test/api/photographers/22/profile' => Http::response([
                'photographer' => ['id' => 22, 'name' => 'Dana', 'specialty' => 'Portrait and family photography'],
            ], 200),
        ]);

        $this->postJson('/api/assistant/ask', [
            'question' => 'Who are your photographers?',
            'locale' => 'en',
        ])->assertOk()
            ->assertJsonPath('answer', fn (string $answer): bool => str_contains($answer, 'Dana')
                && str_contains($answer, 'Portrait and family photography'));
    }

    public function test_assistant_explains_booking_hours_and_out_of_scope_fallback(): void
    {
        Http::fake([
            'booking.test/api/packages' => Http::response(['data' => []], 200),
            'auth.test/api/photographers' => Http::response(['data' => []], 200),
        ]);

        $this->postJson('/api/assistant/ask', [
            'question' => 'How do I book and pay?',
            'locale' => 'en',
        ])->assertOk()->assertJsonPath('answer', fn (string $answer): bool => str_contains($answer, 'available time')
            && str_contains($answer, 'card or online')
            && str_contains($answer, 'Cancel & release slot'));

        $this->postJson('/api/assistant/ask', [
            'question' => 'What are your studio hours?',
            'locale' => 'ar',
        ])->assertOk()->assertJsonPath('answer', fn (string $answer): bool => str_contains($answer, '08:00')
            && str_contains($answer, '10:00 مساءً'));

        $this->postJson('/api/assistant/ask', [
            'question' => 'Can you help me with something else?',
            'locale' => 'en',
        ])->assertOk()->assertJsonPath('answer', fn (string $answer): bool => str_contains($answer, 'packages')
            && str_contains($answer, 'payment'));
    }

    public function test_shared_layout_renders_the_assistant_widget_in_both_locales(): void
    {
        Http::fake([
            'booking.test/api/packages' => Http::response(['data' => []], 200),
            'auth.test/api/photographers' => Http::response(['data' => []], 200),
            'profiles.test/api/reviews' => Http::response([], 200),
        ]);

        $this->withSession(['locale' => 'en'])->get('/')
            ->assertOk()->assertSee('Mini Studio Assistant')->assertSee('What packages do you offer?');
        $this->withSession(['locale' => 'ar'])->get('/')
            ->assertOk()->assertSee('مساعد أتيليه فريم')->assertSee('ما الباقات المتاحة؟');
    }
}
