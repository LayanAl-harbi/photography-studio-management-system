{{-- يرث القالب الأساسي layouts/app.blade.php --}}
@extends('layouts.app')

{{-- تحديد عنوان الصفحة الرئيسية حسب اللغة --}}
@section('title', app()->isLocale('ar') ? 'أتيليه فريم — استوديو تصوير فوتوغرافي' : 'Atelier Frame — Photography Studio')

@section('content')
  {{-- القسم الترحيبي العلوي (Hero Section): يعرض العنوان الرئيسي، زر الحجز، وصور الاستوديو --}}
  <header class="px-4 px-md-5 py-5" style="background-color:#fffcf8;" id="top">
    <div class="container-fluid px-0 py-lg-4">
      <div class="row align-items-center gy-5">
        <div class="col-lg-6">
          <div class="text-uppercase fw-bold mb-3" style="letter-spacing:3px; font-size:12px; color:#927460;">
            {{ app()->isLocale('ar') ? 'مرحباً بكم في أتيليه فريم ✦' : 'WELCOME TO ATELIER FRAME ✦' }}
          </div>
          <h1 class="display-2 fw-normal mb-4" style="font-family:'Playfair Display',serif; color:#583522; line-height:1.06; letter-spacing:-1.5px;">
            {{ app()->isLocale('ar') ? 'كل لقطة' : 'Every frame' }}
            <em style="color:#9d7b69;">{{ app()->isLocale('ar') ? 'تحكي قصة جميلة.' : 'tells a beautiful story.' }}</em>
          </h1>
          <p class="fs-5 mb-5" style="max-width:540px; line-height:1.85; color:#6e5b4f;">
            {{ app()->isLocale('ar')
              ? 'استكشف باقات التصوير المختارة، وتعرّف على مصوري الاستوديو، واقرأ آراء عملائنا، واحجز جلستك القادمة بكل سهولة.'
              : 'Browse curated photography packages, meet our studio artists, read client stories, and book your next memorable session effortlessly.' }}
          </p>
          <div class="d-flex flex-wrap gap-3">
            {{-- زر الحجز: ينقل العميل المسجل عبر الجلسة الآمنة أو يوجه الزائر لصفحة الباقات في booking-service --}}
            <a href="{{ session()->has('payment_client') ? route('payment.continue.booking') : rtrim((string) config('services.booking_service.url'), '/') . '/packages' }}" class="btn rounded-pill px-5 py-3 fw-semibold fs-6" style="background-color:#583522; color:#fff;">
              {{ app()->isLocale('ar') ? 'احجز جلستك الآن ←' : 'Book a Session →' }}
            </a>
            {{-- زر ينزل بسلاسة إلى قسم الباقات في نفس الصفحة --}}
            <a href="#packages" class="btn rounded-pill px-5 py-3 fw-semibold fs-6" style="border:1px solid #a58c7d; color:#583522;">
              {{ app()->isLocale('ar') ? 'الباقات الشائعة' : 'Popular Packages' }}
            </a>
          </div>
        </div>
        {{-- صور العرض الترحيبية بتأثير ميلان خفيف (rotate) --}}
        <div class="col-lg-6">
          <div class="position-relative d-flex justify-content-center align-items-center py-3">
            <img src="https://images.unsplash.com/photo-1542038784456-1ea8e935640e?w=850&q=85&auto=format&fit=crop" alt="{{ app()->isLocale('ar') ? 'مصور فوتوغرافي' : 'Photographer' }}" class="img-fluid border border-5 border-white shadow-lg" style="width:76%; height:360px; object-fit:cover; transform:rotate(-3deg);">
            <img src="https://images.unsplash.com/photo-1519741497674-611481863552?w=600&q=85&auto=format&fit=crop" alt="{{ app()->isLocale('ar') ? 'جلسة تصوير' : 'Wedding' }}" class="img-fluid border border-5 border-white shadow position-absolute end-0 bottom-0" style="width:43%; height:190px; object-fit:cover; transform:rotate(6deg);">
          </div>
        </div>
      </div>
    </div>
  </header>

  {{-- الشريط النصي المتحرك بعرض الصفحة بالكامل (يتم تحريكه عبر JavaScript بالأسفل) --}}
  <div class="border-top border-bottom py-3 overflow-hidden" style="background-color:#f2e7db; border-color:#e1d3c4 !important; color:#6e5142; font-family:Georgia,serif; font-style:italic;" dir="ltr">
    <div id="ribbonTrack" class="d-flex text-nowrap fs-5">
      <div class="d-flex flex-shrink-0 align-items-center">
        @if(app()->isLocale('ar'))
          <span class="mx-4">✦ نحفظ أجمل التفاصيل</span>
          <span class="mx-4">✳ قصص حقيقية ولحظات صادقة</span>
          <span class="mx-4">✦ ذكريات تُصنع بجمال</span>
          <span class="mx-4">✳ بورتريه · تخرج · عائلة · منتجات</span>
        @else
          <span class="mx-4">✦ Capturing the little things</span>
          <span class="mx-4">✳ Real stories, real moments</span>
          <span class="mx-4">✦ Memories made beautifully</span>
          <span class="mx-4">✳ Portraits · Graduation · Family · Product</span>
        @endif
      </div>
    </div>
  </div>

  {{-- القسم الأول: عرض مصوري الاستوديو القادمين من قاعدة البيانات --}}
  <section class="px-4 px-md-5 py-5 border-bottom" style="background-color:#e9f1f9; border-color:#d4e2f0 !important;" id="photographers">
    <div class="container py-3">
      <div class="text-center mb-5">
        <div class="text-uppercase fw-bold mb-2" style="letter-spacing:3px; font-size:12px; color:#927460;">
          {{ app()->isLocale('ar') ? 'تعرّف على فريقنا الإبداعي' : 'MEET YOUR CREATIVE TEAM' }}
        </div>
        <h2 class="display-3 fw-normal" style="font-family:'Playfair Display',serif; color:#583522;">
          {{ app()->isLocale('ar') ? 'خلف' : 'Behind' }}
          <em style="color:#8c5c43;">{{ app()->isLocale('ar') ? 'العدسة' : 'the lens' }}</em>
        </h2>
        <p class="mx-auto mt-3 fs-5" style="color:#6e5b4f; max-width:650px;">
          {{ app()->isLocale('ar')
            ? 'كل مصور يمتلك لمسة فنية خاصة. اكتشف تخصصاتهم واحجز جلستك مع الفنان الأنسب لرؤيتك.'
            : 'Every photographer brings a signature eye. Discover their specialties and reserve a session with the artist that fits your vision.' }}
        </p>
      </div>

      {{-- مصفوفة صور وألوان خلفية افتراضية تتبدل تلقائياً بين بطاقات المصورين --}}
      @php
        $defaultAvatars = [
          'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=700&q=85&auto=format&fit=crop',
          'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=700&q=85&auto=format&fit=crop',
          'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=700&q=85&auto=format&fit=crop',
        ];
        $cardBgs = ['#f0e3d5', '#c9dff4', '#dcc6ac'];
      @endphp

      <div class="row g-4 justify-content-center" id="photographerGrid">
        @forelse(($livePhotographers ?? []) as $i => $p)
          <div class="col-md-6 col-lg-4">
            <div class="card rounded-0 h-100 p-3 border" style="background-color:{{ $cardBgs[$i % count($cardBgs)] }};">
              <img src="{{ $p['image'] ?: $defaultAvatars[$i % count($defaultAvatars)] }}" alt="{{ $p['name'] }}" class="w-100" style="height:240px; object-fit:cover;">
              <div class="pt-3 d-flex flex-column flex-grow-1">
                <div class="text-uppercase fw-bold mb-1" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
                  {{ app()->isLocale('ar') ? 'مصور فوتوغرافي' : 'PHOTOGRAPHER' }}
                </div>
                <h3 class="h4 mb-1" style="font-family:'Playfair Display',serif; color:#583522;">
                  {{ $p['name'] }}
                </h3>
                <div class="small mb-3" style="color:#6e5b4f;">
                  {{ $p['specialty'] ?: (app()->isLocale('ar') ? 'مصور الاستوديو' : 'Studio Photographer') }}
                </div>
                <div class="d-flex justify-content-between align-items-center pt-3 mt-auto border-top">
                  <span style="color:#aa773d;">★★★★★</span>
                  {{-- عند الضغط على "التقييمات" ينتقل لقسم التقييمات ويختار هذا المصور في الفلتر تلقائياً --}}
                  <a class="fw-bold text-decoration-none small border-bottom" style="color:#4f3324;" href="#reviews" onclick="document.getElementById('reviewFilter').value='{{ $p['id'] }}';renderReviews();">
                    {{ app()->isLocale('ar') ? 'التقييمات ↗' : 'Reviews ↗' }}
                  </a>
                </div>
              </div>
            </div>
          </div>
        @empty
          <div class="col-12">
            <div class="p-4 bg-white border text-center text-secondary">
              {{ app()->isLocale('ar') ? 'لا يوجد مصورون مسجلون في قاعدة البيانات بعد.' : 'No photographers registered in the database yet.' }}
            </div>
          </div>
        @endforelse
      </div>
    </div>
  </section>

  {{-- القسم الثاني: عرض باقات التصوير المتاحة وأسعارها ومدتها --}}
  <section class="px-4 px-md-5 py-5" id="packages">
    <div class="container py-3">
      <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
        <div>
          <div class="text-uppercase fw-bold mb-2" style="letter-spacing:3px; font-size:12px; color:#927460;">
            {{ app()->isLocale('ar') ? 'جلسات مختارة بعناية' : 'CURATED SESSIONS' }}
          </div>
          <h2 class="display-3 fw-normal mb-0" style="font-family:'Playfair Display',serif; color:#583522; line-height:1.08;">
            {{ app()->isLocale('ar') ? 'باقاتنا' : 'Signature' }}
            <em style="color:#8c5c43;">{{ app()->isLocale('ar') ? 'المميزة' : 'packages' }}</em>
          </h2>
        </div>
        <a href="{{ session()->has('payment_client') ? route('payment.continue.booking') : rtrim((string) config('services.booking_service.url'), '/') . '/packages' }}" class="btn rounded-pill px-5 py-3 fw-semibold fs-6" style="background-color:#583522; color:#fff;">
          {{ app()->isLocale('ar') ? 'عرض جميع المواعيد والباقات ←' : 'View All Packages & Slots →' }}
        </a>
      </div>

      <div class="row g-4">
        @forelse(($livePackages ?? []) as $pkg)
          <div class="col-md-6 col-lg-4">
            <div class="card rounded-0 border-2 h-100 p-4 d-flex flex-column" style="background-color:#fffcf8; border-color:#583522; box-shadow:6px 6px 0 #c9def6;">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
                  {{ $pkg['duration'] ?? 60 }} {{ app()->isLocale('ar') ? 'دقيقة' : 'MINS' }}
                </span>
                <span class="badge rounded-0 px-3 py-2" style="background-color:#583522;">
                  {{ number_format((float) ($pkg['price'] ?? 0), 2) }} {{ app()->isLocale('ar') ? 'ر.س' : 'SAR' }}
                </span>
              </div>
              <h3 class="h4 mb-2" style="font-family:'Playfair Display',serif; color:#583522;">
                {{ $pkg['name'] ?? 'Photography Package' }}
              </h3>
              <p class="small mb-0" style="color:#6e5b4f;">
                {{ $pkg['description'] ?? (app()->isLocale('ar') ? 'جلسة تصوير احترافية تشمل صوراً معدّلة عالية الدقة.' : 'Professional studio session including high-resolution edited portraits.') }}
              </p>
            </div>
          </div>
        @empty
          <div class="col-12">
            <div class="p-4 bg-white border text-center text-secondary">
              {{ app()->isLocale('ar') ? 'لا توجد باقات متاحة حالياً.' : 'No packages available at the moment.' }}
            </div>
          </div>
        @endforelse
      </div>
    </div>
  </section>

  {{-- القسم الثالث: آراء وتقييمات العملاء مع إمكانية الفلترة حسب المصور أو عدد النجوم --}}
  <section class="px-4 px-md-5 py-5 border-top" style="background-color:#f9f2dc; border-color:#e1d3c4 !important;" id="reviews">
    <div class="container py-3">
      <div class="text-center">
        <div class="text-uppercase fw-bold mb-2" style="letter-spacing:3px; font-size:13px; color:#583522;">
          {{ app()->isLocale('ar') ? 'رسائل حب صغيرة' : 'LITTLE LOVE LETTERS' }}
        </div>
        <h2 class="display-1 fw-bold mb-3" style="color:#583522; letter-spacing:-2px; line-height:1;">
          {{ app()->isLocale('ar') ? 'كلمات' : 'KIND' }}
          <em class="fw-normal" style="font-family:'Playfair Display',serif; color:#91715e;">{{ app()->isLocale('ar') ? 'لطيفة' : 'words' }}</em> ✎
        </h2>
        <p class="mx-auto fs-5" style="color:#493a31; max-width:650px;">
          {{ app()->isLocale('ar') ? 'آراء حقيقية من عملائنا السعداء — أجمل جزء في يومنا!' : 'Real thoughts from happy clients — the best part of our day!' }}
        </p>
      </div>
      {{-- قوائم الفلترة التفاعلية للتقييمات --}}
      <div class="row justify-content-center g-2 my-4 mx-auto" style="max-width:580px;">
        <div class="col-md-7">
          <select id="reviewFilter" class="form-select rounded-1 border-2" style="border-color:#735b49;">
            <option value="all">{{ app()->isLocale('ar') ? 'جميع المصورين' : 'All photographers' }}</option>
            @foreach(($livePhotographers ?? []) as $p)
              <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <select id="starFilter" class="form-select rounded-1 border-2" style="border-color:#735b49;">
            <option value="all">{{ app()->isLocale('ar') ? 'جميع التقييمات' : 'All ratings' }}</option>
            <option value="5">{{ app()->isLocale('ar') ? '5 نجوم' : '5 stars' }}</option>
            <option value="4">{{ app()->isLocale('ar') ? '4 نجوم' : '4 stars' }}</option>
            <option value="3">{{ app()->isLocale('ar') ? '3 نجوم' : '3 stars' }}</option>
          </select>
        </div>
      </div>
      {{-- حاوية عرض بطاقات التقييمات المفلترة عبر JavaScript --}}
      <div class="row g-4" id="reviewGrid">
        <div class="col-12 text-center py-4 text-secondary">{{ app()->isLocale('ar') ? 'جارٍ تحميل التقييمات…' : 'Loading reviews…' }}</div>
      </div>
    </div>
  </section>
