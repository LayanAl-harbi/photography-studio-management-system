@extends('layouts.app')

@section('title', app()->isLocale('ar') ? 'أتيليه فريم — استوديو تصوير فوتوغرافي' : 'Atelier Frame — Photography Studio')

@section('content')
  <!-- Hero Section -->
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
              ? 'استكشف باقات التصوير المختارة، وتعرّف على مصوري الاستوديو، وتابع إحصائيات الاستوديو المباشرة، واحجز جلستك القادمة بكل سهولة.'
              : 'Browse curated photography packages, meet our studio artists, explore live studio insights, and book your next memorable session effortlessly.' }}
          </p>
          <div class="d-flex flex-wrap gap-3">
            <a href="{{ session()->has('payment_client') ? route('payment.continue.booking') : rtrim((string) config('services.booking_service.url'), '/') . '/packages' }}" class="btn rounded-pill px-5 py-3 fw-semibold fs-6" style="background-color:#583522; color:#fff;">
              {{ app()->isLocale('ar') ? 'احجز جلستك الآن ←' : 'Book a Session →' }}
            </a>
            <a href="#insights" class="btn rounded-pill px-5 py-3 fw-semibold fs-6" style="border:1px solid #a58c7d; color:#583522;">
              {{ app()->isLocale('ar') ? 'استكشف إحصائيات الاستوديو' : 'Explore Studio Stats' }}
            </a>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="position-relative d-flex justify-content-center align-items-center py-3">
            <img src="https://images.unsplash.com/photo-1542038784456-1ea8e935640e?w=850&q=85&auto=format&fit=crop" alt="{{ app()->isLocale('ar') ? 'مصور فوتوغرافي' : 'Photographer' }}" class="img-fluid border border-5 border-white shadow-lg" style="width:76%; height:360px; object-fit:cover; transform:rotate(-3deg);">
            <img src="https://images.unsplash.com/photo-1519741497674-611481863552?w=600&q=85&auto=format&fit=crop" alt="{{ app()->isLocale('ar') ? 'جلسة تصوير' : 'Wedding' }}" class="img-fluid border border-5 border-white shadow position-absolute end-0 bottom-0" style="width:43%; height:190px; object-fit:cover; transform:rotate(6deg);">
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Seamless Full-Width Looping Ribbon -->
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

  <!-- SECTION 1: STUDIO INSIGHTS -->
  <section class="px-4 px-md-5 py-5" id="insights">
    <div class="container-fluid px-0 py-3">
      <div class="d-flex flex-wrap justify-content-between align-items-end mb-5 gap-3">
        <div>
          <div class="text-uppercase fw-bold small mb-2" style="letter-spacing:2.5px; font-size:10px; color:#927460;">
            {{ app()->isLocale('ar') ? 'نبض الاستوديو وأبرز المؤشرات' : 'STUDIO PULSE & HIGHLIGHTS' }}
          </div>
          <h2 class="display-5 mb-0" style="font-family:'Playfair Display',serif; color:#583522;">
            {{ app()->isLocale('ar') ? 'نظرة مباشرة على' : 'Live studio' }}
            <em style="color:#8c5c43;">{{ app()->isLocale('ar') ? 'أداء الاستوديو' : 'overview' }}</em>
          </h2>
        </div>
        <span id="liveSourceBadge" class="badge rounded-0 px-3 py-2" style="background-color:#583522; color:#fff;">
          {{ app()->isLocale('ar') ? 'جاري المزامنة...' : 'Syncing live databases...' }}
        </span>
      </div>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#f0e5d7; border-color:#583522; box-shadow:6px 6px 0 #583522;">
            <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
              {{ app()->isLocale('ar') ? '01 · ملخص الحجوزات' : '01 · BOOKING SUMMARY' }}
            </div>
            <h3 class="h4 mb-4 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
              {{ app()->isLocale('ar') ? 'إحصائيات حجوزات الاستوديو' : 'Studio Bookings Overview' }}
            </h3>
            <div class="row g-3 text-center mt-auto">
              <div class="col-4"><div class="p-3 bg-white border"><div class="h2 fw-bold mb-0" style="font-family:'Playfair Display',serif; color:#583522;" id="statTotal">0</div><div class="small text-secondary fw-semibold">{{ app()->isLocale('ar') ? 'الإجمالي' : 'Total' }}</div></div></div>
              <div class="col-4"><div class="p-3 bg-white border"><div class="h2 fw-bold mb-0 text-warning" id="statPending">0</div><div class="small text-secondary fw-semibold">{{ app()->isLocale('ar') ? 'متاح / معلق' : 'Pending / Open' }}</div></div></div>
              <div class="col-4"><div class="p-3 bg-white border"><div class="h2 fw-bold mb-0 text-success" id="statCompleted">0</div><div class="small text-secondary fw-semibold">{{ app()->isLocale('ar') ? 'مكتملة' : 'Completed' }}</div></div></div>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:6px 6px 0 #c9def6;">
            <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
              {{ app()->isLocale('ar') ? '02 · أوقات الذروة' : '02 · PEAK DEMAND' }}
            </div>
            <h3 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
              {{ app()->isLocale('ar') ? 'الأوقات الأكثر طلباً' : 'Most Requested Times' }}
            </h3>
            <ul class="list-group list-group-flush" id="requestedTimesList">
              <li class="list-group-item px-0 py-3 bg-transparent small text-secondary">{{ app()->isLocale('ar') ? 'جاري جلب المواعيد من قاعدة البيانات...' : 'Loading real schedule slots...' }}</li>
            </ul>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:6px 6px 0 #c9def6;">
            <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
              {{ app()->isLocale('ar') ? '03 · الأعلى تقييماً' : '03 · TOP PERFORMER' }}
            </div>
            <h3 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
              {{ app()->isLocale('ar') ? 'المصور الأكثر حجزاً' : 'Most Booked Photographer' }}
            </h3>
            <div class="p-4 border d-flex justify-content-between align-items-center mt-auto" style="background-color:#e9f1f9; border-color:#583522 !important;">
              <div>
                <div class="h4 fw-bold mb-1" style="color:#583522;" id="topPhName">—</div>
                <div class="small text-secondary">{{ app()->isLocale('ar') ? 'متوسط التقييم:' : 'Average Rating:' }} <strong id="topPhRating">—</strong></div>
              </div>
              <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="topPhCount">0</span>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:6px 6px 0 #c9def6;">
            <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
              {{ app()->isLocale('ar') ? '04 · المفضلة لدى العملاء' : '04 · CLIENT FAVORITE' }}
            </div>
            <h3 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
              {{ app()->isLocale('ar') ? 'الباقة الأكثر طلباً' : 'Most Popular Package' }}
            </h3>
            <div class="p-4 border d-flex justify-content-between align-items-center mt-auto" style="background-color:#faf7f1; border-color:#cbbba8 !important;">
              <div>
                <div class="h4 fw-bold mb-1" style="color:#583522;" id="topPkgName">—</div>
                <div class="small text-secondary">{{ app()->isLocale('ar') ? 'السعر:' : 'Price:' }} <strong id="topPkgPrice">—</strong></div>
              </div>
              <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="topPkgCount">0</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- SECTION 2: PHOTOGRAPHERS -->
  <section class="px-4 px-md-5 py-5 border-top border-bottom" style="background-color:#e9f1f9; border-color:#d4e2f0 !important;" id="photographers">
    <div class="container-fluid px-0 py-3">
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
            ? 'كل مصور يمتلك لمسة فنية خاصة. اكتشف تخصصاتهم ونشاط جلساتهم المباشر.'
            : 'Every photographer brings a signature eye. Discover their specialties and live session activity.' }}
        </p>
      </div>

      <div class="row g-4 align-items-stretch">
        <div class="col-lg-8"><div class="row g-3 h-100" id="photographerGrid"></div></div>
        <div class="col-lg-4">
          <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:6px 6px 0 #c9def6;">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <div>
                <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
                  {{ app()->isLocale('ar') ? '06 · فريق الاستوديو' : '06 · STUDIO TEAM' }}
                </div>
                <h3 class="h4 mb-0 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
                  {{ app()->isLocale('ar') ? 'نشاط المصورين' : 'Photographers Activity' }}
                </h3>
              </div>
              <span class="badge rounded-0 px-2 py-2" style="background-color:#583522;" id="staffCountBadge">0</span>
            </div>
            <p class="small text-secondary mb-4">
              {{ app()->isLocale('ar') ? 'الجلسات المكتملة والمجدولة لكل مصور.' : 'Completed & scheduled sessions per artist.' }}
            </p>
            <div id="photographersChartContainer" class="my-auto"></div>
            <div class="pt-3 mt-3 border-top">
              <a href="{{ session()->has('payment_client') ? route('payment.continue.booking') : rtrim((string) config('services.booking_service.url'), '/') . '/packages' }}" class="fw-bold text-decoration-none small border-bottom pb-1" style="color:#4f3324;">
                {{ app()->isLocale('ar') ? 'احجز مع مصور الآن ←' : 'Reserve a photographer →' }}
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- SECTION 3: PACKAGES -->
  <section class="px-4 px-md-5 py-5" id="packages">
    <div class="container-fluid px-0 py-3">
      <div class="row g-5 align-items-center">
        <div class="col-lg-5">
          <div class="text-uppercase fw-bold mb-2" style="letter-spacing:3px; font-size:12px; color:#927460;">
            {{ app()->isLocale('ar') ? 'جلسات مختارة بعناية' : 'CURATED SESSIONS' }}
          </div>
          <h2 class="display-3 fw-normal" style="font-family:'Playfair Display',serif; color:#583522; line-height:1.08;">
            {{ app()->isLocale('ar') ? 'باقاتنا' : 'Signature' }}
            <em style="color:#8c5c43;">{{ app()->isLocale('ar') ? 'المميزة' : 'packages' }}</em>
          </h2>
          <p class="mt-4 fs-5" style="color:#6e5b4f; line-height:1.8;">
            {{ app()->isLocale('ar')
              ? 'تشمل كل باقة صوراً معدّلة عالية الدقة وإرشاداً مخصصاً داخل الاستوديو.'
              : 'Each package includes high-resolution edited frames and personalized studio guidance.' }}
          </p>
          <a href="{{ session()->has('payment_client') ? route('payment.continue.booking') : rtrim((string) config('services.booking_service.url'), '/') . '/packages' }}" class="btn rounded-pill px-5 py-3 fw-semibold fs-6 mt-3" style="background-color:#583522; color:#fff;">
            {{ app()->isLocale('ar') ? 'اختر الباقة واحجز ←' : 'Select Package & Book →' }}
          </a>
        </div>
        <div class="col-lg-7">
          <div class="card rounded-0 border-2 p-4 p-md-5" style="background-color:#fffcf8; border-color:#583522; box-shadow:6px 6px 0 #c9def6;">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <div>
                <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
                  {{ app()->isLocale('ar') ? '05 · نظرة على الباقات' : '05 · CATALOG OVERVIEW' }}
                </div>
                <h3 class="h4 mb-0 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
                  {{ app()->isLocale('ar') ? 'إقبال باقات التصوير' : 'Photography Packages Popularity' }}
                </h3>
              </div>
              <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="activePkgBadge">{{ count($livePackages ?? []) }}</span>
            </div>
            <div id="packagesChartContainer"></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- SECTION 4: CLIENT REVIEWS -->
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
      <div class="row justify-content-center g-2 my-4 mx-auto" style="max-width:580px;">
        <div class="col-md-7">
          <select id="reviewFilter" class="form-select rounded-1 border-2" style="border-color:#735b49;">
            <option value="all">{{ app()->isLocale('ar') ? 'جميع المصورين' : 'All photographers' }}</option>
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
      <div class="row g-4" id="reviewGrid"></div>
    </div>
  </section>
