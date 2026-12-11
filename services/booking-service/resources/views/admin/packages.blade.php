@extends('layouts.app')
@section('title', __('Manage packages'))
@section('content')
<div class="mb-4">
  <div class="eyebrow mb-2">{{ __('Admin') }}</div>
  <h1 style="font-size:40px">{{ __('Manage packages') }}</h1>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif

<form method="POST" action="{{ route('admin.packages.store') }}" enctype="multipart/form-data" class="studio-card p-4 mb-4">
  @csrf
  <h3 class="mb-3" style="font-size:20px">{{ __('Add a package') }}</h3>
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label" for="new-name">{{ __('Name') }}</label><input id="new-name" class="form-control" name="name" value="{{ old('name') }}" required></div>
    <div class="col-md-3"><label class="form-label" for="new-price">{{ __('Price') }} ({{ __('SAR') }})</label><input id="new-price" class="form-control" type="number" step="0.01" min="0" name="price" value="{{ old('price') }}" required></div>
    <div class="col-md-3"><label class="form-label" for="new-duration">{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session duration' }}</label><select id="new-duration" class="form-select" name="duration" required><option value="120" @selected(old('duration', 120) == 120)>2 {{ app()->isLocale('ar') ? 'ساعة' : 'hours' }}</option><option value="240" @selected(old('duration') == 240)>4 {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</option><option value="360" @selected(old('duration') == 360)>6 {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</option></select></div>
    <div class="col-md-2"><label class="form-label" for="new-photographer">{{ __('Photographer') }}</label><select id="new-photographer" class="form-select" name="photographer_id" required><option value="">—</option>@foreach($photographers as $ph)<option value="{{ $ph['id'] }}" @selected(old('photographer_id') == $ph['id'])>{{ $ph['name'] }} (#{{ $ph['id'] }})</option>@endforeach</select></div>
    <div class="col-12"><label class="form-label" for="new-description">{{ __('Description') }}</label><textarea id="new-description" class="form-control" name="description" rows="2">{{ old('description') }}</textarea></div>
    <div class="col-md-6"><label class="form-label" for="new-image-url">{{ app()->isLocale('ar') ? 'رابط الصورة (اختياري)' : 'Direct image URL (optional)' }}</label><input id="new-image-url" class="form-control" type="url" name="image_url" value="{{ old('image_url') }}" placeholder="https://example.com/photo.jpg"></div>
    <div class="col-md-6"><label class="form-label" for="new-image">{{ app()->isLocale('ar') ? 'أو ارفعي صورة' : 'Or upload an image' }}</label><input id="new-image" class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"><div class="form-text">{{ app()->isLocale('ar') ? 'JPG أو PNG أو WebP · حتى 5 ميغابايت. الصورة المرفوعة تستبدل الرابط.' : 'JPG, PNG, or WebP · up to 5 MB. An uploaded file takes priority over the URL.' }}</div></div>
    <div class="col-12"><button class="btn btn-studio" type="submit">{{ __('Add package') }}</button></div>
  </div>
</form>

<div class="studio-card p-3 table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>{{ app()->isLocale('ar') ? 'الصورة' : 'Image' }}</th><th>{{ __('Name') }}</th><th>{{ __('Photographer') }}</th><th>{{ __('Price') }}</th><th>{{ __('Duration') }}</th><th>{{ __('Bookings') }}</th><th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th></tr></thead>
    <tbody>
    @forelse($packages as $p)
      <tr>
        <td>{{ $p->id }}</td>
        <td>@if($p->image_url)<img src="{{ $p->image_url }}" alt="{{ $p->name }}" width="54" height="54" style="object-fit:cover;border:1px solid #e6d9cd" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="text-muted" hidden>—</span>@else<span class="text-muted">—</span>@endif</td>
        <td><span class="fw-semibold">{{ $p->name }}</span><div class="small text-secondary">{{ \Illuminate\Support\Str::limit($p->description, 80) }}</div></td>
        <td>#{{ $p->photographer_id }}</td>
        <td>{{ number_format((float) $p->price, 2) }} {{ __('SAR') }}</td>
        <td>{{ (int) ($p->duration / 60) }} {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</td>
        <td>{{ $p->bookings_count }}</td>
        <td><span class="badge bg-{{ $p->is_active ? 'success' : 'secondary' }}">{{ $p->is_active ? __('Active') : __('Inactive') }}</span></td>
        <td class="text-end">
          <div class="d-flex gap-1 justify-content-end flex-wrap">
            <button class="btn btn-line btn-sm" data-bs-toggle="modal" data-bs-target="#edit{{ $p->id }}">{{ __('Edit') }}</button>
            <form method="POST" action="{{ route('admin.packages.toggle', $p->id) }}">@csrf<button class="btn btn-outline-secondary btn-sm" type="submit">{{ $p->is_active ? __('Deactivate') : __('Activate') }}</button></form>
            <form method="POST" action="{{ route('admin.packages.destroy', $p->id) }}" onsubmit="return confirm('{{ __('Delete this package?') }}')">@csrf @method('DELETE')
              <button class="btn btn-outline-danger btn-sm rounded-0" type="submit" @disabled($p->bookings_count > 0) title="{{ $p->bookings_count > 0 ? __('Packages with bookings can only be deactivated.') : '' }}">{{ __('Delete') }}</button>
            </form>
          </div>
        </td>
      </tr>
    @empty
      <tr><td colspan="9" class="text-center text-muted py-4">{{ __('No packages yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>

@foreach($packages as $p)
<div class="modal fade" id="edit{{ $p->id }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content rounded-0">
    <form method="POST" action="{{ route('admin.packages.update', $p->id) }}" enctype="multipart/form-data">
      @csrf @method('PUT')
      <div class="modal-header"><h5 class="modal-title serif">{{ __('Edit package') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label" for="name{{ $p->id }}">{{ __('Name') }}</label><input id="name{{ $p->id }}" class="form-control" name="name" value="{{ $p->name }}" required></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label" for="price{{ $p->id }}">{{ __('Price') }} ({{ __('SAR') }})</label><input id="price{{ $p->id }}" class="form-control" type="number" step="0.01" min="0" name="price" value="{{ $p->price }}" required></div>
          <div class="col-6"><label class="form-label" for="duration{{ $p->id }}">{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session duration' }}</label><select id="duration{{ $p->id }}" class="form-select" name="duration" required>@foreach([120 => 2, 240 => 4, 360 => 6] as $minutes => $hours)<option value="{{ $minutes }}" @selected((int) $p->duration === $minutes)>{{ $hours }} {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</option>@endforeach</select></div>
        </div>
        <div class="mb-3"><label class="form-label" for="photographer{{ $p->id }}">{{ __('Photographer') }}</label><select id="photographer{{ $p->id }}" class="form-select" name="photographer_id" required>@foreach($photographers as $ph)<option value="{{ $ph['id'] }}" @selected((int) $p->photographer_id === (int) $ph['id'])>{{ $ph['name'] }} (#{{ $ph['id'] }})</option>@endforeach</select></div>
        <div><label class="form-label" for="description{{ $p->id }}">{{ __('Description') }}</label><textarea id="description{{ $p->id }}" class="form-control" name="description" rows="3">{{ $p->description }}</textarea></div>
        <div class="mt-3"><label class="form-label" for="image-url{{ $p->id }}">{{ app()->isLocale('ar') ? 'رابط الصورة' : 'Direct image URL' }}</label><input id="image-url{{ $p->id }}" class="form-control" type="url" name="image_url" value="{{ $p->image_url }}" placeholder="https://example.com/photo.jpg"></div>
        <div class="mt-3"><label class="form-label" for="image{{ $p->id }}">{{ app()->isLocale('ar') ? 'استبدال الصورة برفع ملف' : 'Replace image with an upload' }}</label><input id="image{{ $p->id }}" class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"><div class="form-text">{{ app()->isLocale('ar') ? 'JPG أو PNG أو WebP · حتى 5 ميغابايت.' : 'JPG, PNG, or WebP · up to 5 MB.' }}</div></div>
      </div>
      <div class="modal-footer"><button class="btn btn-studio" type="submit">{{ __('Save changes') }}</button></div>
    </form>
  </div></div>
</div>
@endforeach
@endsection
