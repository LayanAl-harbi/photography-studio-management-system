@extends('layouts.app')
@section('title', __('Manage bookings'))
@section('content')
<div class="mb-4">
  <div class="eyebrow mb-2">{{ __('Admin') }}</div>
  <h1 style="font-size:40px">{{ __('Manage bookings') }}</h1>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif

<form method="GET" action="{{ route('admin.bookings') }}" class="studio-card p-3 mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label" for="status">{{ __('Status') }}</label>
      <select class="form-select" id="status" name="status">
        <option value="">{{ __('All statuses') }}</option>
        @foreach(['pending', 'confirmed', 'completed', 'cancelled', 'failed'] as $status)
          <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __(ucfirst($status)) }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label" for="q">{{ __('Booking, client or photographer ID') }}</label>
      <input class="form-control" id="q" name="q" inputmode="numeric" value="{{ $filters['q'] ?? '' }}">
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button class="btn btn-studio flex-fill" type="submit">{{ __('Filter') }}</button>
      <a class="btn btn-line" href="{{ route('admin.bookings') }}">{{ __('Clear') }}</a>
    </div>
  </div>
</form>

<div class="studio-card p-3 table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Booking') }}</th><th>{{ __('Package') }}</th><th>{{ __('Session') }}</th><th>{{ __('Client') }}</th><th>{{ __('Photographer') }}</th><th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th></tr></thead>
    <tbody>
    @forelse($bookings as $booking)
      @php($startsAt = $booking->starts_at ?? $booking->availability?->starts_at)
      @php($endsAt = $booking->ends_at ?? $booking->availability?->ends_at)
      <tr>
        <td>#{{ $booking->id }}</td>
        <td>{{ $booking->package?->name ?? __('Package unavailable') }}</td>
        <td>{{ $startsAt?->format('Y-m-d H:i') }}@if($endsAt) – {{ $endsAt->format('H:i') }}@endif</td>
        <td>#{{ $booking->client_id }}</td>
        <td>{{ $photographerNames[$booking->photographer_id] ?? $booking->availability?->photographer_name ?? ('#' . $booking->photographer_id) }}</td>
        <td><span class="badge bg-secondary">{{ __(ucfirst($booking->status)) }}</span></td>
        <td>
          <details>
            <summary class="btn btn-line btn-sm">{{ __('Details and actions') }}</summary>
            <div class="studio-card p-3 mt-2" style="min-width:260px">
              <dl class="row small mb-3">
                <dt class="col-5">{{ __('Booking ID') }}</dt><dd class="col-7">{{ $booking->id }}</dd>
                <dt class="col-5">{{ __('Photographer') }}</dt><dd class="col-7">{{ $photographerNames[$booking->photographer_id] ?? $booking->availability?->photographer_name ?? ('#' . $booking->photographer_id) }}</dd>
                <dt class="col-5">{{ __('Package price') }}</dt><dd class="col-7">{{ $booking->package ? number_format((float) $booking->package->price, 2) . ' ' . __('SAR') : '—' }}</dd>
                <dt class="col-5">{{ __('Duration') }}</dt><dd class="col-7">{{ $booking->duration_hours ? $booking->duration_hours . ' ' . (app()->isLocale('ar') ? 'ساعات' : 'hours') : (int) (($booking->package?->duration ?? 0) / 60) . ' ' . (app()->isLocale('ar') ? 'ساعات' : 'hours') }}</dd>
                <dt class="col-5">{{ __('Created') }}</dt><dd class="col-7">{{ $booking->created_at?->format('Y-m-d H:i') }}</dd>
              </dl>
              @if($booking->status === 'pending')
                @foreach(['confirmed' => __('Confirm'), 'cancelled' => __('Cancel')] as $next => $label)
                  <form method="POST" action="{{ route('admin.bookings.status', $booking->id) }}" class="d-inline">@csrf
                    <input type="hidden" name="status" value="{{ $next }}">
                    <button class="btn {{ $next === 'cancelled' ? 'btn-outline-danger' : 'btn-studio' }} btn-sm" type="submit">{{ $label }}</button>
                  </form>
                @endforeach
              @elseif($booking->status === 'confirmed')
                @foreach(['completed' => __('Mark complete'), 'cancelled' => __('Cancel')] as $next => $label)
                  <form method="POST" action="{{ route('admin.bookings.status', $booking->id) }}" class="d-inline">@csrf
                    <input type="hidden" name="status" value="{{ $next }}">
                    <button class="btn {{ $next === 'cancelled' ? 'btn-outline-danger' : 'btn-studio' }} btn-sm" type="submit">{{ $label }}</button>
                  </form>
                @endforeach
              @else
                <span class="text-muted">{{ __('No further status changes are available.') }}</span>
              @endif
            </div>
          </details>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No bookings match these filters.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<div class="mt-3">{{ $bookings->links() }}</div>
@endsection
