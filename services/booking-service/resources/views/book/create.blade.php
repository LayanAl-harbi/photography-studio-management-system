@extends('layouts.app')
@section('title', __('Book a session'))
@section('content')
<div class="mb-4">
  <div class="eyebrow mb-2">{{ __('New booking') }}</div>
  <h1 style="font-size:40px">{{ __('Book a session') }}</h1>
</div>

<form method="GET" action="{{ url('/book') }}" class="studio-card p-4 mb-4">
  <div class="row g-3 align-items-end">
    <div class="col-md-5">
      <label class="form-label fw-semibold">{{ __('Package') }}</label>
      <select name="package" class="form-select" onchange="this.form.submit()">
        @foreach($packages as $p)
          <option value="{{ $p->id }}" @selected($selected && $selected->id === $p->id)>{{ $p->name }} — {{ number_format($p->price, 2) }} {{ __('SAR') }} ({{ (int) ($p->duration / 60) }} {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }})</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label fw-semibold">{{ __('Photographer') }}</label>
      <select name="photographer_id" class="form-select" onchange="this.form.submit()">
        <option value="">{{ __('Any photographer') }}</option>
        @foreach($photographers as $ph)
          <option value="{{ $ph->photographer_id }}" @selected((string) $photographerId === (string) $ph->photographer_id)>{{ $ph->photographer_name ?: __('Photographer') . ' #' . $ph->photographer_id }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-line w-100 py-2" type="submit">{{ __('Refresh') }}</button></div>
  </div>
</form>

<form method="POST" action="{{ url('/book') }}">
  @csrf
  <input type="hidden" name="package_id" value="{{ $selected?->id }}">

  @if(session('user.role') === 'admin')
    <div class="studio-card p-4 mb-4">
      <label class="form-label fw-semibold">{{ __('Client ID') }}</label>
      <input class="form-control" type="number" min="1" name="client_id" value="{{ old('client_id') }}" required>
    </div>
  @endif

  @forelse($slotsByDate as $date => $slots)
    <div class="studio-card p-4 mb-3">
      <h3 class="mb-3" style="font-size:20px">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, j F Y') }}</h3>
      <div class="d-flex flex-wrap gap-2">
        @foreach($slots as $s)
          <label class="slot">
            <input type="radio" name="availability_id" value="{{ $s->id }}" required>
            <span>{{ substr($s->start_time, 0, 5) }} – {{ substr($s->end_time, 0, 5) }} · {{ $s->photographer_name ?: __('Photographer') . ' #' . $s->photographer_id }}</span>
          </label>
        @endforeach
      </div>
    </div>
  @empty
    <div class="studio-card p-5 text-center text-muted">{{ __('No available times for this selection.') }}</div>
  @endforelse

  @if($slotsByDate->isNotEmpty() && $selected)
    <button class="btn btn-studio mt-2" type="submit">{{ __('Confirm booking') }}</button>
  @endif
</form>
@endsection
