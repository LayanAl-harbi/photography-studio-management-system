<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title></title>
</head>
<body style="margin:0;background:#fff">
    <form id="handoff" method="post" action="{{ $target }}" hidden>
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <input type="hidden" name="code" value="{{ $code }}">
        @if(str_contains($target, '8001/auth/handoff'))
            <input type="hidden" name="intent" value="{{ $intent }}">
        @endif
    </form>
    <noscript>
        <div style="font:16px Arial,sans-serif;margin:24px">
            <p>{{ app()->isLocale('ar') ? 'اضغطي للمتابعة الآمنة.' : 'Continue securely.' }}</p>
            <button type="submit" form="handoff">{{ app()->isLocale('ar') ? 'متابعة' : 'Continue' }}</button>
        </div>
    </noscript>
    <script>document.getElementById('handoff').submit();</script>
</body>
</html>
