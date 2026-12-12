{{-- يرث هذا الملف التصميم العام (النافبار والفوتر والخطوط) من القالب الأساسي layouts/app.blade.php --}}
@extends('layouts.app')

{{-- تحديد عنوان الصفحة في المتصفح حسب اللغة المختارة (عربي أو إنجليزي) --}}
@section('title', app()->isLocale('ar') ? 'الدفع — Atelier Frame' : 'Payment — Atelier Frame')

{{-- إضافة تنسيقات CSS خاصة بهذه الصفحة فقط داخل قسم styles في القالب الأساسي --}}
@push('styles')
<style>
  /* إظهار اسم الحقل عبر CSS بدل النص المباشر لمنع المتصفح من عرض قائمة الحفظ التلقائي للبطاقات */
  .no-autofill-label::before {
    content: attr(data-label);
  }
  /* تحويل أرقام رمز الأمان CVV إلى نقاط مخفية (•) بدون استخدام type="password" حتى لا يظن المتصفح أنه كلمة مرور */
  .masked-digits {
    -webkit-text-security: disc;
  }
</style>
@endpush

@section('content')
{{-- ترويسة الصفحة العلوية: توضح للعميل أنه في الخطوة الثانية (إتمام الدفع) --}}
<header class="border-bottom px-4 px-md-5 py-4" style="background:#fffcf8;border-color:#dfd0bf!important">
  <div class="container-fluid px-0">
    <div class="text-uppercase fw-bold small mb-1" style="letter-spacing:2px;color:#856d5c">{{ app()->isLocale('ar') ? 'الخطوة الثانية · الدفع' : 'STEP 2 · PAYMENT' }}</div>
    <h1 class="display-5 mb-0" style="font-family:'Playfair Display',serif;color:#583522">{{ app()->isLocale('ar') ? 'إتمام الدفع' : 'Complete your payment' }}</h1>
    <p class="small mb-0 mt-2" style="color:#6e5b4f">{{ app()->isLocale('ar') ? 'أدخلي بيانات الدفع لمتابعة الحجز.' : 'Enter your payment details to complete your booking.' }}</p>
  </div>
</header>

