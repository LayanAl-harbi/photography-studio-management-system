<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title', 'Atelier Frame — Photography Studio')</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ app()->isLocale('ar') ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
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
  @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100" style="--bs-body-bg:#faf7f1; --bs-body-color:#34241e; --bs-body-font-family:'DM Sans',sans-serif;">

  @if(!request()->routeIs('dashboard'))
  <!-- Shared Navigation Bar -->
  <nav class="navbar navbar-expand-lg atelier-navbar">
    <div class="container-fluid px-0">
      <a class="atelier-brand" href="{{ url('/') }}">Atelier Frame<small>PHOTOGRAPHY STUDIO</small></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#atelierMainNav" aria-controls="atelierMainNav" aria-expanded="false" aria-label="{{ app()->isLocale('ar') ? 'فتح قائمة التنقل' : 'Toggle navigation' }}"><span class="navbar-toggler-icon"></span></button>
      <div class="collapse navbar-collapse justify-content-end" id="atelierMainNav">
        <ul class="navbar-nav align-items-lg-center gap-lg-2 mt-3 mt-lg-0">
          <li class="nav-item"><a class="atelier-link" href="{{ url('/') }}">{{ app()->isLocale('ar') ? 'الرئيسية' : 'Home' }}</a></li>
          <li class="nav-item"><a class="atelier-link" href="{{ session()->has('payment_client') ? route('payment.continue.booking') : rtrim((string) config('services.booking_service.url'), '/') . '/packages' }}">{{ app()->isLocale('ar') ? 'الباقات' : 'Packages' }}</a></li>
          @if(session()->has('payment_client'))
            <li class="nav-item"><a class="atelier-link" href="{{ rtrim((string) config('services.profiles_service.url'), '/') }}/my-profile">{{ app()->isLocale('ar') ? 'الملف الشخصي' : 'Profile' }}</a></li>
            <li class="nav-item"><form method="post" action="{{ route('payment.logout') }}">@csrf<button type="submit" class="atelier-action bg-transparent">{{ app()->isLocale('ar') ? 'تسجيل الخروج' : 'Logout' }}</button></form></li>
          @elseif(session()->has('payment_admin'))
            <li class="nav-item"><a class="atelier-link" href="{{ route('dashboard') }}">{{ app()->isLocale('ar') ? 'لوحة التحكم' : 'Dashboard' }}</a></li>
            <li class="nav-item"><form method="post" action="{{ route('payment.logout') }}">@csrf<button type="submit" class="atelier-action bg-transparent">{{ app()->isLocale('ar') ? 'تسجيل الخروج' : 'Logout' }}</button></form></li>
          @else
            <li class="nav-item"><a class="atelier-link" href="{{ rtrim((string) config('services.auth_service.url'), '/') }}/login">{{ app()->isLocale('ar') ? 'تسجيل الدخول' : 'Login' }}</a></li>
            <li class="nav-item"><a class="atelier-action" href="{{ rtrim((string) config('services.auth_service.url'), '/') }}/register">{{ app()->isLocale('ar') ? 'ابدأ الآن' : 'Get Started' }}</a></li>
          @endif
          <li class="nav-item ms-lg-2"><div class="atelier-language" aria-label="{{ app()->isLocale('ar') ? 'اللغة' : 'Language' }}"><a href="{{ route('language.switch','en') }}" lang="en" dir="ltr" aria-current="{{ app()->isLocale('en') ? 'page' : 'false' }}">EN</a><a href="{{ route('language.switch','ar') }}" lang="ar" dir="rtl" aria-current="{{ app()->isLocale('ar') ? 'page' : 'false' }}">AR</a></div></li>
        </ul>
      </div>
    </div>
  </nav>
  @endif

  <!-- Page-Specific Content -->
  @yield('content')

  <!-- Shared Powder Blue Footer -->
  <footer class="border-top border-2 px-4 py-5 text-center mt-auto" style="background-color:#c9def6; border-color:#583522 !important;">
    <a class="text-decoration-none d-inline-block" href="{{ url('/') }}">
      <span class="d-block fst-italic lh-1" style="font-family:'Playfair Display',Georgia,serif; font-size:33px; color:#583522;">Atelier Frame</span>
      <span class="d-block fw-semibold text-uppercase mt-2" style="font-size:9px; letter-spacing:3px; color:#463a35;">PHOTOGRAPHY STUDIO</span>
    </a>
    <p class="mt-3 mb-1" style="color:#34241e;">A little bit of magic in every frame.</p>
    <div class="small" style="color:#6b5a4e;">Photography Studio Management System</div>
  </footer>

  @unless(request()->routeIs('dashboard'))
    @include('partials.mini-studio-assistant')
  @endunless

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  @yield('scripts')
</body>
</html>