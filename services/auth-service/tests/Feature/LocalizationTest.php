<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_auth_pages_render_english_by_default(): void
    {
        foreach (['/login', '/register', '/admin'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('lang="en" dir="ltr"', false);
        }

        $this->get('/login')->assertSee('Sign in', false);
        $this->get('/register')->assertSee('Create an Account', false);
        $this->get('/admin')->assertSee('Studio Dashboard', false);
    }

    public function test_switching_to_arabic_persists_for_subsequent_auth_pages(): void
    {
        $response = $this->get('/language/ar?redirect=%2Flogin')
            ->assertRedirect('/login');

        $localeCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'atelier_locale');

        $this->assertSame('ar', $localeCookie?->getValue());
        $this->assertSame('ar', session('locale'));

        $this->withSession(['locale' => 'ar'])
            ->get('/login')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('تسجيل الدخول', false);

        $this->withSession(['locale' => 'ar'])
            ->get('/register')
            ->assertOk()
            ->assertSee('إنشاء حساب', false);

        $this->withSession(['locale' => 'ar'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('لوحة الاستوديو', false);
    }

    public function test_api_validation_uses_the_requested_language(): void
    {
        $this->withHeaders(['Accept-Language' => 'ar'])
            ->postJson('/api/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password'])
            ->assertJsonFragment(['حقل الاسم مطلوب.']);
    }

    public function test_admin_role_filter_options_keep_their_values_and_render_translated_labels(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('<option value="all">All Roles</option>', false)
            ->assertSee('<option value="client">Clients</option>', false)
            ->assertSee('<option value="photographer">Photographers</option>', false);

        $this->withSession(['locale' => 'ar'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('<option value="all">جميع الأدوار</option>', false)
            ->assertSee('<option value="client">العملاء</option>', false)
            ->assertSee('<option value="photographer">المصورون</option>', false);
    }

    public function test_language_switch_rejects_external_redirect_targets(): void
    {
        $this->get('/language/ar?redirect=https%3A%2F%2Fexample.com')
            ->assertRedirect('/');

        $this->get('/language/ar?redirect=%2F%2Fevil.example')
            ->assertRedirect('/');
    }

    public function test_localhost_requests_are_canonicalized_to_the_shared_cookie_host(): void
    {
        $this->get('http://localhost:8002/login')
            ->assertRedirect('http://127.0.0.1:8002/login');
    }
}
