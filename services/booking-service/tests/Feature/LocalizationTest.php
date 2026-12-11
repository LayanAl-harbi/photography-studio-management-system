<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_language_persists_across_requests(): void
    {
        $response = $this->withHeader('Referer', url('/packages'))
            ->get('/lang/ar')
            ->assertRedirect(url('/packages'));
        $localeCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'atelier_locale');
        $this->assertSame('ar', $localeCookie?->getValue());

        $this->withUnencryptedCookie('atelier_locale', 'ar')
            ->get('/packages')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('باقات التصوير', false);
    }

    public function test_english_language_persists_across_requests(): void
    {
        $response = $this->withHeader('Referer', url('/packages'))
            ->get('/lang/en')
            ->assertRedirect(url('/packages'));
        $localeCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'atelier_locale');
        $this->assertSame('en', $localeCookie?->getValue());

        $this->withUnencryptedCookie('atelier_locale', 'en')
            ->get('/packages')
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('Photography Packages', false);
    }
}
