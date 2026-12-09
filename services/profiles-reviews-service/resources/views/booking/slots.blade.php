<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ app()->getLocale() === 'ar' ? 'الأوقات المتاحة' : 'Available Times' }} | Atelier Frame
</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ app()->getLocale() === 'ar' ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet"><style>body{background:#faf7f1;color:#34241e;font-family:'DM Sans',Arial,sans-serif}.nav{background:#c9def6;padding:18px 6%}.brand{font:italic 29px 'Playfair Display',Georgia,serif;color:#583522;text-decoration:none}.brand small{display:block;font:600 9px 'DM Sans',sans-serif;letter-spacing:3px;margin-top:4px}.wrap{max-width:920px;margin:auto;padding:62px 24px}.title{font:clamp(38px,5vw,56px) 'Playfair Display',Georgia,serif;color:#583522}.muted{color:#85756a}.slot{background:#fffcf8;border:1px solid #e6d9cd}.btn-brown{background:#583522;color:white;border-radius:30px;padding:12px 22px;border:1px solid #583522}.btn-brown:hover{background:#79513b;color:white}</style></head>
<body><header class="nav"><a class="brand" href="{{ route('booking.packages') }}">Atelier Frame<small>PHOTOGRAPHY STUDIO</small></a></header><main class="wrap">
    <a href="{{ route('booking.packages') }}" class="small muted text-decoration-none">← {{ app()->getLocale() === 'ar' ? 'العودة إلى الباقات' : 'Back to packages' }}</a>
    <div class="mt-4 small text-uppercase fw-bold muted" style="letter-spacing:2px">{{ app()->getLocale() === 'ar' ? 'الباقة المحددة' : 'SELECTED PACKAGE' }}</div>
    <h1 class="title mt-2">{{ $package['name'] }}</h1><p class="muted">{{ $package['description'] ?? '' }}</p>
    <div class="mb-4"><strong>{{ number_format((float)($package['price'] ?? 0),2) }}</strong> · {{ $package['duration'] ?? '—' }} {{ app()->getLocale() === 'ar' ? 'دقيقة' : 'minutes' }}</div>
    <h2 class="h4 mb-3">{{ app()->getLocale() === 'ar' ? 'اختر موعدًا متاحًا' : 'Choose an available date and time' }}</h2>
    @if($error)<div class="alert alert-danger" role="alert">{{ $error }}</div>@endif
    @if(count($slots) === 0)<div class="alert alert-light border">{{ app()->getLocale() === 'ar' ? 'لا توجد مواعيد قادمة متاحة لهذه الباقة حاليًا.' : 'There are no upcoming available times for this package right now.' }}</div>@endif
    <form method="post" action="{{ route('booking.create') }}">@csrf<input type="hidden" name="package_id" value="{{ $package['id'] }}">
    @foreach($slots as $slot) @php($start=$slot['starts_at'] ?? $slot['start_at'] ?? $slot['date']) @php($end=$slot['ends_at'] ?? $slot['end_at'] ?? null)
        <label class="slot d-flex align-items-center justify-content-between gap-3 p-3 mb-3"><span><strong>{{ \Illuminate\Support\Carbon::parse($start)->format('D, M j, Y · g:i A') }}</strong>@if($end)<span class="d-block muted small">{{ app()->getLocale() === 'ar' ? 'حتى' : 'Until' }} {{ \Illuminate\Support\Carbon::parse($end)->format('g:i A') }}</span>@endif</span><input type="radio" name="availability_id" value="{{ $slot['id'] }}" required></label>
    @endforeach
    @if(count($slots)>0)<button class="btn btn-brown mt-2" type="submit">{{ app()->getLocale() === 'ar' ? 'تأكيد الحجز' : 'Create booking' }}</button>@endif
    </form>
</main></body></html>