<main class="container py-5">
  {{-- عرض رسالة خطأ حمراء في حال فشل التحقق من البيانات في السيرفر (Laravel Validation) --}}
  @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

  {{-- تحضير متغيرات PHP: استخراج المبلغ، رابط صورة الباقة (أو صورة افتراضية)، وسنة البداية لصلاحية البطاقة --}}
  @php
    $amount = (float)($checkout['amount'] ?? 0);
    $packageImage = $checkout['package_image_url'] ?? '';
    if (!is_string($packageImage) || !preg_match('~^https?://~i', $packageImage)) {
        $packageImage = rtrim((string) config('services.booking_service.url'), '/') . '/images/packages/portrait-1.jpg';
    }
    $startYear = (int) now()->year + 1;
  @endphp

  <div class="row g-4 align-items-stretch" dir="ltr">
    {{-- العمود الأيسر (7 أعمدة): نموذج إدخال بيانات البطاقة والدفع --}}
    <div class="col-lg-7" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
      <section class="h-100 p-4 p-md-5" style="background:#fffcf8;border:1px solid #dfd0bf;box-shadow:5px 5px 0 #c9def6">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
          <div>
            <div class="small text-uppercase fw-bold mb-2" style="letter-spacing:1.5px;color:#856d5c">{{ app()->isLocale('ar') ? 'طريقة الدفع' : 'PAYMENT DETAILS' }}</div>
            <h2 class="h3 mb-0" style="font-family:'Playfair Display',serif;color:#583522">{{ app()->isLocale('ar') ? 'بيانات البطاقة' : 'Card information' }}</h2>
          </div>
          {{-- عرض المبلغ الإجمالي المطلوب دفعه --}}
          <strong class="fs-5 text-nowrap" style="color:#583522">{{ number_format($amount,2) }} SAR</strong>
        </div>

        {{-- الحقول التفاعلية وضعت خارج وسم <form> عمداً لمنع تحذيرات Chrome الأمنية على اتصال http المحلي --}}
        <div id="interactiveBox">
          {{-- القائمة المنسدلة لاختيار طريقة الدفع (بطاقة أو دفع إلكتروني) --}}
          <label for="method_select" class="form-label fw-semibold">{{ app()->isLocale('ar') ? 'طريقة الدفع' : 'Payment method' }}</label>
          <select id="method_select" class="form-select mb-4">
            <option value="card" @selected(old('payment_method','card') === 'card')>{{ app()->isLocale('ar') ? 'بطاقة ائتمانية أو مدى' : 'Credit or debit card' }}</option>
            <option value="online" @selected(old('payment_method') === 'online')>{{ app()->isLocale('ar') ? 'دفع إلكتروني' : 'Online payment' }}</option>
          </select>

          {{-- حاوية حقول البطاقة: تظهر فقط عند اختيار الدفع بالبطاقة وتختفي عند اختيار الدفع الإلكتروني --}}
          <div id="cardFields">
            {{-- حقل الاسم على البطاقة --}}
            <div class="mb-3">
              <label for="field_a" class="form-label no-autofill-label" data-label="{{ app()->isLocale('ar') ? 'الاسم على البطاقة' : 'Name on card' }}"></label>
              <input id="field_a" class="form-control form-control-lg" type="text" autocomplete="off" value="{{ old('cardholder_name') }}">
              @error('cardholder_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            {{-- حقل رقم البطاقة مع عدّاد مباشر للأرقام المدخلة (0 / 16) --}}
            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center">
                <label for="field_b" class="form-label mb-1 no-autofill-label" data-label="{{ app()->isLocale('ar') ? 'رقم البطاقة' : 'Card number' }}"></label>
                <small id="cardDigitCount" class="text-secondary">0 / 16</small>
              </div>
              <input id="field_b" class="form-control form-control-lg" type="text" autocomplete="off" placeholder="•••• •••• •••• ••••">
              <div id="cardNumberHelp" class="form-text text-secondary">{{ app()->isLocale('ar') ? 'أدخلي 16 رقمًا للبطاقة (أو 15 لبطاقة أمريكان إكسبريس).' : 'Enter 16 digits (15 for American Express).' }}</div>
              @error('card_number')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="row g-3">
              {{-- اختيار شهر وسنة انتهاء البطاقة --}}
              <div class="col-sm-7">
                <label class="form-label no-autofill-label" data-label="{{ app()->isLocale('ar') ? 'تاريخ الانتهاء' : 'Expiry date' }}"></label>
                <div class="row g-2">
                  <div class="col-6">
                    <select id="field_c" class="form-select form-select-lg" aria-label="{{ app()->isLocale('ar') ? 'شهر الانتهاء' : 'Expiry month' }}">
                      <option value="">{{ app()->isLocale('ar') ? 'الشهر' : 'Month' }}</option>
                      @for($m = 1; $m <= 12; $m++)
                        @php($mVal = str_pad((string)$m, 2, '0', STR_PAD_LEFT))
                        <option value="{{ $mVal }}" @selected(old('expiry_month') === $mVal)>{{ $mVal }}</option>
                      @endfor
                    </select>
                  </div>
                  <div class="col-6">
                    <select id="field_d" class="form-select form-select-lg" aria-label="{{ app()->isLocale('ar') ? 'سنة الانتهاء' : 'Expiry year' }}">
                      <option value="">{{ app()->isLocale('ar') ? 'السنة' : 'Year' }}</option>
                      @for($y = $startYear; $y <= $startYear + 10; $y++)
                        <option value="{{ $y }}" @selected((string)old('expiry_year') === (string)$y)>{{ $y }}</option>
                      @endfor
                    </select>
                  </div>
                </div>
                @error('expiry_month')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                @error('expiry_year')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>

              {{-- حقل رمز الأمان CVV المكون من 3 أو 4 أرقام --}}
              <div class="col-sm-5">
                <label for="field_e" class="form-label no-autofill-label" data-label="CVV"></label>
                <input id="field_e" class="form-control form-control-lg masked-digits" type="text" autocomplete="off" placeholder="•••">
                @error('cvv')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
            </div>
            <p class="small text-secondary mt-3">{{ app()->isLocale('ar') ? 'وضع تجريبي محلي: لا يتم خصم مبلغ فعلي، ولا تُحفظ بيانات البطاقة.' : 'Local demo mode: no real charge is made, and card details are not stored.' }}</p>
          </div>

          {{-- صندوق رسائل الخطأ الفورية في المتصفح (JavaScript Validation) --}}
          <div id="clientValidationAlert" class="alert alert-danger d-none mt-2" role="alert"></div>

          {{-- زر إتمام الدفع --}}
          <button type="button" id="payTriggerBtn" class="btn w-100 py-3 text-white fw-semibold mt-2" style="background:#583522">{{ app()->isLocale('ar') ? 'ادفع وأكمل الحجز' : 'Pay and finish booking' }} · {{ number_format($amount,2) }} SAR</button>
        </div>

        {{-- الفورم المخفي الفعلي: يتم تعبئته بالبيانات الصحيحة وإرساله إلى السيرفر بعد نجاح التحقق في JavaScript --}}
        <form method="post" action="{{ route('checkout.complete') }}" id="paymentForm" class="d-none">
          @csrf
          <input type="hidden" name="booking_id" value="{{ $checkout['booking_id'] }}">
          <input type="hidden" id="h_payment_method" name="payment_method" value="card">
          <input type="hidden" id="h_cardholder_name" name="cardholder_name" value="">
          <input type="hidden" id="h_card_number" name="card_number" value="">
          <input type="hidden" id="h_expiry_month" name="expiry_month" value="">
          <input type="hidden" id="h_expiry_year" name="expiry_year" value="">
          <input type="hidden" id="h_cvv" name="cvv" value="">
        </form>

        {{-- فورم إلغاء الحجز: يحرر الموعد المحجوز ويعيده متاحاً في سيرفس الحجوزات --}}
        <form method="post" action="{{ route('checkout.cancel') }}" class="mt-2">
          @csrf
          <button type="submit" class="btn btn-outline-secondary w-100">{{ app()->isLocale('ar') ? 'إلغاء الحجز وإتاحة الموعد مجددًا' : 'Cancel booking & release time slot' }}</button>
        </form>
      </section>
    </div>

    {{-- العمود الأيمن (5 أعمدة): بطاقة ملخص الحجز وصورة الباقة المختارة --}}
    <div class="col-lg-5" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
      <aside class="h-100 overflow-hidden" style="background:#fffcf8;border:1px solid #dfd0bf;box-shadow:5px 5px 0 #c9def6">
        <img src="{{ $packageImage }}" alt="{{ $checkout['package_name'] ?? (app()->isLocale('ar') ? 'صورة جلسة تصوير' : 'Photography session') }}" class="w-100" style="height:330px;object-fit:cover" onerror="this.onerror=null;this.src='{{ rtrim((string) config('services.booking_service.url'), '/') }}/images/packages/portrait-1.jpg';">
        <div class="p-4 p-md-5">
          <div class="small text-uppercase fw-bold mb-2" style="letter-spacing:1.5px;color:#856d5c">{{ app()->isLocale('ar') ? 'تفاصيل الحجز' : 'BOOKING SUMMARY' }}</div>
          <h2 class="h2 mb-4" style="font-family:'Playfair Display',serif;color:#583522">{{ $checkout['package_name'] }}</h2>
          <div class="d-flex justify-content-between gap-3 py-2 border-bottom"><span class="text-secondary">{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}</span><strong>{{ $checkout['photographer_name'] ?: (app()->isLocale('ar') ? 'سيتم التأكيد' : 'To be confirmed') }}</strong></div>
          <div class="d-flex justify-content-between gap-3 py-2 border-bottom"><span class="text-secondary">{{ app()->isLocale('ar') ? 'الموعد' : 'Date & time' }}</span><strong class="text-end">{{ \Illuminate\Support\Carbon::parse($checkout['starts_at'])->timezone('Asia/Riyadh')->format('D, M j, Y · g:i A') }} – {{ \Illuminate\Support\Carbon::parse($checkout['ends_at'])->timezone('Asia/Riyadh')->format('g:i A') }}<small class="d-block text-secondary fw-normal">{{ app()->isLocale('ar') ? $checkout['duration_hours'] . ' ساعات' : $checkout['duration_hours'] . ' hours' }} · Asia/Riyadh</small></strong></div>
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
  // جلب عناصر الصفحة التفاعلية للتحكم بها عبر JavaScript
  const method = document.getElementById('method_select');
  const cardFields = document.getElementById('cardFields');
  const holderInput = document.getElementById('field_a');
  const panInput = document.getElementById('field_b');
  const monthInput = document.getElementById('field_c');
  const yearInput = document.getElementById('field_d');
  const cvvInput = document.getElementById('field_e');
  const digitCount = document.getElementById('cardDigitCount');
  const alertBox = document.getElementById('clientValidationAlert');
  const payBtn = document.getElementById('payTriggerBtn');
  const form = document.getElementById('paymentForm');

  if (!method || !cardFields || !form || !payBtn) return;

  // دالة لإظهار رسالة خطأ للمستخدم
  const showError = (msg) => {
    if (!alertBox) return;
    alertBox.textContent = msg;
    alertBox.classList.remove('d-none');
  };

  // دالة لإخفاء رسالة الخطأ
  const clearError = () => {
    if (!alertBox) return;
    alertBox.textContent = '';
    alertBox.classList.add('d-none');
  };

  // إظهار أو إخفاء حقول البطاقة بناءً على طريقة الدفع المختارة
  const syncCardFields = () => {
    cardFields.hidden = method.value !== 'card';
    clearError();
  };

  // خوارزمية Luhn العالمية: تتحقق حسابياً من صحة رقم البطاقة البنكية قبل إرسالها
  const luhnValid = (digits) => {
    let sum = 0;
    let dbl = false;
    for (let i = digits.length - 1; i >= 0; i--) {
      let d = Number(digits[i]);
      if (dbl) {
        d *= 2;
        if (d > 9) d -= 9;
      }
      sum += d;
      dbl = !dbl;
    }
    return sum % 10 === 0;
  };

  // تنسيق رقم البطاقة تلقائياً أثناء الكتابة (مسافة كل 4 أرقام، و15 رقم لبطاقة Amex)
  const formatCardNumber = () => {
    let digits = panInput.value.replace(/\D+/g, '');
    const isAmex = /^3[47]/.test(digits);
    const maxDigits = isAmex ? 15 : 16;
    digits = digits.slice(0, maxDigits);

    if (isAmex) {
      panInput.value = [digits.slice(0, 4), digits.slice(4, 10), digits.slice(10, 15)].filter(Boolean).join(' ');
    } else {
      panInput.value = (digits.match(/.{1,4}/g) || []).join(' ');
    }

    if (digitCount) {
      digitCount.textContent = `${digits.length} / ${maxDigits}`;
    }
  };

  // مراقبة الكتابة في حقل رقم البطاقة لتنسيقه وتحديث العدّاد
  panInput.addEventListener('input', () => {
    clearError();
    formatCardNumber();
  });
  formatCardNumber();

  // منع إدخال أي أحرف غير رقمية في حقل CVV وتحديد الحد الأقصى بـ 4 أرقام
  cvvInput.addEventListener('input', () => {
    clearError();
    cvvInput.value = cvvInput.value.replace(/\D+/g, '').slice(0, 4);
  });

  method.addEventListener('change', syncCardFields);
  syncCardFields();

  // عند الضغط على زر "ادفع وأكمل الحجز": التحقق من جميع الحقول ثم نقلها للفورم المخفي وإرساله
  payBtn.addEventListener('click', () => {
    clearError();
    const chosenMethod = method.value;
    document.getElementById('h_payment_method').value = chosenMethod;

    if (chosenMethod === 'card') {
      const holder = holderInput.value.trim();
      const digits = panInput.value.replace(/\D+/g, '');
      const expectedDigits = /^3[47]/.test(digits) ? 15 : 16;
      const month = monthInput.value;
      const year = yearInput.value;
      const cvv = cvvInput.value.trim();

      if (holder.length < 2) {
        showError(@json(app()->isLocale('ar') ? 'يرجى إدخال الاسم على البطاقة.' : 'Please enter the name on the card.'));
        holderInput.focus();
        return;
      }
      if (digits.length !== expectedDigits || !luhnValid(digits)) {
        showError(@json(app()->isLocale('ar') ? 'يرجى إدخال رقم بطاقة صحيح.' : 'Please enter a valid card number.'));
        panInput.focus();
        return;
      }
      if (!month || !year) {
        showError(@json(app()->isLocale('ar') ? 'يرجى اختيار شهر وسنة الانتهاء.' : 'Please select both expiry month and year.'));
        (!month ? monthInput : yearInput).focus();
        return;
      }
      if (!/^[0-9]{3,4}$/.test(cvv)) {
        showError(@json(app()->isLocale('ar') ? 'يرجى إدخال رمز CVV صحيح (3 أو 4 أرقام).' : 'Please enter a valid 3 or 4-digit CVV.'));
        cvvInput.focus();
        return;
      }

      // نسخ البيانات المدققة إلى الحقول المخفية في الفورم الرئيسي
      document.getElementById('h_cardholder_name').value = holder;
      document.getElementById('h_card_number').value = digits;
      document.getElementById('h_expiry_month').value = month;
      document.getElementById('h_expiry_year').value = year;
      document.getElementById('h_cvv').value = cvv;
    }

    form.submit();
  });
})();
</script>
@endsection