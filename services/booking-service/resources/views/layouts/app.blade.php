@php($rtl = app()->getLocale() === 'ar')
@php($u = session('user'))

<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <title>@yield('title', 'Atelier Frame') — {{ __('Photography Studio') }}</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ $rtl ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}" rel="stylesheet">

  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --blue: #c9def6;
      --ink: #34241e;
      --brown: #583522;
      --cream: #faf7f1;
      --sand: #e9d9c8;
      --line: #e6d9cd;
    }

    body {
      background: var(--cream);
      color: var(--ink);
      font-family: {{ $rtl ? "'Tajawal'" : "'DM Sans'" }}, Arial, sans-serif;
    }

    h1, h2, h3, h4, .serif {
      font-family: 'Playfair Display', {{ $rtl ? "'Tajawal'," : '' }}Georgia, serif;
    }

    .brand {
      font: italic 29px/1 'Playfair Display', Georgia, serif;
      color: var(--brown);
      text-decoration: none;
    }

    .brand small {
      display: block;
      font: 600 9px 'DM Sans', sans-serif;
      letter-spacing: 3px;
      margin-top: 6px;
      color: #463a35;
    }

    .navbar {
      background: var(--blue);
      border-bottom: 1px solid var(--brown);
    }

    .nav-link {
      font-size: 11px;
      letter-spacing: 1.2px;
      font-weight: 700;
      text-transform: uppercase;
      color: #463a35 !important;
    }

    .nav-link:hover {
      color: #8c5c43 !important;
    }

    .eyebrow {
      font-size: 10px;
      letter-spacing: 2.8px;
      text-transform: uppercase;
      color: #8c5c43;
      font-weight: 700;
    }

    .studio-card {
      background: #fffcf8;
      border: 1px solid var(--line);
      border-radius: 0;
    }

    .btn-studio {
      background: var(--brown);
      color: #fffcf8;
      border: 1px solid var(--brown);
      border-radius: 0;
      font-weight: 700;
      letter-spacing: 1px;
      font-size: 12px;
      text-transform: uppercase;
      padding: .55rem 1.1rem;
    }

    .btn-studio:hover {
      background: #3f2616;
      color: #fff;
    }

    .btn-line {
      background: #fffcf8;
      color: #463a35;
      border: 1px solid #816451;
      border-radius: 0;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 1px;
      text-transform: uppercase;
    }

    .form-control, .form-select {
      border-radius: 0;
      border-color: #d8c8b8;
      background: #fffefb;
    }

    .slot input {
      display: none;
    }

    .slot span {
      display: block;
      padding: .55rem .9rem;
      border: 1px solid #816451;
      background: #fffcf8;
      cursor: pointer;
      font-size: 13px;
    }

    .slot input:checked + span {
      background: var(--brown);
      color: #fff;
    }

    .table th {
      font-size: 11px;
      letter-spacing: 1.2px;
      text-transform: uppercase;
      color: #6b5a4e;
    }

    footer {
      background: var(--blue);
      border-top: 2px solid var(--brown);
    }
  </style>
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
</head>

<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg atelier-navbar">

  <div class="container-fluid px-0">

    <a href="{{ $u && $u['role'] === 'photographer' ? rtrim(config('services.profiles_reviews.url'), '/').'/my-profile' : rtrim(config('services.payment_service.url'), '/') }}" class="atelier-brand">
      Atelier Frame
      <small>{{ __('PHOTOGRAPHY STUDIO') }}</small>
    </a>

    <button
      class="navbar-toggler border-dark"
      type="button"
      data-bs-toggle="collapse"
      data-bs-target="#mainNav"
      aria-label="Toggle navigation"
    >
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="mainNav">

      <ul class="navbar-nav align-items-lg-center gap-lg-2 mt-3 mt-lg-0">

        @if(!$u)

          {{-- Guest Navigation --}}

          <li class="nav-item">
            <a class="atelier-link" href="{{ url('/packages') }}">
              {{ __('Packages') }}
            </a>
          </li>

          <li class="nav-item">
            <a class="atelier-link" href="{{ rtrim((string) config('services.payment_service.url'), '/') }}/">
              Back to Home
            </a>
          </li>

        @else

          {{-- Logged-in User Navigation --}}
          @if($u['role'] === 'photographer')
            <li class="nav-item"><a class="atelier-link" href="{{ rtrim(config('services.profiles_reviews.url'), '/') . '/my-profile' }}">{{ $rtl ? 'الملف الشخصي' : 'Profile' }}</a></li>
          @else
            <li class="nav-item"><a class="atelier-link" href="{{ url('/packages') }}">{{ __('Packages') }}</a></li>
          @endif

          @if(in_array($u['role'], ['client','admin']))
            <li class="nav-item">
              <a class="atelier-link" href="{{ url('/book') }}">
                {{ __('Book a session') }}
              </a>
            </li>
          @endif

          @if($u['role'] === 'admin')
            <li class="nav-item"><a class="atelier-link" href="{{ route('admin.bookings') }}">{{ __('Manage bookings') }}</a></li>
          @elseif($u['role'] === 'client')
            <li class="nav-item"><a class="atelier-link" href="{{ url('/my-bookings') }}">{{ __('My bookings') }}</a></li>
          @endif

          @if(in_array($u['role'], ['admin','photographer']))
            <li class="nav-item">
              <a class="atelier-link" href="{{ $u['role'] === 'admin' ? route('admin.availability') : url('/schedule') }}">
                {{ $u['role'] === 'admin' ? (app()->isLocale('ar') ? 'إدارة التوافر' : 'Manage availability') : __('Schedule') }}
              </a>
            </li>
          @endif

          @if($u['role'] === 'admin')
            <li class="nav-item">
              <a class="atelier-link" href="{{ url('/admin/packages') }}">
                {{ __('Manage packages') }}
              </a>
            </li>
          @endif

          <li class="nav-item">
            <form method="POST" action="{{ url('/logout') }}" class="m-0">
              @csrf
              <button class="atelier-action bg-transparent" type="submit">
                {{ __('Logout') }}
              </button>
            </form>
          </li>

        @endif

        <li class="nav-item ms-lg-2"><div class="atelier-language" aria-label="{{ $rtl ? 'اللغة' : 'Language' }}">
          <a href="{{ route('language.switch','en') }}" lang="en" dir="ltr" aria-current="{{ app()->isLocale('en') ? 'page' : 'false' }}">EN</a>
          <a href="{{ route('language.switch','ar') }}" lang="ar" dir="rtl" aria-current="{{ app()->isLocale('ar') ? 'page' : 'false' }}">AR</a>
        </div></li>
      </ul>

    </div>
  </div>
</nav>

<main class="container py-5 flex-grow-1" style="max-width:1100px">

  @if(session('success'))
    <div class="alert alert-success rounded-0">
      {{ session('success') }}
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger rounded-0">
      {{ session('error') }}
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger rounded-0">
      @foreach($errors->all() as $e)
        <div>{{ $e }}</div>
      @endforeach
    </div>
  @endif

  @yield('content')

</main>

<footer class="px-4 py-4 text-center">

  <div class="serif fst-italic" style="font-size:26px;color:var(--brown)">
    Atelier Frame
  </div>

  <div class="small" style="color:#6b5a4e">
    {{ __('Photography Studio Management System') }}
  </div>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
