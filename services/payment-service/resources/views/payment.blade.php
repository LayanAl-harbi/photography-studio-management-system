@extends('layouts.app')

@section('title', app()->isLocale('ar') ? 'الدفع — Atelier Frame' : 'Payment — Atelier Frame')

@section('content')
<header class="border-bottom px-4 px-md-5 py-4" style="background:#fffcf8;border-color:#dfd0bf!important">
  <div class="container-fluid px-0">
    <div class="text-uppercase fw-bold small mb-1" style="letter-spacing:2px;color:#856d5c">{{ app()->isLocale('ar') ? 'الخطوة الثانية · الدفع' : 'STEP 2 · PAYMENT' }}</div>
    <h1 class="display-5 mb-0" style="font-family:'Playfair Display',serif;color:#583522">{{ app()->isLocale('ar') ? 'إتمام الدفع' : 'Complete your payment' }}</h1>
    <p class="small mb-0 mt-2" style="color:#6e5b4f">{{ app()->isLocale('ar') ? 'أدخلي بيانات الدفع لمتابعة الحجز.' : 'Enter your payment details to complete your booking.' }}</p>
  </div>
</header>

<main class="container py-5">
  @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
  @php
    $amount = (float)($checkout['amount'] ?? 0);
    $packageImage = $checkout['package_image_url'] ?? '';
    if (!is_string($packageImage) || !preg_match('~^https?://~i', $packageImage)) {
        $packageImage = 'http://127.0.0.1:8001/images/packages/portrait-1.jpg';
    }
  @endphp
  <div class="row g-4 align-items-stretch" dir="ltr">
    <!-- Payment stays on the left; package photo and details stay on the right. -->
    <div class="col-lg-7" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
      <section class="h-100 p-4 p-md-5" style="background:#fffcf8;border:1px solid #dfd0bf;box-shadow:5px 5px 0 #c9def6">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
          <div>
            <div class="small text-uppercase fw-bold mb-2" style="letter-spacing:1.5px;color:#856d5c">{{ app()->isLocale('ar') ? 'طريقة الدفع' : 'PAYMENT DETAILS' }}</div>
            <h2 class="h3 mb-0" style="font-family:'Playfair Display',serif;color:#583522">{{ app()->isLocale('ar') ? 'بيانات البطاقة' : 'Card information' }}</h2>
          </div>
          <strong class="fs-5 text-nowrap" style="color:#583522">{{ number_format($amount,2) }} SAR</strong>
        </div>

        <form method="post" action="{{ route('checkout.complete') }}" id="paymentForm">
          @csrf
          <input type="hidden" name="booking_id" value="{{ $checkout['booking_id'] }}">
          <label for="payment_method" class="form-label fw-semibold">{{ app()->isLocale('ar') ? 'طريقة الدفع' : 'Payment method' }}</label>
          <select id="payment_method" class="form-select mb-4" name="payment_method" required>
            <option value="card" @selected(old('payment_method','card') === 'card')>{{ app()->isLocale('ar') ? 'بطاقة ائتمانية أو مدى' : 'Credit or debit card' }}</option>
            <option value="online" @selected(old('payment_method') === 'online')>{{ app()->isLocale('ar') ? 'دفع إلكتروني' : 'Online payment' }}</option>
          </select>

          <div id="cardFields">
            <div class="mb-3">
              <label for="cardholder_name" class="form-label">{{ app()->isLocale('ar') ? 'الاسم على البطاقة' : 'Name on card' }}</label>
              <input id="cardholder_name" name="cardholder_name" class="form-control form-control-lg" type="text" autocomplete="cc-name" maxlength="100" value="{{ old('cardholder_name') }}" required>
              @error('cardholder_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
              <label for="card_number" class="form-label">{{ app()->isLocale('ar') ? 'رقم البطاقة' : 'Card number' }}</label>
              <input id="card_number" name="card_number" class="form-control form-control-lg" type="text" inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456" maxlength="23" pattern="[0-9 ]{13,23}" required>
              @error('card_number')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="row g-3">
              <div class="col-sm-6">
                <label for="expiry_date" class="form-label">{{ app()->isLocale('ar') ? 'تاريخ الانتهاء' : 'Expiry date' }}</label>
                <input id="expiry_date" name="expiry_date" class="form-control form-control-lg" type="text" inputmode="numeric" autocomplete="cc-exp" placeholder="MM/YY" maxlength="5" pattern="(0[1-9]|1[0-2])/[0-9]{2}" required>
                @error('expiry_date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
              <div class="col-sm-6">
                <label for="cvv" class="form-label">CVV</label>
                <input id="cvv" name="cvv" class="form-control form-control-lg" type="password" inputmode="numeric" autocomplete="cc-csc" placeholder="•••" maxlength="4" pattern="[0-9]{3,4}" required>
                @error('cvv')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
            </div>
            <p class="small text-secondary mt-3">{{ app()->isLocale('ar') ? 'وضع تجريبي محلي: لا يتم خصم مبلغ فعلي، ولا تُحفظ بيانات البطاقة.' : 'Local demo mode: no real charge is made, and card details are not stored.' }}</p>
          </div>

          <button type="submit" class="btn w-100 py-3 text-white fw-semibold mt-2" style="background:#583522">{{ app()->isLocale('ar') ? 'ادفع وأكمل الحجز' : 'Pay and finish booking' }} · {{ number_format($amount,2) }} SAR</button>
          <a href="{{ route('cart') }}" class="btn btn-link w-100 mt-2" style="color:#583522">← {{ app()->isLocale('ar') ? 'العودة إلى السلة' : 'Back to cart' }}</a>
        </form>
      </section>
    </div>

    <div class="col-lg-5" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
      <aside class="h-100 overflow-hidden" style="background:#fffcf8;border:1px solid #dfd0bf;box-shadow:5px 5px 0 #c9def6">
        <img src="{{ $packageImage }}" alt="{{ $checkout['package_name'] ?? (app()->isLocale('ar') ? 'صورة جلسة تصوير' : 'Photography session') }}" class="w-100" style="height:330px;object-fit:cover" onerror="this.onerror=null;this.src='http://127.0.0.1:8001/images/packages/portrait-1.jpg';">
        <div class="p-4 p-md-5">
          <div class="small text-uppercase fw-bold mb-2" style="letter-spacing:1.5px;color:#856d5c">{{ app()->isLocale('ar') ? 'تفاصيل الحجز' : 'BOOKING SUMMARY' }}</div>
          <h2 class="h2 mb-4" style="font-family:'Playfair Display',serif;color:#583522">{{ $checkout['package_name'] }}</h2>
          <div class="d-flex justify-content-between gap-3 py-2 border-bottom"><span class="text-secondary">{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}</span><strong>{{ $checkout['photographer_name'] ?: (app()->isLocale('ar') ? 'سيتم التأكيد' : 'To be confirmed') }}</strong></div>
          <div class="d-flex justify-content-between gap-3 py-2 border-bottom"><span class="text-secondary">{{ app()->isLocale('ar') ? 'الموعد' : 'Date & time' }}</span><strong class="text-end">{{ \Illuminate\Support\Carbon::parse($checkout['starts_at'])->format('D, M j, Y · g:i A') }}<small class="d-block text-secondary fw-normal">{{ config('app.timezone') }}</small></strong></div>
          <div class="d-flex justify-content-between gap-3 py-2"><span class="text-secondary">{{ app()->isLocale('ar') ? 'رقم الحجز' : 'Booking' }}</span><strong>#{{ $checkout['booking_id'] }}</strong></div>
          <hr>
          <div class="d-flex justify-content-between fs-5"><strong>{{ app()->isLocale('ar') ? 'الإجمالي' : 'Total' }}</strong><strong style="color:#583522">{{ number_format($amount,2) }} SAR</strong></div>
        </div>
      </aside>
    </div>
  </div>
</main>
@endsection

@section('scripts')
<script>
(() => {
  const method = document.getElementById('payment_method');
  const cardFields = document.getElementById('cardFields');
  if (!method || !cardFields) return;
  const inputs = cardFields.querySelectorAll('input');
  const syncCardFields = () => {
    const useCard = method.value === 'card';
    cardFields.hidden = !useCard;
    inputs.forEach((input) => {
      input.disabled = !useCard;
      input.required = useCard;
    });
  };
  method.addEventListener('change', syncCardFields);
  syncCardFields();
})();
</script>
@endsection