@endsection

@section('scripts')
<script>
const IS_AR = @json(app()->isLocale('ar'));
const INSIGHTS_ENDPOINT = @json(route('public.insights'));

const track = document.getElementById('ribbonTrack');
track.appendChild(track.firstElementChild.cloneNode(true));
let rx = 0;
(function moveRibbon() {
  rx = Math.abs(rx) >= track.firstElementChild.offsetWidth ? 0 : rx - 0.8;
  track.style.transform = `translateX(${rx}px)`;
  requestAnimationFrame(moveRibbon);
})();

const T = {
  allPhotographers: IS_AR ? 'جميع المصورين' : 'All photographers',
  photographerRole: IS_AR ? 'مصور فوتوغرافي' : 'PHOTOGRAPHER',
  reviewsLink: IS_AR ? 'التقييمات ↗' : 'Reviews ↗',
  studioArtist: IS_AR ? 'فنان الاستوديو' : 'Studio Artist',
  forPhotographer: IS_AR ? 'للمصور' : 'for',
  noReviews: IS_AR ? 'لا توجد تقييمات مسجلة في قاعدة البيانات بعد.' : 'No reviews recorded in the database yet.',
  noPhotographers: IS_AR ? 'لا يوجد مصورون مسجلون في قاعدة البيانات بعد.' : 'No photographers registered in the database yet.',
  noPackages: IS_AR ? 'لا توجد باقات متاحة حالياً.' : 'No packages available in the database yet.',
  noTimes: IS_AR ? 'لا توجد مواعيد مجدولة بعد.' : 'No scheduled slots recorded yet.',
  bookingsUnit: IS_AR ? 'حجوزات' : 'bookings',
  bookingsBadge: IS_AR ? 'حجز' : 'Bookings',
  ordersBadge: IS_AR ? 'طلب' : 'Orders',
  activeBadge: IS_AR ? 'نشطة' : 'Active',
  staffBadge: IS_AR ? 'مصورين' : 'Staff',
  sessionsUnit: IS_AR ? 'جلسة' : 'sessions',
  verified: IS_AR ? 'موثّق' : 'Verified',
  liveSynced: IS_AR ? 'بيانات حقيقية من قواعد البيانات ✓' : 'Live Database Data ✓',
  offlineMode: IS_AR ? 'تعذر الاتصال بالخدمات' : 'Services Offline',
  defaultSpecialty: IS_AR ? 'مصور الاستوديو' : 'Studio Photographer',
  currency: IS_AR ? 'ر.س' : 'SAR',
  noneYet: IS_AR ? 'لا يوجد بعد' : 'None yet'
};

