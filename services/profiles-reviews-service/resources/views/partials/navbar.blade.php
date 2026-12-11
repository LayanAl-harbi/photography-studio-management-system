@php($atelierSignedIn = session()->has('auth_token') && session()->has('auth_user_id'))
@php($atelierIsPhotographer = $atelierSignedIn && session('auth_user_role') === 'photographer')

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

<nav class="navbar navbar-expand-lg atelier-navbar">
  <div class="container-fluid p-0">
    <a href="{{ $atelierSignedIn ? route('service.continue','payment') : rtrim((string) config('services.payment_service.url'), '/') . '/' }}" class="atelier-brand">Atelier Frame<small>PHOTOGRAPHY STUDIO</small></a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#atelierMainNav" aria-controls="atelierMainNav" aria-expanded="false" aria-label="{{ app()->getLocale()==='ar' ? 'فتح قائمة التنقل' : 'Toggle navigation' }}"><span class="navbar-toggler-icon"></span></button>

    <div class="collapse navbar-collapse justify-content-end" id="atelierMainNav">
      <ul class="navbar-nav align-items-lg-center gap-lg-2 mt-3 mt-lg-0">

        @unless($atelierIsPhotographer)
          <li class="nav-item"><a class="atelier-link" href="{{ $atelierSignedIn ? route('service.continue','payment') : rtrim((string) config('services.payment_service.url'), '/') . '/' }}">{{ app()->getLocale()==='ar' ? 'الرئيسية' : 'Home' }}</a></li>
          <li class="nav-item"><a class="atelier-link" href="{{ $atelierSignedIn ? route('service.continue','booking') : rtrim((string) config('services.booking_service.url'), '/') . '/packages' }}">{{ app()->getLocale()==='ar' ? 'الباقات' : 'Packages' }}</a></li>
        @endunless

        @if($atelierSignedIn)
          <li class="nav-item"><a class="atelier-link" href="{{ route('profile.me') }}">{{ app()->getLocale()==='ar' ? 'الملف الشخصي' : 'Profile' }}</a></li>
          <li class="nav-item"><form method="POST" action="{{ route('auth.logout') }}">@csrf<button class="atelier-action bg-transparent" type="submit">{{ app()->getLocale()==='ar' ? 'تسجيل الخروج' : 'Logout' }}</button></form></li>
        @else
          <li class="nav-item"><a class="atelier-link" href="{{ rtrim((string) config('services.auth_service.url'), '/') }}/login">{{ app()->getLocale()==='ar' ? 'تسجيل الدخول' : 'Login' }}</a></li>
          <li class="nav-item"><a class="atelier-action" href="{{ rtrim((string) config('services.auth_service.url'), '/') }}/register">{{ app()->getLocale()==='ar' ? 'ابدأ الآن' : 'Get Started' }}</a></li>
        @endif

        <li class="nav-item ms-lg-2"><div class="atelier-language" aria-label="{{ app()->getLocale()==='ar' ? 'اللغة' : 'Language' }}">
          <a href="{{ route('language.switch','en') }}" lang="en" dir="ltr" aria-current="{{ app()->isLocale('en') ? 'page' : 'false' }}">EN</a>
          <a href="{{ route('language.switch','ar') }}" lang="ar" dir="rtl" aria-current="{{ app()->isLocale('ar') ? 'page' : 'false' }}">AR</a>
        </div></li>

      </ul>
    </div>
  </div>
</nav>