@endsection

@section('scripts')
<script>
// 1. تحريك الشريط النصي الأفقي بشكل مستمر وسلس باستخدام requestAnimationFrame
const track = document.getElementById('ribbonTrack');
if (track && track.firstElementChild) {
  track.appendChild(track.firstElementChild.cloneNode(true));
  let rx = 0;
  (function moveRibbon() {
    rx = Math.abs(rx) >= track.firstElementChild.offsetWidth ? 0 : rx - 0.8;
    track.style.transform = `translateX(${rx}px)`;
    requestAnimationFrame(moveRibbon);
  })();
}

// 2. تمرير بيانات التقييمات وأسماء المصورين من PHP إلى JavaScript لفلترتها فورياً بدون تحديث الصفحة
const liveReviews = @json($liveReviews ?? []);
const photographerNames = Object.fromEntries(@json($livePhotographers ?? []).map(p => [String(p.id), p.name]));
const reviewGrid = document.getElementById('reviewGrid');
const emptyReviewsText = @json(app()->isLocale('ar') ? 'لا توجد تقييمات مسجلة في قاعدة البيانات بعد.' : 'No reviews recorded in the database yet.');

// دالة تصفية وعرض التقييمات بناءً على المصور المختار وعدد النجوم
function renderReviews() {
  const photographer = document.getElementById('reviewFilter')?.value ?? 'all';
  const stars = document.getElementById('starFilter')?.value ?? 'all';
  const filtered = liveReviews.filter(review =>
    (photographer === 'all' || String(review.photographer_id) === photographer) &&
    (stars === 'all' || Number(review.rating) === Number(stars))
  );
  if (!filtered.length) {
    reviewGrid.innerHTML = `<div class="col-12 text-center py-4 text-secondary">${emptyReviewsText}</div>`;
    return;
  }
  reviewGrid.innerHTML = filtered.map(review => {
    const name = photographerNames[String(review.photographer_id)] || @json(app()->isLocale('ar') ? 'المصور' : 'Photographer');
    const date = review.created_at ? new Date(review.created_at).toLocaleDateString(document.documentElement.lang === 'ar' ? 'ar' : 'en') : '';
    // تعقيم النصوص لحماية الصفحة من حقن الأكواد (XSS)
    const safe = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    return `<div class="col-md-6"><article class="h-100 p-4 bg-white border rounded-2"><div class="text-warning fs-5" aria-label="${safe(review.rating)} stars">${'★'.repeat(Math.max(0, Math.min(5, Number(review.rating) || 0)))}${'☆'.repeat(5-Math.max(0, Math.min(5, Number(review.rating) || 0)))}</div><p class="my-3" style="white-space:pre-line">${safe(review.comment)}</p><div class="small text-secondary">${safe(name)}${date ? ` · ${safe(date)}` : ''}</div></article></div>`;
  }).join('');
}

// تحديث التقييمات المعروضة فور تغيير الفلتر
document.getElementById('reviewFilter')?.addEventListener('change', renderReviews);
document.getElementById('starFilter')?.addEventListener('change', renderReviews);
renderReviews();
</script>
@endsection