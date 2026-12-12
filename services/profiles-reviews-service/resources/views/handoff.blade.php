<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ app()->isLocale('ar') ? 'انتقال آمن' : 'Secure transfer' }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#f8f3ed;color:#38281f;font:16px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif}
        main{width:min(100%,440px);padding:36px 30px;text-align:center;background:#fffdfa;border:1px solid #e7d9ca;border-radius:22px;box-shadow:0 18px 55px #58352212}
        .mark{display:grid;place-items:center;width:54px;height:54px;margin:0 auto 18px;border-radius:50%;background:#583522;color:white;font-family:Georgia,serif;font-size:26px}
        .spinner{width:24px;height:24px;margin:22px auto 0;border:3px solid #e8ddd1;border-top-color:#583522;border-radius:50%;animation:spin .8s linear infinite}
        p{margin:8px 0;color:#77685c}.small{font-size:13px}@keyframes spin{to{transform:rotate(360deg)}}@media(prefers-reduced-motion:reduce){.spinner{animation:none}}
    </style>
</head>
<body>
    <main aria-live="polite">
        <div class="mark" aria-hidden="true">AF</div>
        <h1>{{ app()->isLocale('ar') ? 'لحظة ونكمل' : 'One moment' }}</h1>
        <p>{{ app()->isLocale('ar') ? 'نفتح الصفحة بأمان…' : 'Opening your page securely…' }}</p>
        <div class="spinner" role="status" aria-label="{{ app()->isLocale('ar') ? 'جارٍ التحميل' : 'Loading' }}"></div>
        <noscript><p class="small">{{ app()->isLocale('ar') ? 'اضغطي للمتابعة.' : 'Select continue to proceed.' }}</p><button type="submit" form="handoff">{{ app()->isLocale('ar') ? 'متابعة' : 'Continue' }}</button></noscript>
    </main>
    <form id="handoff" method="post" action="{{ $target }}" hidden>
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <input type="hidden" name="code" value="{{ $code }}">
        @if(str_contains($target, '8001/auth/handoff'))<input type="hidden" name="intent" value="{{ $intent }}">@endif
    </form>
    <script>requestAnimationFrame(() => requestAnimationFrame(() => document.getElementById('handoff').submit()));</script>
</body>
</html>
