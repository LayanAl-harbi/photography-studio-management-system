<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_arabic_language_persists_across_requests(): void
    {
        $response = $this->withHeader('Referer', url('/'))
            ->get('/lang/ar')
            ->assertRedirect(url('/'));
        $localeCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'atelier_locale');
        $this->assertSame('ar', $localeCookie?->getValue());

        $this->withUnencryptedCookie('atelier_locale', 'ar')
            ->get('/')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false);
    }

    public function test_english_language_persists_across_requests(): void
    {
        $response = $this->withHeader('Referer', url('/'))
            ->get('/lang/en')
            ->assertRedirect(url('/'));
        $localeCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'atelier_locale');
        $this->assertSame('en', $localeCookie?->getValue());

        $this->withUnencryptedCookie('atelier_locale', 'en')
            ->get('/')
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', false);
    }
}
