@extends('layouts.app')
@section('title', __('Schedule'))
@section('content')
<style>
  .availability-entry { border:1px solid #e3d5c7; background:linear-gradient(135deg,#fffcf8,#f6f0e8); }
  .availability-entry .time-field { background:#fff; border:1px solid #d8c8b8; padding:12px 14px; }
  .availability-entry .time-field:focus { border-color:#816451; box-shadow:0 0 0 .18rem rgba(88,53,34,.12); }
  .availability-window { display:grid; grid-template-columns:1fr auto 1fr; align-items:end; gap:10px; }
  .availability-window-separator { padding-bottom:12px; color:#927460; font-weight:700; }
  @media(max-width:575px){.availability-window{gap:6px}.availability-window-separator{padding-bottom:12px}}
</style>
@php($role = session('user.role'))
@if($role === 'photographer')
  <a class="btn btn-line mb-3" href="{{ rtrim(config('services.profiles_reviews.url'), '/') . '/my-profile' }}">{{ app()->isLocale('ar') ? '→ الرجوع إلى الملف الشخصي' : '← Back to Profile' }}</a>
@else
  <a class="btn btn-line mb-3" href="{{ route('admin.bookings') }}">{{ app()->isLocale('ar') ? '→ الرجوع إلى الحجوزات' : '← Back to Bookings' }}</a>
@endif
<div class="mb-4">
  <div class="eyebrow mb-2">{{ $role === 'admin' ? __('Admin') : __('Photographer') }}</div>
  <h1 style="font-size:40px">{{ __('Schedule') }}</h1>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif

<form method="POST" action="{{ url('/schedule') }}" class="studio-card availability-entry availability-form p-4 p-lg-5 mb-4">
  @csrf
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
    <div><div class="eyebrow mb-2">{{ app()->isLocale('ar') ? 'إتاحة المصور' : 'PHOTOGRAPHER AVAILABILITY' }}</div><h3 class="mb-1" style="font-size:22px">{{ __('Add an available time') }}</h3>
      <p class="text-muted mb-0 small">{{ app()->isLocale('ar') ? 'اختاري مدة الجلسة ووقت بدايتها؛ سيحسب النظام وقت النهاية تلقائيًا. أضيفي كل موعد متاح بشكل مستقل.' : 'Choose a session length and its start time; the end time is calculated automatically. Add each available session separately.' }}</p>
    </div>
    <span class="badge rounded-pill text-bg-light border px-3 py-2">{{ app()->isLocale('ar') ? '08:00 صباحًا – 22:00 مساءً' : '08:00 AM – 10:00 PM' }}</span>
  </div>
  <div class="row g-3">
    @if($role === 'admin')
      <div class="col-md-3">
        <label class="form-label">{{ __('Photographer') }}</label>
        <select class="form-select" name="photographer_id" required>
          <option value="">—</option>
          @foreach($photographers as $ph)<option value="{{ $ph['id'] }}">{{ $ph['name'] }} (#{{ $ph['id'] }})</option>@endforeach
        </select>
      </div>
    @endif
    <div class="col-md-2"><label class="form-label fw-semibold" for="availability-duration">{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session length' }}</label><select id="availability-duration" class="form-select time-field duration-picker" name="duration_hours" required><option value="">—</option>@foreach([2,4,6] as $hours)<option value="{{ $hours }}">{{ $hours }} {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label fw-semibold" for="availability-date">{{ __('Date') }}</label><input id="availability-date" class="form-control time-field" type="date" name="date" min="{{ now()->toDateString() }}" required></div>
    <div class="col-md-3"><label class="form-label fw-semibold" for="availability-start">{{ app()->isLocale('ar') ? 'وقت البداية' : 'Start time' }}</label><input id="availability-start" class="form-control time-field start-picker" type="time" name="start_time" min="08:00" max="20:00" step="3600" required><div class="form-text">{{ app()->isLocale('ar') ? 'النهاية تلقائيًا: ' : 'End time: ' }}<strong class="end-preview">—</strong></div></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn btn-studio w-100 py-3" type="submit">{{ app()->isLocale('ar') ? 'إضافة الفترة' : 'Add availability' }} <span aria-hidden="true">＋</span></button></div>
  </div>
</form>

<div class="studio-card p-3 table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Time') }}</th><th>{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session length' }}</th><th>{{ __('Photographer') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($slots as $s)
      <tr>
        @php($startsAt = \Illuminate\Support\Carbon::parse($s['starts_at']))
        @php($endsAt = \Illuminate\Support\Carbon::parse($s['ends_at']))
        <td>{{ $startsAt->format('Y-m-d') }}</td>
        <td>{{ $startsAt->format('H:i') }} – {{ $endsAt->format('H:i') }}</td>
        <td>{{ $s['duration_hours'] ? $s['duration_hours'] . ' ' . (app()->isLocale('ar') ? 'ساعات' : 'hours') : (app()->isLocale('ar') ? 'كل المدد' : 'Any duration') }}</td>
        <td>{{ $s['photographer_name'] ?? (__('Photographer') . ' #' . $s['photographer_id']) }}</td>
        <td><span class="badge rounded-0 bg-{{ $s['is_booked'] ? 'primary' : 'success' }}">{{ $s['is_booked'] ? __('Booked') : __('Available') }}</span></td>
        <td class="text-end">
          @unless($s['is_booked'])
            <details class="mb-2">
              <summary class="btn btn-line btn-sm">{{ __('Edit') }}</summary>
              <form method="POST" action="{{ route('schedule.update', $s['id']) }}" class="studio-card availability-form p-3 mt-2 text-start" style="min-width:270px">
                @csrf @method('PUT')
                @if($role === 'admin')
                  <label class="form-label">{{ __('Photographer') }}</label>
                  <select class="form-select mb-2" name="photographer_id" required>
                    @foreach($photographers as $ph)<option value="{{ $ph['id'] }}" @selected((int) $s['photographer_id'] === (int) $ph['id'])>{{ $ph['name'] }} (#{{ $ph['id'] }})</option>@endforeach
                  </select>
                @endif
                <label class="form-label">{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session length' }}</label><select class="form-select mb-2 duration-picker" name="duration_hours" required><option value="" disabled @selected(!$s['duration_hours'])>—</option>@foreach([2,4,6] as $hours)<option value="{{ $hours }}" @selected((int) ($s['duration_hours'] ?? 0) === $hours)>{{ $hours }} {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</option>@endforeach</select>
                <label class="form-label">{{ __('Date') }}</label><input class="form-control mb-2" type="date" name="date" value="{{ $startsAt->format('Y-m-d') }}" min="{{ now()->toDateString() }}" required>
                <label class="form-label">{{ app()->isLocale('ar') ? 'وقت البداية' : 'Start time' }}</label><input class="form-control mb-2 start-picker" type="time" name="start_time" min="08:00" max="20:00" step="3600" value="{{ $startsAt->format('H:i') }}" required>
                <div class="small text-muted mb-2">{{ app()->isLocale('ar') ? 'وقت النهاية تلقائيًا: ' : 'End time: ' }}<strong class="end-preview">{{ $endsAt->format('H:i') }}</strong></div>
                <button class="btn btn-studio btn-sm" type="submit">{{ __('Save changes') }}</button>
              </form>
            </details>
            <form method="POST" action="{{ route('schedule.destroy', $s['id']) }}" onsubmit="return confirm('{{ __('Delete this time?') }}')">@csrf
              <button class="btn btn-outline-danger btn-sm rounded-0">{{ __('Delete') }}</button>
            </form>
          @else
            <span class="text-muted small">{{ __('Booked slots are locked.') }}</span>
          @endunless
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No times added yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<script>
(() => {
  document.querySelectorAll('.availability-form').forEach(form => {
    const duration = form.querySelector('.duration-picker');
    const start = form.querySelector('.start-picker');
    const endPreview = form.querySelector('.end-preview');
    const updatePreview = () => {
      const hours = Number(duration.value || 2);
      const maxStart = 22 - hours;
      start.max = `${String(maxStart).padStart(2, '0')}:00`;
      if (!start.value) { endPreview.textContent = '—'; return; }
      const [h, m] = start.value.split(':').map(Number);
      const end = h * 60 + m + hours * 60;
      endPreview.textContent = `${String(Math.floor(end / 60)).padStart(2, '0')}:${String(end % 60).padStart(2, '0')}`;
    };
    duration.addEventListener('change', updatePreview);
    start.addEventListener('input', updatePreview);
    updatePreview();
  });
})();
</script>
@endsection
