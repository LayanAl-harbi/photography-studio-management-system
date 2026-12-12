<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $package['name'] }} | Atelier Frame</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ app()->isLocale('ar') ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
  <style>
    :root{--ink:#34241e;--brown:#583522;--muted:#806f63;--cream:#faf7f1;--paper:#fffcf8;--blue:#c9def6}
    body{background:var(--cream);color:var(--ink);font-family:'DM Sans',sans-serif}
    .studio-nav{background:var(--blue);border-bottom:1px solid var(--brown);min-height:78px}
    .studio-brand{font:italic 29px 'Playfair Display',serif;color:var(--brown);text-decoration:none}
    .studio-nav a,.studio-nav button{color:#463a35;text-decoration:none}
    .language-switch a{display:inline-block;padding:6px 11px;border:1px solid #816451;border-radius:20px;color:var(--brown);font-size:11px;font-weight:700;text-decoration:none}
    .page-wrap{max-width:980px;margin:auto;padding:48px 22px 72px}
    .booking-panel{background:var(--paper);border:1px solid #dfd0bf;box-shadow:6px 6px 0 var(--blue)}
    .slot-option{display:flex;justify-content:space-between;align-items:center;gap:16px;background:#fff;border:1px solid #e6d9cd;padding:18px 20px;margin:12px 0;cursor:pointer;transition:border-color .15s,background .15s}
    .slot-option:hover{border-color:var(--brown);background:#fffdfa}
    .slot-option:has(input:checked){border-color:var(--brown);box-shadow:inset 0 0 0 1px var(--brown);background:#f8f0e7}
    .slot-option input{width:19px;height:19px;accent-color:var(--brown);flex:0 0 auto}
    .brown-button{background:var(--brown);color:#fff;border-radius:24px;padding:12px 24px}
    .brown-button:hover{background:#79513b;color:#fff}
  </style>
</head>
<body>
@include('booking.navbar')

<main class="page-wrap">
  <a href="{{ route('booking.packages') }}" class="text-decoration-none" style="color:var(--brown)">← {{ app()->isLocale('ar') ? 'كل الباقات' : 'All packages' }}</a>
  <div class="booking-panel p-4 p-md-5 mt-4">
    <div class="text-uppercase small fw-bold mb-2" style="letter-spacing:2px;color:#927460">{{ app()->isLocale('ar') ? 'الخطوة التالية · اختيار الموعد' : 'NEXT STEP · CHOOSE A TIME' }}</div>
    <h1 class="display-5 mb-2" style="font-family:'Playfair Display',serif;color:var(--brown)">{{ $package['name'] }}</h1>
    @if(!empty($package['description']))<p class="mb-4" style="color:var(--muted);line-height:1.7">{{ $package['description'] }}</p>@endif
    <div class="d-flex flex-wrap align-items-center gap-3 py-3 border-top border-bottom mb-4">
      <strong id="booking-price" class="fs-5" style="color:var(--brown)" data-base-price="{{ number_format((float) $package['price'], 2, '.', '') }}">{{ number_format($displayPrice, 2) }} {{ app()->isLocale('ar') ? 'ر.س' : 'SAR' }}</strong>
      @if($durationHours)<span class="text-secondary">{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session length' }}: {{ $durationHours }} {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</span>@endif
      @if($photographerName)<span class="text-secondary">{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}: <strong class="text-dark">{{ $photographerName }}</strong></span>@endif
    </div>

    <h2 class="h3 mb-3" style="font-family:'Playfair Display',serif;color:var(--brown)">{{ app()->isLocale('ar') ? 'اختر موعدًا متاحًا' : 'Choose an available time' }}</h2>
    @if(session('booking_error'))<div class="alert alert-danger" role="alert">{{ session('booking_error') }}</div>@endif
    <form id="duration-form" method="get" action="{{ route('booking.slots', $package['id']) }}" class="mb-4">
      <label class="form-label fw-semibold" for="duration-hours">{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session duration' }}</label>
      <select class="form-select" id="duration-hours" name="duration_hours" style="max-width:260px">
        <option value="" disabled @selected(!$durationHours)>{{ app()->isLocale('ar') ? 'اختاري المدة' : 'Choose a duration' }}</option>
        @foreach([2,4,6] as $hours)<option value="{{ $hours }}" @selected($durationHours === $hours)>{{ $hours }} {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</option>@endforeach
      </select>
      <noscript><button class="btn brown-button mt-2" type="submit">{{ app()->isLocale('ar') ? 'عرض الأوقات' : 'Show times' }}</button></noscript>
    </form>
    @if(!$durationHours)
      <div class="alert border mb-0" style="background:#faf7f1;border-color:#dfd0bf!important">{{ app()->isLocale('ar') ? 'اختاري مدة الجلسة لعرض الأوقات المتاحة.' : 'Choose a session length to see available times.' }}</div>
    @elseif(empty($slots))
      <div class="alert border mb-0" style="background:#faf7f1;border-color:#dfd0bf!important">{{ app()->isLocale('ar') ? 'لا توجد مواعيد قادمة متاحة حاليًا. تحققي لاحقًا.' : 'There are no upcoming available times right now. Please check again later.' }}</div>
    @else
      <form method="post" action="{{ route('booking.create') }}">
        @csrf
        <input type="hidden" name="package_id" value="{{ $package['id'] }}">
        <input type="hidden" name="duration_hours" value="{{ $durationHours }}">
        <fieldset>
          <legend class="visually-hidden">{{ app()->isLocale('ar') ? 'المواعيد المتاحة' : 'Available times' }}</legend>
          @foreach($slots as $index => $slot)
            @php($startsAt = \Illuminate\Support\Carbon::parse($slot['starts_at'], \App\Services\AvailabilitySlotService::TIMEZONE))
            @php($endsAt = \Illuminate\Support\Carbon::parse($slot['ends_at'], \App\Services\AvailabilitySlotService::TIMEZONE))
            <label class="slot-option" for="availability-{{ $index }}">
              <span><strong>{{ $startsAt->format('D, M j, Y · g:i A') }}</strong><small class="d-block text-muted mt-1">{{ $startsAt->format('g:i A') }} – {{ $endsAt->format('g:i A') }}</small></span>
              <span class="d-flex align-items-center gap-2"><input type="hidden" name="starts_at" value="{{ $slot['starts_at'] }}" disabled><input id="availability-{{ $index }}" type="radio" name="availability_id" value="{{ $slot['availability_id'] }}" data-start="{{ $slot['starts_at'] }}" required></span>
            </label>
          @endforeach
        </fieldset>
        <p class="small text-secondary mt-3 mb-2">{{ app()->isLocale('ar') ? 'سيبقى الموعد قيد الانتظار لمدة ' . config('booking.pending_minutes', 15) . ' دقيقة أثناء إكمال المتابعة. إذا لم تكتمل، سيُتاح الموعد مجددًا.' : 'Your selected session stays pending for ' . config('booking.pending_minutes', 15) . ' minutes while you continue. If checkout is not completed, the session becomes available again.' }}</p>
        <button id="booking-submit" type="submit" class="btn brown-button mt-2">{{ app()->isLocale('ar') ? 'متابعة وإنشاء الحجز' : 'Continue and create booking' }} →</button>
      </form>
    @endif
  </div>
</main>
@include('booking.footer')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('duration-hours').addEventListener('change', event => {
  const duration = Number(event.currentTarget.value);
  const basePrice = Number(document.getElementById('booking-price').dataset.basePrice);
  const multiplier = duration === 4 ? 1.5 : duration === 6 ? 2 : 1;
  const formattedPrice = (basePrice * multiplier).toFixed(2);
  const price = document.getElementById('booking-price');
  price.textContent = `${formattedPrice} ${document.documentElement.lang === 'ar' ? 'ر.س' : 'SAR'}`;
  document.getElementById('duration-form').submit();
});

document.querySelector('form[action="{{ route('booking.create') }}"]')?.addEventListener('submit', event => {
  const selected = event.currentTarget.querySelector('input[name="availability_id"]:checked');
  if (!selected) return;
  const startInput = event.currentTarget.querySelector('input[name="starts_at"]');
  startInput.value = selected.dataset.start;
  startInput.disabled = false;
  const button = document.getElementById('booking-submit');
  if (button.disabled) { event.preventDefault(); return; }
  button.disabled = true;
  button.textContent = document.documentElement.lang === 'ar' ? 'جارٍ المتابعة…' : 'Continuing…';
});
</script>
</body>
</html>
