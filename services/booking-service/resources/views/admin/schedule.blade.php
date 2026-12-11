@extends('layouts.app')
@section('title', __('Schedule'))
@section('content')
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

<form method="POST" action="{{ url('/schedule') }}" class="studio-card p-4 mb-4">
  @csrf
  <h3 class="mb-3" style="font-size:20px">{{ __('Add an available time') }}</h3>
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
    <div class="col-md-3"><label class="form-label">{{ __('Date') }}</label><input class="form-control" type="date" name="date" min="{{ now()->toDateString() }}" required></div>
    <div class="col-md-2"><label class="form-label">{{ __('Start') }}</label><input class="form-control" type="time" name="start_time" required></div>
    <div class="col-md-2"><label class="form-label">{{ __('End') }}</label><input class="form-control" type="time" name="end_time" required></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-studio w-100" type="submit">{{ __('Add') }}</button></div>
  </div>
</form>

<div class="studio-card p-3 table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Time') }}</th><th>{{ __('Photographer') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($slots as $s)
      <tr>
        @php($startsAt = \Illuminate\Support\Carbon::parse($s['starts_at']))
        @php($endsAt = \Illuminate\Support\Carbon::parse($s['ends_at']))
        <td>{{ $startsAt->format('Y-m-d') }}</td>
        <td>{{ $startsAt->format('H:i') }} – {{ $endsAt->format('H:i') }}</td>
        <td>{{ $s['photographer_name'] ?? (__('Photographer') . ' #' . $s['photographer_id']) }}</td>
        <td><span class="badge rounded-0 bg-{{ $s['is_booked'] ? 'primary' : 'success' }}">{{ $s['is_booked'] ? __('Booked') : __('Available') }}</span></td>
        <td class="text-end">
          @unless($s['is_booked'])
            <details class="mb-2">
              <summary class="btn btn-line btn-sm">{{ __('Edit') }}</summary>
              <form method="POST" action="{{ route('schedule.update', $s['id']) }}" class="studio-card p-3 mt-2 text-start" style="min-width:270px">
                @csrf @method('PUT')
                @if($role === 'admin')
                  <label class="form-label">{{ __('Photographer') }}</label>
                  <select class="form-select mb-2" name="photographer_id" required>
                    @foreach($photographers as $ph)<option value="{{ $ph['id'] }}" @selected((int) $s['photographer_id'] === (int) $ph['id'])>{{ $ph['name'] }} (#{{ $ph['id'] }})</option>@endforeach
                  </select>
                @endif
                <label class="form-label">{{ __('Date') }}</label><input class="form-control mb-2" type="date" name="date" value="{{ $startsAt->format('Y-m-d') }}" min="{{ now()->toDateString() }}" required>
                <label class="form-label">{{ __('Start') }}</label><input class="form-control mb-2" type="time" name="start_time" value="{{ $startsAt->format('H:i') }}" required>
                <label class="form-label">{{ __('End') }}</label><input class="form-control mb-2" type="time" name="end_time" value="{{ $endsAt->format('H:i') }}" required>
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
      <tr><td colspan="5" class="text-center text-muted py-4">{{ __('No times added yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
