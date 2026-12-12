<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_language_persists_across_requests(): void
    {
        $response = $this->withHeader('Referer', url('/reviews'))
            ->get('/lang/ar')
            ->assertRedirect(url('/reviews'));
        $localeCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'atelier_locale');
        $this->assertSame('ar', $localeCookie?->getValue());

        $this->withUnencryptedCookie('atelier_locale', 'ar')
            ->get('/reviews')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false);
    }

    public function test_english_language_persists_across_requests(): void
    {
        $response = $this->withHeader('Referer', url('/reviews'))
            ->get('/lang/en')
            ->assertRedirect(url('/reviews'));
        $localeCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'atelier_locale');
        $this->assertSame('en', $localeCookie?->getValue());

        $this->withUnencryptedCookie('atelier_locale', 'en')
            ->get('/reviews')
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', false);
    }

    public function test_client_profile_heading_uses_the_complete_profile_translation(): void
    {
        app()->setLocale('en');
        $this->view('profiles.show', [
            'profile' => null,
            'id' => 1,
            'user' => ['name' => 'Client'],
        ])->assertSee('My Profile', false);

        app()->setLocale('ar');
        $this->view('profiles.show', [
            'profile' => null,
            'id' => 1,
            'user' => ['name' => 'Client'],
        ])->assertSee('ملفي الشخصي', false)
            ->assertDontSee('ملفي الملف الشخصي', false);
    }
}
