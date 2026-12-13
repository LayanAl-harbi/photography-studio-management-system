{{-- يرث القالب الأساسي للصفحة layouts/app.blade.php --}}
@extends('layouts.app')


{{-- تحديد عنوان الصفحة في المتصفح حسب اللغة (عربي أو إنجليزي) --}}
@section('title', app()->isLocale('ar') ? 'سلة الحجز — Atelier Frame' : 'Session cart — Atelier Frame')


@section('content')

{{-- ترويسة الصفحة: توضح الخطوة الأولى (مراجعة تفاصيل الحجز قبل الدفع) --}}
<header class="border-bottom px-4 px-md-5 py-4" style="background:#fffcf8;border-color:#dfd0bf!important">
  <div class="container-fluid px-0">
    <div class="text-uppercase fw-bold small mb-1" style="letter-spacing:2px;color:#856d5c">
      {{ app()->isLocale('ar') ? 'الخطوة الأولى · سلة الحجز' : 'STEP 1 · YOUR SESSION CART' }}
    </div>

    <h1 class="display-5 mb-0" style="font-family:'Playfair Display',serif;color:#583522">
      {{ app()->isLocale('ar') ? 'راجعي حجزك' : 'Review your booking' }}
    </h1>

    <p class="small mb-0 mt-2" style="color:#6e5b4f">
      {{ app()->isLocale('ar') ? 'تأكدي من تفاصيل الباقة قبل الانتقال إلى الدفع.' : 'Check your package details before moving to payment.' }}
    </p>
  </div>
</header>


