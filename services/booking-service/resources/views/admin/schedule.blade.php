@extends('layouts.app')
@section('title', __('Schedule'))
@section('content')
@php($role = session('user.role'))
<div class="mb-4">
  <div class="eyebrow mb-2">{{ $role === 'admin' ? __('Admin') : __('Photographer') }}</div>
  <h1 style="font-size:40px">{{ __('Schedule') }}</h1>
</div>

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
        <td>{{ $s['date'] }}</td>
        <td>{{ substr($s['start_time'], 0, 5) }} – {{ substr($s['end_time'], 0, 5) }}</td>
        <td>{{ $s['photographer_name'] ?? (__('Photographer') . ' #' . $s['photographer_id']) }}</td>
        <td><span class="badge rounded-0 bg-{{ $s['is_booked'] ? 'primary' : 'success' }}">{{ $s['is_booked'] ? __('Booked') : __('Available') }}</span></td>
        <td class="text-end">
          @unless($s['is_booked'])
            <form method="POST" action="{{ url('/schedule/' . $s['id'] . '/delete') }}" onsubmit="return confirm('{{ __('Delete this time?') }}')">@csrf
              <button class="btn btn-outline-danger btn-sm rounded-0">{{ __('Delete') }}</button>
            </form>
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
