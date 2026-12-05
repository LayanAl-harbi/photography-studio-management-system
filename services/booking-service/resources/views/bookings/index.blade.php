@extends('layouts.app')
@section('title', __('Bookings'))
@section('content')
@php($role = session('user.role'))
@php($badge = ['pending' => 'warning text-dark', 'confirmed' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary'])
<div class="mb-4">
  <div class="eyebrow mb-2">{{ $role === 'client' ? __('Your sessions') : ($role === 'photographer' ? __('Assigned sessions') : __('All sessions')) }}</div>
  <h1 style="font-size:40px">{{ $role === 'client' ? __('My bookings') : __('Bookings') }}</h1>
</div>

<div class="studio-card p-3 table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr>
      <th>#</th><th>{{ __('Package') }}</th><th>{{ __('Date') }}</th><th>{{ __('Time') }}</th><th>{{ __('Photographer') }}</th>
      @if($role !== 'client')<th>{{ __('Client ID') }}</th>@endif
      <th>{{ __('Status') }}</th><th></th>
    </tr></thead>
    <tbody>
    @forelse($bookings as $b)
      <tr>
        <td>{{ $b['id'] }}</td>
        <td>{{ $b['package']['name'] ?? '—' }}</td>
        <td>{{ $b['date'] }}</td>
        <td>{{ $b['start_time'] }} – {{ $b['end_time'] }}</td>
        <td>{{ $b['photographer_name'] ?: __('Photographer') . ' #' . $b['photographer_id'] }}</td>
        @if($role !== 'client')<td>{{ $b['client_id'] }}</td>@endif
        <td><span class="badge bg-{{ $badge[$b['status']] ?? 'secondary' }} rounded-0">{{ __(ucfirst($b['status'])) }}</span></td>
        <td class="text-end">
          <div class="d-flex gap-1 justify-content-end flex-wrap">
            @if(in_array($role, ['photographer','admin']) && $b['status'] === 'pending')
              <form method="POST" action="{{ url('/bookings/' . $b['id'] . '/status') }}">@csrf<input type="hidden" name="status" value="confirmed"><button class="btn btn-line btn-sm">{{ __('Confirm') }}</button></form>
            @endif
            @if(in_array($role, ['photographer','admin']) && $b['status'] === 'confirmed')
              <form method="POST" action="{{ url('/bookings/' . $b['id'] . '/status') }}">@csrf<input type="hidden" name="status" value="completed"><button class="btn btn-line btn-sm">{{ __('Mark completed') }}</button></form>
            @endif
            @if(in_array($role, ['client','admin']) && in_array($b['status'], ['pending','confirmed']))
              <form method="POST" action="{{ url('/bookings/' . $b['id'] . '/cancel') }}" onsubmit="return confirm('{{ __('Cancel this booking?') }}')">@csrf<button class="btn btn-outline-danger btn-sm rounded-0">{{ __('Cancel') }}</button></form>
            @endif
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="8" class="text-center text-muted py-4">{{ __('No bookings yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