<main class="container py-5">

  {{-- التحقق من وجود حجز نشط في السلة؛ وإلا عرض رسالة توجيه للعودة إلى الباقات --}}
  @if(!is_array($checkout) || empty($checkout['booking_id']))
    <section class="p-4 p-md-5 text-center" style="background:#fffcf8;border:1px solid #dfd0bf">
      <h2 class="h3" style="font-family:'Playfair Display',serif;color:#583522">
        {{ app()->isLocale('ar') ? 'لا يوجد حجز لمراجعته' : 'There is no booking to review' }}
      </h2>

      <p class="text-secondary">
        {{ app()->isLocale('ar') ? 'اختاري باقة وموعدًا متاحًا أولًا.' : 'Choose a package and an available time first.' }}
      </p>

      <a class="btn rounded-pill px-4 py-2 text-white" style="background:#583522" href="{{ rtrim((string) config('services.booking_service.url'), '/') }}/packages">
        {{ app()->isLocale('ar') ? 'العودة إلى الباقات' : 'Back to packages' }}
      </a>
    </section>

  @else

    {{-- تجهيز قيمة المبلغ الإجمالي وتحديد صورة بديلة افتراضية إذا لم يتوفر رابط صورة الباقة --}}
    @php
      $amount = (float)($checkout['amount'] ?? 0);
      $packageImage = $checkout['package_image_url'] ?? '';
      if (!is_string($packageImage) || !preg_match('~^https?://~i', $packageImage)) {
          $packageImage = rtrim((string) config('services.booking_service.url'), '/') . '/images/packages/portrait-1.jpg';
      }
    @endphp


    <div class="row g-4 align-items-stretch">

      {{-- العمود الأيسر: عرض تفاصيل الباقة المختارة، المصور، الموعد بتوقيت الرياض، وصورة الباقة --}}
      <div class="col-lg-8">
        <section class="h-100 p-4 p-md-5" style="background:#fffcf8;border:1px solid #dfd0bf;box-shadow:5px 5px 0 #c9def6">
          <div class="mb-4">
            <div class="small text-uppercase fw-bold mb-2" style="letter-spacing:1.5px;color:#856d5c">
              {{ app()->isLocale('ar') ? 'الباقة المختارة' : 'SELECTED PACKAGE' }}
            </div>

            <h2 class="h2 mb-0" style="font-family:'Playfair Display',serif;color:#583522">
              {{ $checkout['package_name'] ?? '' }}
            </h2>
          </div>

          <div class="row g-4 align-items-center">
            <div class="col-md-7">
              <dl class="mb-0">
                <dt class="small text-secondary fw-normal">
                  {{ app()->isLocale('ar') ? 'المصور' : 'PHOTOGRAPHER' }}
                </dt>
                <dd class="fw-semibold mb-3">
                  {{ $checkout['photographer_name'] ?: (app()->isLocale('ar') ? 'سيتم التأكيد' : 'To be confirmed') }}
                </dd>

                <dt class="small text-secondary fw-normal">
                  {{ app()->isLocale('ar') ? 'الموعد' : 'SESSION TIME' }}
                </dt>
                <dd class="fw-semibold mb-3">
                  {{ \Illuminate\Support\Carbon::parse($checkout['starts_at'])->timezone('Asia/Riyadh')->format('D, M j, Y · g:i A') }} – {{ \Illuminate\Support\Carbon::parse($checkout['ends_at'])->timezone('Asia/Riyadh')->format('g:i A') }}
                  <small class="text-secondary">
                    {{ app()->isLocale('ar') ? $checkout['duration_hours'] . ' ساعات' : $checkout['duration_hours'] . ' hours' }} · Asia/Riyadh
                  </small>
                </dd>

                <dt class="small text-secondary fw-normal">
                  {{ app()->isLocale('ar') ? 'العميل' : 'CLIENT' }}
                </dt>
                <dd class="fw-semibold mb-3">
                  {{ $client['name'] ?? '' }}
                </dd>

                <dt class="small text-secondary fw-normal">
                  {{ app()->isLocale('ar') ? 'حالة الحجز' : 'BOOKING STATUS' }}
                </dt>
                <dd class="mb-0">
                  <span class="badge rounded-pill text-bg-warning">
                    {{ ucfirst($checkout['booking_status'] ?? 'pending') }}
                  </span>
                </dd>
              </dl>
            </div>

            <div class="col-md-5">
              <img src="{{ $packageImage }}" alt="{{ $checkout['package_name'] ?? (app()->isLocale('ar') ? 'صورة جلسة تصوير' : 'Photography session') }}" class="w-100 rounded-2" style="height:260px;object-fit:cover" onerror="this.onerror=null;this.src='{{ rtrim((string) config('services.booking_service.url'), '/') }}/images/packages/portrait-1.jpg';">
            </div>
          </div>
        </section>
      </div>


      {{-- العمود الأيمن: ملخص الطلب والسعر الإجمالي مع زر الانتقال للدفع أو إلغاء الحجز --}}
      <div class="col-lg-4">
        <aside class="p-4 h-100 d-flex flex-column" style="background:#f0e5d7;border:2px solid #583522;box-shadow:5px 5px 0 #583522">
          <div class="small text-uppercase fw-bold mb-3" style="letter-spacing:1.5px;color:#856d5c">
            {{ app()->isLocale('ar') ? 'ملخص الطلب' : 'ORDER SUMMARY' }}
          </div>

          <div class="d-flex justify-content-between gap-3 mb-3">
            <span>{{ $checkout['package_name'] }}</span>
            <strong>{{ number_format($amount, 2) }} SAR</strong>
          </div>

          <hr style="border-color:#c9b8a7">

          <div class="d-flex justify-content-between fs-5 mb-4">
            <strong>{{ app()->isLocale('ar') ? 'الإجمالي' : 'Total' }}</strong>
            <strong style="color:#583522">{{ number_format($amount, 2) }} SAR</strong>
          </div>

          <a href="{{ route('payment') }}" class="btn mt-auto py-3 text-white fw-semibold" style="background:#583522">
            {{ app()->isLocale('ar') ? 'انتقلي للدفع' : 'Go to Payment' }} →
          </a>

          <form method="post" action="{{ route('checkout.cancel') }}" class="mt-2">
            @csrf
            <button type="submit" class="btn btn-outline-dark w-100">
              {{ app()->isLocale('ar') ? 'إلغاء وإتاحة الموعد' : 'Cancel & release slot' }}
            </button>
          </form>

          <p class="small text-secondary mb-0 mt-3">
            {{ app()->isLocale('ar') ? 'لن يتم تسجيل الدفع حتى تأكيده في الخطوة التالية.' : 'Payment is recorded only after confirmation on the next step.' }}
          </p>
        </aside>
      </div>

    </div>

  @endif

</main>

@endsection