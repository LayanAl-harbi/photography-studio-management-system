{{-- يرث القالب الأساسي layouts/app.blade.php --}}
@extends('layouts.app')

{{-- عنوان صفحة لوحة التحكم حسب اللغة --}}
@section('title', app()->isLocale('ar') ? 'أتيليه فريم — لوحة تحكم الاستوديو' : 'Atelier Frame — Studio Dashboard')

@section('content')
  {{-- ترويسة لوحة التحكم: تحتوي على العنوان، شارة حالة المزامنة، وأزرار تبديل اللغة EN | AR --}}
  <header class="border-bottom px-4 px-md-5 py-4" style="background-color:#fffcf8; border-color:#dfd0bf !important;">
    <div class="container-fluid px-0 d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <div class="text-uppercase fw-bold small mb-1" style="letter-spacing:2.5px; font-size:10px; color:#856d5c;">
          {{ app()->isLocale('ar') ? 'أتيليه فريم · التحليلات والمؤشرات' : 'ATELIER FRAME · ANALYTICS & INSIGHTS' }}
        </div>
        <h1 class="display-5 mb-0" style="font-family:'Playfair Display',serif; color:#583522;">
          {{ app()->isLocale('ar') ? 'لوحة تحكم' : 'Studio' }}
          <em style="color:#8c5c43;">{{ app()->isLocale('ar') ? 'الاستوديو' : 'dashboard' }}</em>
        </h1>
      </div>
      <div class="text-md-end d-flex flex-column align-items-md-end gap-2">
        <div class="d-flex align-items-center gap-2">
          {{-- شارة توضح حالة اتصال البيانات (بيانات مباشرة أو غير متاح) --}}
          <span id="dataSourceBadge" class="badge rounded-0" style="background-color:#583522;">
            {{ app()->isLocale('ar') ? 'جاري المزامنة...' : 'SYNCING...' }}
          </span>
          {{-- أزرار تبديل اللغة بين الإنجليزية (LTR) والعربية (RTL) --}}
          <div class="d-inline-flex align-items-center gap-1" dir="ltr" aria-label="{{ app()->isLocale('ar') ? 'اللغة' : 'Language' }}">
            <a href="{{ route('language.switch', 'en') }}" lang="en" dir="ltr"
               class="text-decoration-none fw-bold"
               style="border:1px solid #816451; border-radius:18px; padding:5px 11px; font-size:12px; {{ app()->isLocale('en') ? 'background:#583522; color:#fff;' : 'color:#583522;' }}">EN</a>
            <a href="{{ route('language.switch', 'ar') }}" lang="ar" dir="rtl"
               class="text-decoration-none fw-bold"
               style="border:1px solid #816451; border-radius:18px; padding:5px 11px; font-size:12px; {{ app()->isLocale('ar') ? 'background:#583522; color:#fff;' : 'color:#583522;' }}">AR</a>
          </div>
        </div>
        <p class="small mb-0" style="color:#6e5b4f;">
          {{ app()->isLocale('ar')
            ? 'نظرة عامة على الحجوزات والباقات والمصورين وأوقات الذروة.'
            : 'Overview of booking counts, popular packages, photographers & peak studio hours.' }}
        </p>
      </div>
    </div>
  </header>

  <main class="container-fluid px-4 px-md-5 py-5">
    {{-- صندوق تنبيه يظهر فقط في حال فشل جلب البيانات من السيرفر --}}
    <div id="dashboardError" class="alert alert-danger rounded-0" role="status" aria-live="polite" hidden></div>

    <div class="row g-4">

      {{-- البطاقة 1: ملخص الحجوزات (الإجمالي، قيد الانتظار، المؤكدة) --}}
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#f0e5d7; border-color:#583522; box-shadow:5px 5px 0 #583522;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
            {{ app()->isLocale('ar') ? '01 · ملخص الحجوزات' : '01 · BOOKING SUMMARY' }}
          </div>
          <h5 class="h4 mb-4 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
            {{ app()->isLocale('ar') ? 'إحصائيات حجوزات الاستوديو' : 'Studio Bookings Overview' }}
          </h5>

          <div class="row g-3 text-center my-auto">
            <div class="col-4">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h2 fw-bold mb-0" style="font-family:'Playfair Display',serif; color:#583522;" id="statTotal">—</div>
                <div class="small text-secondary fw-semibold">{{ app()->isLocale('ar') ? 'الإجمالي' : 'Total' }}</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h2 fw-bold mb-0 text-warning" id="statPending">—</div>
                <div class="small text-secondary fw-semibold">{{ app()->isLocale('ar') ? 'قيد الانتظار' : 'Pending' }}</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h2 fw-bold mb-0 text-success" id="statCompleted">—</div>
                <div class="small text-secondary fw-semibold">{{ app()->isLocale('ar') ? 'مؤكدة / مكتملة' : 'Confirmed' }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- البطاقة 2: قائمة الأوقات الأكثر طلباً في الاستوديو --}}
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
            {{ app()->isLocale('ar') ? '02 · أوقات الذروة' : '02 · PEAK DEMAND' }}
          </div>
          <h5 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
            {{ app()->isLocale('ar') ? 'الأوقات الأكثر طلباً' : 'Most Requested Times' }}
          </h5>
          <ul class="list-group list-group-flush my-auto" id="requestedTimesList"></ul>
        </div>
      </div>

      {{-- البطاقة 3: المصور الأعلى أداءً (الأكثر حجزاً مع متوسط تقييمه) --}}
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
            {{ app()->isLocale('ar') ? '03 · الأعلى أداءً' : '03 · TOP PERFORMER' }}
          </div>
          <h5 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
            {{ app()->isLocale('ar') ? 'المصور الأكثر حجزاً' : 'Most Booked Photographer' }}
          </h5>

          <div class="p-4 border d-flex justify-content-between align-items-center my-auto" style="background-color:#e9f1f9; border-color:#583522 !important;">
            <div>
              <div class="h4 fw-bold mb-1" style="color:#583522;" id="topPhName">—</div>
              <div class="small text-secondary">
                {{ app()->isLocale('ar') ? 'متوسط تقييم العملاء:' : 'Average Client Rating:' }} <strong id="topPhRating">—</strong>
              </div>
            </div>
            <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="topPhCount">—</span>
          </div>
        </div>
      </div>

      {{-- البطاقة 4: الباقة الأكثر طلباً وسعرها وعدد طلباتها --}}
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
            {{ app()->isLocale('ar') ? '04 · المفضلة لدى العملاء' : '04 · CLIENT FAVORITE' }}
          </div>
          <h5 class="h4 mb-3 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
            {{ app()->isLocale('ar') ? 'الباقة الأكثر طلباً' : 'Most Popular Package' }}
          </h5>

          <div class="p-4 border d-flex justify-content-between align-items-center my-auto" style="background-color:#faf7f1; border-color:#cbbba8 !important;">
            <div>
              <div class="h4 fw-bold mb-1" style="color:#583522;" id="topPkgName">—</div>
              <div class="small text-secondary">
                {{ app()->isLocale('ar') ? 'السعر:' : 'Price:' }} <strong id="topPkgPrice">—</strong>
              </div>
            </div>
            <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="topPkgCount">—</span>
          </div>
        </div>
      </div>

      {{-- البطاقة 5: رسم بياني عمودي (Bar Chart) وأشرطة تقدم لباقات التصوير --}}
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
                {{ app()->isLocale('ar') ? '05 · نظرة على الباقات' : '05 · CATALOG OVERVIEW' }}
              </div>
              <h5 class="h4 mb-0 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
                {{ app()->isLocale('ar') ? 'باقات التصوير الفوتوغرافي' : 'Photography Packages' }}
              </h5>
            </div>
            <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="activePkgBadge">—</span>
          </div>
          <div style="position:relative; height:220px;" class="mb-3">
            <canvas id="packagesBarChart"></canvas>
          </div>
          <div id="packagesChartContainer"></div>
        </div>
      </div>

      {{-- البطاقة 6: نشاط المصورين ورسم بياني دائري (Doughnut Chart) لتوزيع الحجوزات والمدفوعات --}}
      <div class="col-lg-6">
        <div class="card rounded-0 border-2 h-100 p-4" style="background-color:#fffcf8; border-color:#583522; box-shadow:5px 5px 0 #c9def6;">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
                {{ app()->isLocale('ar') ? '06 · فريق الاستوديو' : '06 · STUDIO TEAM' }}
              </div>
              <h5 class="h4 mb-0 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
                {{ app()->isLocale('ar') ? 'نشاط المصورين' : 'Photographers Activity' }}
              </h5>
            </div>
            <span class="badge rounded-0 fs-6 px-3 py-2" style="background-color:#583522;" id="staffCountBadge">—</span>
          </div>
          <div id="photographersChartContainer" class="mb-3"></div>
          <div class="pt-3 border-top" style="border-color:#dfd0bf !important;">
            <div class="small text-uppercase fw-bold mb-2" style="font-size:10px; letter-spacing:1.5px; color:#856d5c;">
              {{ app()->isLocale('ar') ? 'توزيع الحالات والمدفوعات' : 'BOOKING & PAYMENT DISTRIBUTION' }}
            </div>
            <div style="position:relative; height:190px;">
              <canvas id="statusDoughnutChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      {{-- البطاقة 7: الملخص المالي للمدفوعات (الإيرادات، عدد العمليات، المدفوعة، غير المدفوعة) --}}
      <div class="col-12">
        <div class="card rounded-0 border-2 p-4" style="background-color:#f0e5d7; border-color:#583522; box-shadow:5px 5px 0 #583522;">
          <div class="text-uppercase fw-bold" style="font-size:10px; letter-spacing:2px; color:#856d5c;">
            {{ app()->isLocale('ar') ? '07 · المدفوعات' : '07 · PAYMENTS' }}
          </div>
          <h5 class="h4 mb-4 mt-1" style="font-family:'Playfair Display',serif; color:#583522;">
            {{ app()->isLocale('ar') ? 'ملخص المدفوعات' : 'Payment summary' }}
          </h5>
          <div class="row g-3 text-center">
            <div class="col-6 col-md-3">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h3 fw-bold mb-0" id="paymentRevenue">—</div>
                <div class="small text-secondary">{{ app()->isLocale('ar') ? 'الإيرادات المدفوعة (ر.س)' : 'Paid revenue (SAR)' }}</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h3 fw-bold mb-0" id="paymentCount">—</div>
                <div class="small text-secondary">{{ app()->isLocale('ar') ? 'المعاملات' : 'Transactions' }}</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h3 fw-bold mb-0 text-success" id="paidPaymentCount">—</div>
                <div class="small text-secondary">{{ app()->isLocale('ar') ? 'مدفوعة' : 'Paid' }}</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="p-3 bg-white border" style="border-color:#cbbba8 !important;">
                <div class="h3 fw-bold mb-0 text-warning" id="unpaidPaymentCount">—</div>
                <div class="small text-secondary">{{ app()->isLocale('ar') ? 'غير مدفوعة' : 'Unpaid' }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>

    {{-- زر العودة المباشرة إلى لوحة الإدارة الرئيسية في auth-service (بورت 8002) --}}
    <div class="mt-5 text-center">
      <a href="{{ rtrim((string) config('services.auth_service.url'), '/') }}/admin" class="btn rounded-0 px-5 py-3 text-white fw-semibold" style="background-color:#583522;">
        {{ app()->isLocale('ar') ? '→ العودة إلى لوحة الإدارة' : '← Go back to Admin Panel' }}
      </a>
    </div>
  </main>
@endsection

@section('scripts')
{{-- استدعاء مكتبة Chart.js لرسم المخططات البيانية التفاعلية --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
  // ترجمة النصوص المستخدمة داخل الرسوم البيانية والجداول حسب لغة الصفحة
  const IS_AR = @json(app()->isLocale('ar'));
  const T = {
    liveData: IS_AR ? 'بيانات مباشرة' : 'LIVE DATA',
    unavailable: IS_AR ? 'غير متاح' : 'UNAVAILABLE',
    bookings: IS_AR ? 'حجوزات' : 'bookings',
    orders: IS_AR ? 'طلبات' : 'orders',
    sessions: IS_AR ? 'جلسات' : 'sessions',
    active: IS_AR ? 'نشطة' : 'Active',
    staff: IS_AR ? 'طاقم' : 'Staff',
    noBookings: IS_AR ? 'لا توجد حجوزات بعد' : 'No bookings yet',
    noTimesYet: IS_AR ? 'لا توجد أوقات محجوزة لعرضها بعد.' : 'No booked time slots recorded yet.',
    currency: IS_AR ? 'ر.س' : 'SAR',
    confirmed: IS_AR ? 'مؤكدة' : 'Confirmed',
    pending: IS_AR ? 'قيد الانتظار' : 'Pending',
    paid: IS_AR ? 'مدفوعة' : 'Paid',
    unpaid: IS_AR ? 'غير مدفوعة' : 'Unpaid'
  };

  let pkgChart = null;
  let statusChart = null;

  // دالة إنشاء وتحديث الرسوم البيانية (Bar Chart للباقات + Doughnut Chart للحالات)
  function renderCharts(data) {
    const pkgs = Array.isArray(data.packages) ? data.packages : [];
    const pkgCanvas = document.getElementById('packagesBarChart');
    if (pkgCanvas && window.Chart) {
      if (pkgChart) pkgChart.destroy();
      pkgChart = new Chart(pkgCanvas, {
        type: 'bar',
        data: {
          labels: pkgs.length ? pkgs.map(p => p.name) : [T.noBookings],
          datasets: [{
            label: T.bookings,
            data: pkgs.length ? pkgs.map(p => Number(p.count) || 0) : [0],
            backgroundColor: '#583522',
            hoverBackgroundColor: '#8c5c43',
            maxBarThickness: 44
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0, color: '#6e5b4f' }, grid: { color: '#efe6da' } },
            x: { ticks: { color: '#34241e' }, grid: { display: false } }
          }
        }
      });
    }

    const statusCanvas = document.getElementById('statusDoughnutChart');
    if (statusCanvas && window.Chart) {
      if (statusChart) statusChart.destroy();
      statusChart = new Chart(statusCanvas, {
        type: 'doughnut',
        data: {
          labels: [T.confirmed, T.pending, T.paid, T.unpaid],
          datasets: [{
            data: [
              Number(data.booking_summary?.completed || 0),
              Number(data.booking_summary?.pending || 0),
              Number(data.payment_summary?.paid_transactions || 0),
              Number(data.payment_summary?.unpaid_transactions || 0)
            ],
            backgroundColor: ['#2e7d5b', '#c58b2a', '#583522', '#c9def6'],
            borderColor: '#fffcf8',
            borderWidth: 2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '64%',
          plugins: {
            legend: { position: 'bottom', labels: { color: '#34241e', padding: 12 } }
          }
        }
      });
    }
  }

  // دالة تعبئة جميع البطاقات بالأرقام القادمة من السيرفر بشكل آمن (باستخدام textContent لمنع XSS)
  function renderDashboard(data) {
    document.getElementById('dataSourceBadge').textContent = T.liveData;
    document.getElementById('dashboardError').hidden = true;
    document.getElementById('statTotal').textContent = data.booking_summary.total;
    document.getElementById('statPending').textContent = data.booking_summary.pending;
    document.getElementById('statCompleted').textContent = data.booking_summary.completed;

    // تعبئة قائمة أوقات الذروة
    const times = document.getElementById('requestedTimesList');
    times.replaceChildren();
    const requestedTimes = Array.isArray(data.requested_times) ? data.requested_times : [];
    if (requestedTimes.length === 0) {
      const empty = document.createElement('li');
      empty.className = 'list-group-item px-0 py-3 bg-transparent text-secondary small';
      empty.textContent = T.noTimesYet;
      times.append(empty);
    } else {
      requestedTimes.forEach(item => {
        const row = document.createElement('li');
        row.className = 'list-group-item px-0 py-3 d-flex justify-content-between align-items-center bg-transparent';
        const label = document.createElement('span');
        label.className = 'fw-semibold';
        label.textContent = item.slot;
        const count = document.createElement('span');
        count.className = 'badge rounded-pill px-3 py-2';
        count.style.backgroundColor = '#583522';
        count.textContent = `${item.count} ${T.bookings}`;
        row.append(label, count);
        times.append(row);
      });
    }

    // تعبئة بطاقة أفضل مصور وأفضل باقة وملخص المدفوعات
    const photographer = data.top_photographer;
    document.getElementById('topPhName').textContent = photographer?.name || T.noBookings;
    document.getElementById('topPhRating').textContent = photographer?.rating == null ? '—' : `${Number(photographer.rating).toFixed(1)} ★`;
    document.getElementById('topPhCount').textContent = photographer ? `${photographer.sessions} ${T.bookings}` : '0';

    const packageRow = data.popular_package;
    document.getElementById('topPkgName').textContent = packageRow?.name || T.noBookings;
    document.getElementById('topPkgPrice').textContent = packageRow?.price == null ? '—' : `${Number(packageRow.price).toFixed(2)} ${T.currency}`;
    document.getElementById('topPkgCount').textContent = packageRow ? `${packageRow.count} ${T.orders}` : '0';
    document.getElementById('activePkgBadge').textContent = `${data.active_packages} ${T.active}`;
    document.getElementById('staffCountBadge').textContent = `${data.staff_count} ${T.staff}`;
    renderBars('packagesChartContainer', data.packages || [], 'count', T.bookings, '#583522');
    renderBars('photographersChartContainer', data.photographers || [], 'sessions', T.sessions, '#8c5c43');
    document.getElementById('paymentRevenue').textContent = Number(data.payment_summary.total_revenue).toFixed(2);
    document.getElementById('paymentCount').textContent = data.payment_summary.total_transactions;
    document.getElementById('paidPaymentCount').textContent = data.payment_summary.paid_transactions;
    document.getElementById('unpaidPaymentCount').textContent = data.payment_summary.unpaid_transactions;

    renderCharts(data);
  }

  // دالة رسم أشرطة النسب المئوية (Progress Bars) للباقات والمصورين
  function renderBars(targetId, rows, countKey, label, color) {
    const target = document.getElementById(targetId);
    target.replaceChildren();
    rows.forEach(item => {
      const line = document.createElement('div');
      line.className = 'mb-3';
      const labels = document.createElement('div');
      labels.className = 'd-flex justify-content-between small fw-semibold mb-1';
      const name = document.createElement('span');
      name.textContent = item.name;
      const count = document.createElement('span');
      count.textContent = `${item[countKey]} ${label}`;
      labels.append(name, count);
      const track = document.createElement('div');
      track.className = 'progress rounded-0';
      track.style.height = '10px';
      track.style.backgroundColor = '#f0e5d7';
      const bar = document.createElement('div');
      bar.className = 'progress-bar';
      bar.style.width = `${Math.max(0, Math.min(100, Number(item.percent) || 0))}%`;
      bar.style.backgroundColor = color;
      track.append(bar);
      line.append(labels, track);
      target.append(line);
    });
  }

  // دالة جلب البيانات الحية من السيرفر عبر Fetch API عند فتح الصفحة
  async function loadDashboard() {
    const badge = document.getElementById('dataSourceBadge');
    try {
      const res = await fetch('/dashboard/data', { headers: { 'Accept': 'application/json' } });
      const liveData = await res.json().catch(() => ({}));
      if (!res.ok) {
        throw new Error(liveData.message || `Dashboard data unavailable (${res.status}).`);
      }
      renderDashboard(liveData);
    } catch (error) {
      badge.textContent = T.unavailable;
      const alert = document.getElementById('dashboardError');
      alert.textContent = error.message || 'Dashboard data is currently unavailable. Please retry.';
      alert.hidden = false;
    }
  }

  // تشغيل جلب البيانات فور تحميل الصفحة
  loadDashboard();
</script>
@endsection