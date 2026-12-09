<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ app()->getLocale() === 'ar' ? 'باقات التصوير' : 'Photography Packages' }} | Atelier Frame</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ app()->getLocale() === 'ar' ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body{background:#faf7f1;color:#34241e;font-family:'DM Sans',Arial,sans-serif}.nav{background:#c9def6;padding:18px 6%}.brand{font:italic 29px 'Playfair Display',Georgia,serif;color:#583522;text-decoration:none}.eyebrow{letter-spacing:2.6px;text-transform:uppercase;color:#927460;font-size:11px;font-weight:700}.title{font:clamp(38px,5vw,60px) 'Playfair Display',Georgia,serif;color:#583522}.intro{max-width:620px;color:#85756a;line-height:1.8}.wrap{max-width:1180px;margin:auto;padding:62px 24px}.package-card{height:100%;background:#fffcf8;border:1px solid #e6d9cd;box-shadow:5px 5px 0 #c9def6}.package-image{height:220px;object-fit:cover;width:100%;background:#e9f1f9}.package-image-placeholder{height:220px;background:linear-gradient(135deg,#e9f1f9,#f0e5d7)}.btn-brown{background:#583522;color:white;border-radius:30px;padding:12px 22px;border:1px solid #583522}.btn-brown:hover{background:#79513b;color:white}.muted{color:#85756a}.price{color:#583522;font:28px 'Playfair Display',Georgia,serif}.brand small{display:block;font:600 9px 'DM Sans',sans-serif;letter-spacing:3px;margin-top:4px}
    </style>
</head>
<body>
<header class="nav"><a class="brand" href="{{ url('/client/profile') }}">Atelier Frame<small>{{ app()->getLocale() === 'ar' ? 'استوديو التصوير' : 'PHOTOGRAPHY STUDIO' }}</small></a></header>
<main class="wrap">
    <div class="eyebrow mb-3">{{ app()->getLocale() === 'ar' ? 'جلسة مصممة لك' : 'A SESSION MADE FOR YOU' }}</div>
    <h1 class="title">{{ app()->getLocale() === 'ar' ? 'اكتشف باقاتنا' : 'Explore our packages' }}</h1>
    <p class="intro mb-4">{{ app()->getLocale() === 'ar' ? 'تصفح تفاصيل الجلسة والسعر والمدة، واختر الوقت المناسب لك.' : 'Browse session details, pricing, and duration. Choose a package whenever you are ready.' }}</p>
    @if($error)<div class="alert alert-danger" role="alert">{{ $error }}</div>@endif
    @if(count($packages) === 0)
        <div class="alert alert-light border mt-4">{{ app()->getLocale() === 'ar' ? 'لا توجد باقات متاحة حاليًا.' : 'There are no active packages available right now.' }}</div>
    @else
        <div class="row g-4 mt-2">
        @foreach($packages as $package)
            @continue(!is_array($package) || !isset($package['id']))
            <div class="col-md-6 col-xl-4"><article class="package-card">
                @php($image = $package['image_url'] ?? $package['image'] ?? null)
                @if(is_string($image) && (preg_match('~^https?://~i', $image) || (str_starts_with($image, '/') && !str_starts_with($image, '//'))))
                    <img class="package-image" src="{{ $image }}" alt="{{ $package['name'] ?? '' }}">
                @else <div class="package-image-placeholder" aria-hidden="true"></div> @endif
                <div class="p-4"><div class="eyebrow mb-2">{{ app()->getLocale() === 'ar' ? 'باقة تصوير' : 'PHOTOGRAPHY PACKAGE' }}</div>
                    <h2 class="h3" style="font-family:'Playfair Display',serif;color:#583522">{{ $package['name'] ?? '' }}</h2>
                    <p class="muted" style="min-height:48px">{{ $package['description'] ?? '' }}</p>
                    <div class="d-flex justify-content-between align-items-end border-top pt-3 mb-3" style="border-color:#e6d9cd!important">
                        <div><div class="small muted">{{ app()->getLocale() === 'ar' ? 'المدة' : 'DURATION' }}</div><strong>{{ $package['duration'] ?? '—' }} {{ app()->getLocale() === 'ar' ? 'دقيقة' : 'min' }}</strong></div>
                        <div class="text-end"><div class="small muted">{{ app()->getLocale() === 'ar' ? 'السعر' : 'PRICE' }}</div><div class="price">{{ number_format((float)($package['price'] ?? 0), 2) }}</div></div>
                    </div>
                    <a class="btn btn-brown w-100" href="{{ route('booking.slots', $package['id']) }}">{{ app()->getLocale() === 'ar' ? 'عرض الأوقات المتاحة' : 'Choose this package' }}</a>
                </div>
            </article></div>
        @endforeach
        </div>
    @endif
</main>
</body>
</html>
