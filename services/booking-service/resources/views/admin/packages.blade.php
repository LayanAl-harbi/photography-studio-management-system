@extends('layouts.app')
@section('title', __('Manage packages'))
@section('content')
<div class="mb-4">
  <div class="eyebrow mb-2">{{ __('Admin') }}</div>
  <h1 style="font-size:40px">{{ __('Manage packages') }}</h1>
</div>

<form method="POST" action="{{ url('/admin/packages') }}" class="studio-card p-4 mb-4">
  @csrf
  <h3 class="mb-3" style="font-size:20px">{{ __('Add a package') }}</h3>
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">{{ __('Name') }}</label><input class="form-control" name="name" required></div>
    <div class="col-md-3"><label class="form-label">{{ __('Price') }} ({{ __('SAR') }})</label><input class="form-control" type="number" step="0.01" min="0" name="price" required></div>
    <div class="col-md-3"><label class="form-label">{{ __('Duration') }} ({{ __('min') }})</label><input class="form-control" type="number" min="15" step="5" name="duration" required></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-studio w-100" type="submit">{{ __('Add') }}</button></div>
    <div class="col-12"><label class="form-label">{{ __('Description') }}</label><textarea class="form-control" name="description" rows="2"></textarea></div>
  </div>
</form>

<div class="studio-card p-3 table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>{{ __('Name') }}</th><th>{{ __('Description') }}</th><th>{{ __('Price') }}</th><th>{{ __('Duration') }}</th><th>{{ __('Bookings') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($packages as $p)
      <tr>
        <td>{{ $p->id }}</td>
        <td class="fw-semibold">{{ $p->name }}</td>
        <td class="small text-secondary">{{ \Illuminate\Support\Str::limit($p->description, 60) }}</td>
        <td>{{ number_format($p->price, 2) }} {{ __('SAR') }}</td>
        <td>{{ $p->duration }} {{ __('min') }}</td>
        <td>{{ $p->bookings_count }}</td>
        <td class="text-end">
          <div class="d-flex gap-1 justify-content-end">
            <button class="btn btn-line btn-sm" data-bs-toggle="modal" data-bs-target="#edit{{ $p->id }}">{{ __('Edit') }}</button>
            <form method="POST" action="{{ url('/admin/packages/' . $p->id . '/delete') }}" onsubmit="return confirm('{{ __('Delete this package?') }}')">@csrf
              <button class="btn btn-outline-danger btn-sm rounded-0" @disabled($p->bookings_count > 0) title="{{ $p->bookings_count > 0 ? __('This package has bookings and cannot be deleted.') : '' }}">{{ __('Delete') }}</button>
            </form>
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No packages yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>

@foreach($packages as $p)
<div class="modal fade" id="edit{{ $p->id }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content rounded-0">
    <form method="POST" action="{{ url('/admin/packages/' . $p->id . '/update') }}">
      @csrf
      <div class="modal-header"><h5 class="modal-title serif">{{ __('Edit package') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">{{ __('Name') }}</label><input class="form-control" name="name" value="{{ $p->name }}" required></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">{{ __('Price') }}</label><input class="form-control" type="number" step="0.01" min="0" name="price" value="{{ $p->price }}" required></div>
          <div class="col-6"><label class="form-label">{{ __('Duration') }} ({{ __('min') }})</label><input class="form-control" type="number" min="15" step="5" name="duration" value="{{ $p->duration }}" required></div>
        </div>
        <div><label class="form-label">{{ __('Description') }}</label><textarea class="form-control" name="description" rows="3">{{ $p->description }}</textarea></div>
      </div>
      <div class="modal-footer"><button class="btn btn-studio" type="submit">{{ __('Save changes') }}</button></div>
    </form>
  </div></div>
</div>
@endforeach
@endsection
