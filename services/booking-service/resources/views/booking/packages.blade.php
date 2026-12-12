<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ app()->isLocale('ar') ? 'باقات التصوير' : 'Photography Packages' }} | Atelier Frame</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ app()->isLocale('ar') ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
  <style>
    :root{--ink:#34241e;--brown:#583522;--muted:#806f63;--cream:#faf7f1;--paper:#fffcf8;--blue:#c9def6}
    body{background:var(--cream);color:var(--ink);font-family:'DM Sans',sans-serif}
    .studio-nav{background:var(--blue);border-bottom:1px solid var(--brown);min-height:78px}
    .studio-brand{font:italic 29px 'Playfair Display',serif;color:var(--brown);text-decoration:none}
    .studio-nav a,.studio-nav button{color:#463a35;text-decoration:none}
    .language-switch a{display:inline-block;padding:6px 11px;border:1px solid #816451;border-radius:20px;color:var(--brown);font-size:11px;font-weight:700;text-decoration:none}
    .page-wrap{max-width:1220px;margin:auto;padding:54px 22px 72px}
    .package-intro{background:var(--paper);border:1px solid #e6d9cd;box-shadow:5px 5px 0 var(--blue);padding:32px 36px;margin-bottom:34px}
    .package-card{height:100%;background:var(--paper);border:1px solid #e6d9cd;box-shadow:5px 5px 0 var(--blue);overflow:hidden}
    .package-photo{height:230px;width:100%;object-fit:cover;background:#e9f1f9}
    .price{font:28px 'Playfair Display',serif;color:var(--brown)}
    .brown-button{background:var(--brown);color:#fff;border-radius:24px;padding:11px 20px}
    .brown-button:hover{background:#79513b;color:#fff}
    @media(max-width:767px){.page-wrap{padding-top:36px}.studio-nav .nav-links{padding:14px 0}.package-intro{padding:24px 20px}}
  </style>
</head>
<body>
@include('booking.navbar')

<main class="page-wrap">
  <header class="package-intro">
    <div class="text-uppercase small fw-bold mb-2" style="letter-spacing:2px;color:#927460">{{ app()->isLocale('ar') ? 'جلسات استوديو التصوير' : 'STUDIO SESSIONS' }}</div>
    <h1 class="display-4 mb-2" style="font-family:'Playfair Display',serif;color:var(--brown)">{{ app()->isLocale('ar') ? 'اكتشف الباقات' : 'Explore packages' }}</h1>
    <p class="mb-0" style="max-width:760px;color:var(--muted);line-height:1.8">{{ app()->isLocale('ar') ? 'تصفّح تفاصيل الباقات واختر ما يناسب جلستك لحجز الموعد مباشرة.' : 'Browse package details and choose the right fit to select your session time directly.' }}</p>
  </header>

  @if(count($packages) === 0)
    <div class="alert border" style="background:var(--paper);border-color:#dfd0bf!important">{{ app()->isLocale('ar') ? 'لا توجد باقات متاحة حاليًا.' : 'No active packages are available right now.' }}</div>
  @else
    <div class="row g-4 mt-1">
      @foreach($packages as $package)
        @continue(!is_array($package) || !isset($package['id']))
        <div class="col-md-6 col-xl-4">
          <article class="package-card" id="package-{{ $package['id'] }}">
            @php($img = $package['image_url'] ?? null)
            @if($img && preg_match('~^https?://~i', $img))
              <img class="package-photo" src="{{ $img }}" alt="{{ $package['name'] ?? '' }}" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
              <div class="package-photo d-flex align-items-center justify-content-center" aria-hidden="true" hidden style="color:#927460;font-size:42px">✦</div>
            @else
              <div class="package-photo d-flex align-items-center justify-content-center" aria-hidden="true" style="color:#927460;font-size:42px">✦</div>
            @endif
            <div class="p-4">
              <div class="small fw-bold text-uppercase" style="letter-spacing:1.5px;color:#856d5c">{{ app()->isLocale('ar') ? 'باقة تصوير' : 'PHOTOGRAPHY PACKAGE' }}</div>
              <h2 class="h3 mt-2 mb-3" style="font-family:'Playfair Display',serif;color:var(--brown)">{{ $package['name'] }}</h2>
              @if(!empty($package['description']))<p class="mb-4" style="color:var(--muted);line-height:1.7">{{ $package['description'] }}</p>@endif
              <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
                <span class="small text-secondary">{{ app()->isLocale('ar') ? 'اختاري مدة الجلسة عند الحجز' : 'Choose session length when booking' }}</span>
                <strong class="price">{{ number_format((float)$package['price'],2) }} <small class="fs-6">{{ app()->isLocale('ar') ? 'ر.س' : 'SAR' }}</small></strong>
              </div>
              @if($canBook || $isClient)
                <a class="btn brown-button w-100" href="{{ route('booking.slots',$package['id']) }}">{{ app()->isLocale('ar') ? 'اختر هذه الباقة' : 'Choose this package' }} →</a>
              @else
                <a class="btn btn-outline-secondary w-100 rounded-pill" href="{{ rtrim((string) config('services.auth_service.url'), '/') }}/login">{{ app()->isLocale('ar') ? 'سجّل الدخول لبدء الحجز' : 'Sign in to book' }}</a>
              @endif
            </div>
          </article>
        </div>
      @endforeach
    </div>
  @endif
</main>
@include('booking.footer')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