const defaultAvatars = [
  'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=700&q=85&auto=format&fit=crop',
  'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=700&q=85&auto=format&fit=crop',
  'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=700&q=85&auto=format&fit=crop'
];
const cardBgs = ['#f0e3d5', '#c9dff4', '#dcc6ac'];

let photographers = [];
let reviews = [];

const $ = id => document.getElementById(id);

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function renderPhotographers() {
  $('reviewFilter').innerHTML = `<option value="all">${T.allPhotographers}</option>` +
    photographers.map(p => `<option value="${p.id}">${escapeHtml(p.name)}</option>`).join('');

  $('photographerGrid').innerHTML = photographers.length
    ? photographers.map((p, i) => `
      <div class="col-md-4">
        <div class="card rounded-0 h-100 p-3 border" style="background-color:${cardBgs[i % cardBgs.length]};">
          <img src="${escapeHtml(p.image || defaultAvatars[i % defaultAvatars.length])}" alt="${escapeHtml(p.name)}" class="w-100" style="height:230px; object-fit:cover;">
          <div class="pt-3 d-flex flex-column flex-grow-1">
            <div class="text-uppercase fw-bold mb-1" style="font-size:10px; letter-spacing:2px; color:#856d5c;">${T.photographerRole}</div>
            <h3 class="h4 mb-1" style="font-family:'Playfair Display',serif; color:#583522;">${escapeHtml(p.name)}</h3>
            <div class="small mb-3" style="color:#6e5b4f;">${escapeHtml(p.specialty || T.defaultSpecialty)}</div>
            <div class="d-flex justify-content-between align-items-center pt-3 mt-auto border-top">
              <span style="color:#aa773d;">${escapeHtml(p.rating || '★★★★★')}</span>
              <a class="fw-bold text-decoration-none small border-bottom" style="color:#4f3324;" href="#reviews" onclick="document.getElementById('reviewFilter').value='${p.id}';renderReviews();">${T.reviewsLink}</a>
            </div>
          </div>
        </div>
      </div>`).join('')
    : `<div class="col-12"><div class="p-4 bg-white border text-center text-secondary">${T.noPhotographers}</div></div>`;
}

