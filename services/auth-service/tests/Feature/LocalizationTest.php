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

    public function test_admin_dashboard_labels_and_payment_values_are_localized(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('id="payment-dashboard-button">Dashboard</button>', false)
            ->assertSee('id="admin-availability-package"', false)
            ->assertSee('id="admin-availability-duration-2"', false)
            ->assertSee('id="admin-availability-duration-4"', false)
            ->assertSee('id="admin-availability-duration-6"', false)
            ->assertSee('package_id: packageId', false)
            ->assertSee('id="admin-availability-photographer-name"', false)
            ->assertSee('id="admin-booking-photographer-name"', false)
            ->assertSee('booking.package?.photographer_id', false)
            ->assertDontSee('id="admin-availability-photographer"', false)
            ->assertDontSee('admin-package-duration')
            ->assertDontSee('Payments dashboard')
            ->assertDontSee('Quick Actions')
            ->assertDontSee('Manage Accounts')
            ->assertSee('${DASHBOARD_TEXT.change_status}', false)
            ->assertSee('${paymentValue(payment.payment_method)}', false)
            ->assertSee('${paymentValue(payment.status)}', false)
            ->assertSee('toggleUserStatus', false)
            ->assertSee('changeUserRole', false);

        $this->withSession(['locale' => 'ar'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('id="payment-dashboard-button">لوحة التحكم</button>', false)
            ->assertSee('${DASHBOARD_TEXT.change_status}', false);

        $this->assertSame('Change Status', __('ui.dashboard.js.change_status', [], 'en'));
        $this->assertSame('تغيير الحالة', __('ui.dashboard.js.change_status', [], 'ar'));
        $this->assertSame('paid', __('ui.dashboard.js.payment_values.paid', [], 'en'));
        $this->assertSame('online', __('ui.dashboard.js.payment_values.online', [], 'en'));
        $this->assertSame('مدفوع', __('ui.dashboard.js.payment_values.paid', [], 'ar'));
        $this->assertSame('إلكتروني', __('ui.dashboard.js.payment_values.online', [], 'ar'));
    }

    public function test_admin_booking_time_empty_and_error_states_and_statuses_are_localized(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('"no_available_time_slots":"No available time slots"', false)
            ->assertSee('"confirmed":"Confirmed"', false)
            ->assertSee('"pending":"Pending"', false)
            ->assertSee('"failed":"failed"', false)
            ->assertSee('"available_times_load_failed":"Available times could not be loaded. Please retry."', false)
            ->assertSee('DASHBOARD_TEXT.booking_statuses[status]', false)
            ->assertSee('DASHBOARD_TEXT.no_available_time_slots', false)
            ->assertDontSee('select.innerHTML = `<option value="">${escapeHTML(error.message)}</option>`', false);

        $this->withSession(['locale' => 'ar'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('"no_available_time_slots":"لا توجد أوقات متاحة"', false)
            ->assertSee('"confirmed":"مؤكد"', false)
            ->assertSee('"pending":"قيد الانتظار"', false)
            ->assertSee('"failed":"فشل"', false)
            ->assertSee('"available_times_load_failed":"تعذر تحميل الأوقات المتاحة. حاول مرة أخرى."', false);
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
