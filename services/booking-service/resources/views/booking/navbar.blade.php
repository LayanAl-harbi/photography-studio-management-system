<style>
  .atelier-navbar{background:#c9def6;border-bottom:1px solid #583522;min-height:90px;padding:19px 5%}
  .atelier-navbar .atelier-brand{font:italic 32px/1 'Playfair Display',Georgia,serif;color:#583522;text-decoration:none;white-space:nowrap}
  .atelier-navbar .atelier-brand small{display:block;margin-top:7px;font:600 10px 'DM Sans',Arial,sans-serif;letter-spacing:3px}
  .atelier-navbar .atelier-link{color:#463a35!important;text-decoration:none;font-size:15px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;padding:10px 11px;white-space:nowrap}
  .atelier-navbar .atelier-link:hover,.atelier-navbar .atelier-link[aria-current=page]{color:#8c5c43!important}
  .atelier-navbar .atelier-action{display:inline-block;border:1px solid #816451;border-radius:22px;padding:9px 16px;color:#583522!important;text-decoration:none;font-size:14px;font-weight:700;white-space:nowrap}
  .atelier-navbar .atelier-action:hover{background:#583522;color:#fff!important}
  .atelier-navbar .atelier-language{direction:ltr;display:flex;align-items:center;gap:5px;white-space:nowrap}
  .atelier-navbar .atelier-language a{border:1px solid #816451;border-radius:18px;padding:7px 11px;color:#583522;text-decoration:none;font-size:13px;font-weight:700}
  .atelier-navbar .atelier-language a[aria-current=page]{background:#583522;color:#fff}
</style>
@php($atelierBookingClient = isset($isClient) ? (bool) $isClient : session()->has('auth_token'))
<nav class="navbar navbar-expand-lg atelier-navbar">
  <div class="container-fluid px-0">
    <a class="atelier-brand" href="{{ $atelierBookingClient ? route('booking.continue.home') : rtrim((string) config('services.payment_service.url'), '/') . '/' }}">Atelier Frame<small>PHOTOGRAPHY STUDIO</small></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#atelierMainNav" aria-controls="atelierMainNav" aria-expanded="false" aria-label="{{ app()->isLocale('ar') ? 'فتح قائمة التنقل' : 'Toggle navigation' }}"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse justify-content-end" id="atelierMainNav">
      <ul class="navbar-nav align-items-lg-center gap-lg-2 mt-3 mt-lg-0">
        <li class="nav-item"><a class="atelier-link" href="{{ $atelierBookingClient ? route('booking.continue.home') : rtrim((string) config('services.payment_service.url'), '/') . '/' }}">{{ app()->isLocale('ar') ? 'الرئيسية' : 'Home' }}</a></li>
        <li class="nav-item"><a class="atelier-link" href="{{ route('booking.packages') }}" aria-current="page">{{ app()->isLocale('ar') ? 'الباقات' : 'Packages' }}</a></li>
        @if($atelierBookingClient)
          <li class="nav-item"><a class="atelier-link" href="{{ rtrim((string) config('services.profiles_reviews.url'), '/') }}/my-profile">{{ app()->isLocale('ar') ? 'الملف الشخصي' : 'Profile' }}</a></li>
          <li class="nav-item"><form method="post" action="{{ route('booking.logout') }}">@csrf<button type="submit" class="atelier-action bg-transparent">{{ app()->isLocale('ar') ? 'تسجيل الخروج' : 'Logout' }}</button></form></li>
        @else
          <li class="nav-item"><a class="atelier-link" href="{{ rtrim((string) config('services.auth_service.url'), '/') }}/login">{{ app()->isLocale('ar') ? 'تسجيل الدخول' : 'Login' }}</a></li>
          <li class="nav-item"><a class="atelier-action" href="{{ rtrim((string) config('services.auth_service.url'), '/') }}/register">{{ app()->isLocale('ar') ? 'ابدأ الآن' : 'Get Started' }}</a></li>
        @endif
        <li class="nav-item ms-lg-2"><div class="atelier-language" aria-label="{{ app()->isLocale('ar') ? 'اللغة' : 'Language' }}"><a href="{{ route('language.switch','en') }}" lang="en" dir="ltr" aria-current="{{ app()->isLocale('en') ? 'page' : 'false' }}">EN</a><a href="{{ route('language.switch','ar') }}" lang="ar" dir="rtl" aria-current="{{ app()->isLocale('ar') ? 'page' : 'false' }}">AR</a></div></li>
      </ul>
    </div>
  </div>
</nav>