function renderReviews() {
  const pid = $('reviewFilter').value, stars = $('starFilter').value;
  const list = reviews.filter(r =>
    (pid === 'all' || String(r.photographer_id) === pid) &&
    (stars === 'all' || Number(r.rating) === Number(stars))
  );

  $('reviewGrid').innerHTML = list.length
    ? list.map(r => {
      const ph = photographers.find(p => String(p.id) === String(r.photographer_id)) || { name: T.studioArtist };
      const rating = Math.max(1, Math.min(5, Number(r.rating) || 5));
      return `
      <div class="col-md-6 col-lg-4">
        <div class="card rounded-0 h-100 p-4 bg-white border-2" style="border-color:#745a47; box-shadow:6px 6px 0 #c9def6;">
          <div class="fs-5 mb-2" style="color:#a7794e;">${'★'.repeat(rating) + '☆'.repeat(5 - rating)}</div>
          <p class="mb-4" style="color:#46382f;">“${escapeHtml(r.comment)}”</p>
          <div class="d-flex justify-content-between align-items-end mt-auto">
            <div><div class="fw-bold">${escapeHtml(r.name)}</div><div class="small text-secondary">${T.forPhotographer} ${escapeHtml(ph.name)}</div></div>
            <div class="small text-secondary">${escapeHtml(r.date)}</div>
          </div>
        </div>
      </div>`;
    }).join('')
    : `<div class="col-12 text-center py-4 text-secondary">${T.noReviews}</div>`;
}

