@extends('layouts.app')

@section('title', 'Atelier Frame — Photography Studio')

@section('content')
@push('styles')
<style>
  .atelier-ribbon{overflow:hidden;white-space:nowrap}
  .atelier-ribbon-track{display:flex;width:max-content;will-change:transform;animation:atelier-ribbon-scroll 32s linear infinite}
  .atelier-ribbon-group{display:flex;flex:0 0 auto;align-items:center}
  .atelier-ribbon-group span{white-space:nowrap}
  .atelier-ribbon:hover .atelier-ribbon-track{animation-play-state:paused}
  @keyframes atelier-ribbon-scroll{from{transform:translateX(0)}to{transform:translateX(-50%)}}
  @media(prefers-reduced-motion:reduce){.atelier-ribbon-track{animation:none;transform:none;width:100%;justify-content:center}.atelier-ribbon-group[aria-hidden=true]{display:none}}
</style>
@endpush
<main>
  <header class="px-4 px-md-5 py-5" style="background:#fffcf8" id="top">
    <div class="container-fluid px-0 py-lg-4">
      <div class="row align-items-center gy-5">
        <div class="col-lg-6">
          <div class="text-uppercase fw-bold mb-3" style="letter-spacing:3px;font-size:12px;color:#927460">
            {{ app()->isLocale('ar') ? 'استوديو أتيليه فريم للتصوير' : 'WELCOME TO ATELIER FRAME' }} ✦
          </div>
          <h1 class="display-2 fw-normal mb-4" style="font-family:'Playfair Display',serif;color:#583522;line-height:1.06;letter-spacing:-1.5px">
            {{ app()->isLocale('ar') ? 'كل لقطة تحكي' : 'Every frame' }}
            <em style="color:#9d7b69">{{ app()->isLocale('ar') ? 'قصتك الجميلة.' : 'tells a beautiful story.' }}</em>
          </h1>
          <p class="fs-5 mb-5" style="max-width:540px;line-height:1.85;color:#6e5b4f">
            {{ app()->isLocale('ar') ? 'اكتشف باقات التصوير المتاحة واختر الجلسة التي تناسب لحظتك.' : 'Explore our available photography packages and find the session that fits your moment.' }}
          </p>
          <a href="http://127.0.0.1:8001/packages" class="btn rounded-pill px-5 py-3 fw-semibold" style="background:#583522;color:#fff">
            {{ app()->isLocale('ar') ? 'استكشف الباقات ←' : 'Explore packages →' }}
          </a>
        </div>
        <div class="col-lg-6">
          <div class="position-relative d-flex justify-content-center align-items-center py-3">
            <img src="https://images.unsplash.com/photo-1542038784456-1ea8e935640e?w=850&q=85&auto=format&fit=crop" alt="{{ app()->isLocale('ar') ? 'جلسة تصوير' : 'Photography session' }}" class="img-fluid border border-5 border-white shadow-lg" style="width:76%;height:360px;object-fit:cover;transform:rotate(-3deg)">
            <img src="https://images.unsplash.com/photo-1519741497674-611481863552?w=600&q=85&auto=format&fit=crop" alt="{{ app()->isLocale('ar') ? 'لحظات جميلة' : 'Beautiful moments' }}" class="img-fluid border border-5 border-white shadow position-absolute end-0 bottom-0" style="width:43%;height:190px;object-fit:cover;transform:rotate(6deg)">
          </div>
        </div>
      </div>
    </div>
  </header>

  <div class="atelier-ribbon border-top border-bottom py-3" style="background:#f2e7db;border-color:#e1d3c4!important;color:#6e5142;font-family:Georgia,serif;font-style:italic">
    <div class="atelier-ribbon-track fs-5" aria-label="{{ app()->isLocale('ar') ? 'نحفظ أجمل لحظاتك، قصص حقيقية ولحظات حقيقية، ذكريات تدوم' : 'Capturing the little things, real stories and real moments, memories made beautifully' }}">
      <div class="atelier-ribbon-group" aria-hidden="false">
        <span class="mx-4">✦ {{ app()->isLocale('ar') ? 'نحفظ أجمل لحظاتك' : 'Capturing the little things' }}</span>
        <span class="mx-4">✳ {{ app()->isLocale('ar') ? 'قصص حقيقية، لحظات حقيقية' : 'Real stories, real moments' }}</span>
        <span class="mx-4">✦ {{ app()->isLocale('ar') ? 'ذكريات تدوم' : 'Memories made beautifully' }}</span>
      </div>
      <div class="atelier-ribbon-group" aria-hidden="true">
        <span class="mx-4">✦ {{ app()->isLocale('ar') ? 'نحفظ أجمل لحظاتك' : 'Capturing the little things' }}</span>
        <span class="mx-4">✳ {{ app()->isLocale('ar') ? 'قصص حقيقية، لحظات حقيقية' : 'Real stories, real moments' }}</span>
        <span class="mx-4">✦ {{ app()->isLocale('ar') ? 'ذكريات تدوم' : 'Memories made beautifully' }}</span>
      </div>
    </div>
  </div>

  <section class="px-4 px-md-5 py-5" id="packages">
    <div class="container-fluid px-0 py-3">
      <div class="row align-items-end mb-4 gy-3">
        <div class="col-lg-8">
          <div class="text-uppercase fw-bold small mb-2" style="letter-spacing:2.5px;color:#927460">
            {{ app()->isLocale('ar') ? 'كتالوج الباقات المتاحة' : 'AVAILABLE STUDIO SESSIONS' }}
          </div>
          <h2 class="display-4 mb-0" style="font-family:'Playfair Display',serif;color:#583522">
            {{ app()->isLocale('ar') ? 'باقات التصوير' : 'Signature packages' }}
          </h2>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a href="http://127.0.0.1:8001/packages" class="fw-bold text-decoration-none" style="color:#583522">
            {{ app()->isLocale('ar') ? 'عرض جميع الباقات ←' : 'View all packages →' }}
          </a>
        </div>
      </div>

      @if(empty($livePackages))
        <div class="alert border" style="background:#fffcf8;border-color:#dfd0bf!important">
          {{ app()->isLocale('ar') ? 'تعذر تحميل الباقات الآن. تأكد من تشغيل خدمة الحجز ثم أعد المحاولة.' : 'Packages are unavailable right now. Check that Booking Service is running and try again.' }}
        </div>
      @else
        <div class="row g-4">
          @foreach($livePackages as $package)
            @continue(!is_array($package) || empty($package['id']))
            <div class="col-md-6 col-xl-4">
              <article class="h-100 border p-4" style="background:#fffcf8;border-color:#e6d9cd!important;box-shadow:5px 5px 0 #c9def6">
                @if(!empty($package['image_url']) && preg_match('~^https?://~i', $package['image_url']))
                  <img src="{{ $package['image_url'] }}" alt="{{ $package['name'] ?? '' }}" class="w-100 mb-4" style="height:210px;object-fit:cover">
                @else
                  <div class="w-100 mb-4 d-flex align-items-center justify-content-center" style="height:210px;background:#e9f1f9;color:#927460;font-size:42px" aria-hidden="true">✦</div>
                @endif
                <div class="text-uppercase fw-bold small mb-2" style="letter-spacing:1.5px;color:#856d5c">{{ app()->isLocale('ar') ? 'باقة تصوير' : 'PHOTOGRAPHY PACKAGE' }}</div>
                <h3 class="h3 mb-3" style="font-family:'Playfair Display',serif;color:#583522">{{ $package['name'] ?? '' }}</h3>
                @if(!empty($package['description']))<p class="mb-4" style="color:#6e5b4f;line-height:1.7">{{ $package['description'] }}</p>@endif
                <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-auto">
                  <span class="small text-secondary">{{ $package['duration'] ?? '' }} {{ app()->isLocale('ar') ? 'دقيقة' : 'minutes' }}</span>
                  <strong class="fs-5" style="color:#583522">{{ number_format((float)($package['price'] ?? 0), 2) }} <small class="fs-6">{{ app()->isLocale('ar') ? 'ر.س' : 'SAR' }}</small></strong>
                </div>
              </article>
            </div>
          @endforeach
        </div>
      @endif

      <div class="mt-5 p-4 p-md-5 text-center" style="background:#f0e5d7;border:1px solid #dfd0bf">
        <h3 class="h2 mb-3" style="font-family:'Playfair Display',serif;color:#583522">{{ app()->isLocale('ar') ? 'جاهز تحجز جلستك؟' : 'Ready to plan your session?' }}</h3>
        <p class="mb-4" style="color:#6e5b4f">{{ app()->isLocale('ar') ? 'سجّل الدخول، ثم ابدأ الحجز من ملفك الشخصي لاختيار الموعد المتاح.' : 'Sign in, then start from your profile to choose an available time.' }}</p>
        <a href="http://127.0.0.1:8001/packages" class="btn rounded-pill px-5 py-3 fw-semibold" style="background:#583522;color:#fff">{{ app()->isLocale('ar') ? 'متابعة إلى الباقات ←' : 'Continue to packages →' }}</a>
      </div>
    </div>
  </section>
</main>
@endsection