function renderDashboard(d) {
  $('statTotal').textContent = d.booking_summary?.total ?? 0;
  $('statPending').textContent = d.booking_summary?.pending ?? 0;
  $('statCompleted').textContent = d.booking_summary?.completed ?? 0;

  const times = Array.isArray(d.requested_times) ? d.requested_times : [];
  $('requestedTimesList').innerHTML = times.length
    ? times.map(t => `<li class="list-group-item px-0 py-3 d-flex justify-content-between bg-transparent"><span class="fw-semibold">${escapeHtml(t.slot)}</span><span class="badge rounded-pill px-3 py-2" style="background-color:#583522;">${t.count} ${T.bookingsUnit}</span></li>`).join('')
    : `<li class="list-group-item px-0 py-3 bg-transparent small text-secondary">${T.noTimes}</li>`;

  if (d.top_photographer) {
    $('topPhName').textContent = d.top_photographer.name;
    $('topPhRating').textContent = d.top_photographer.rating || '—';
    $('topPhCount').textContent = `${d.top_photographer.sessions ?? 0} ${T.bookingsBadge}`;
  } else {
    $('topPhName').textContent = T.noneYet;
    $('topPhRating').textContent = '—';
    $('topPhCount').textContent = `0 ${T.bookingsBadge}`;
  }

  if (d.popular_package) {
    $('topPkgName').textContent = d.popular_package.name;
    $('topPkgPrice').textContent = d.popular_package.price !== null && d.popular_package.price !== undefined
      ? `${Number(d.popular_package.price).toFixed(2)} ${T.currency}`
      : '—';
    $('topPkgCount').textContent = `${d.popular_package.count ?? 0} ${T.ordersBadge}`;
  } else {
    $('topPkgName').textContent = T.noneYet;
    $('topPkgPrice').textContent = '—';
    $('topPkgCount').textContent = `0 ${T.ordersBadge}`;
  }

  const pkgs = Array.isArray(d.packages) ? d.packages : [];
  $('activePkgBadge').textContent = `${d.active_packages ?? pkgs.length} ${T.activeBadge}`;
  $('packagesChartContainer').innerHTML = pkgs.length
    ? pkgs.map(p => `<div class="mb-3"><div class="d-flex justify-content-between small fw-semibold mb-1"><span>${escapeHtml(p.name)}</span><span>${p.count ?? 0} ${T.bookingsUnit}</span></div><div class="progress rounded-0" style="height:10px;background:#f0e5d7;"><div class="progress-bar" style="width:${p.percent ?? 15}%;background:#583522;"></div></div></div>`).join('')
    : `<div class="small text-secondary">${T.noPackages}</div>`;

  const phList = Array.isArray(d.photographers) ? d.photographers : [];
  $('staffCountBadge').textContent = `${d.staff_count ?? phList.length} ${T.staffBadge}`;
  $('photographersChartContainer').innerHTML = phList.length
    ? phList.map(ph => `<div class="mb-3"><div class="d-flex justify-content-between small fw-semibold mb-1"><span>${escapeHtml(ph.name)}</span><span>${ph.sessions ?? 0} ${T.sessionsUnit}</span></div><div class="progress rounded-0" style="height:10px;background:#f0e5d7;"><div class="progress-bar" style="width:${ph.percent ?? 15}%;background:#8c5c43;"></div></div></div>`).join('')
    : `<div class="small text-secondary">${T.noPhotographers}</div>`;
}

async function init() {
  $('reviewFilter').onchange = $('starFilter').onchange = renderReviews;

  try {
    const response = await fetch(INSIGHTS_ENDPOINT, { headers: { 'Accept': 'application/json' } });
    if (!response.ok) throw new Error('HTTP ' + response.status);
    const data = await response.json();

    photographers = Array.isArray(data.photographers) ? data.photographers : [];
    const rawReviews = Array.isArray(data.reviews) ? data.reviews : [];
    reviews = rawReviews.map(x => ({
      name: x.client_name || x.user_name || (IS_AR ? `عميل #${x.client_user_id || x.id}` : `Client #${x.client_user_id || x.id}`),
      photographer_id: x.photographer_id,
      rating: Number(x.rating) || 5,
      comment: x.comment || x.review_text || '',
      date: T.verified
    }));

    renderPhotographers();
    renderReviews();
    renderDashboard(data);
    $('liveSourceBadge').textContent = T.liveSynced;
  } catch (err) {
    renderPhotographers();
    renderReviews();
    $('liveSourceBadge').textContent = T.offlineMode;
  }
}
init();
</script>
@endsection