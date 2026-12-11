
@extends('layouts.app')

@section('title', __('Packages'))

@section('content')
<div class="text-center mb-5">
    <div class="eyebrow mb-2">
        {{ __('Photography packages') }}
    </div>

    <h1 style="font-size:clamp(34px,5vw,52px)">
        {{ __('Choose your session') }}
    </h1>

    <p class="text-secondary">
        {{ __('Pick a package, then choose a photographer and an available time.') }}
    </p>

    @if(!session('user'))
        <p class="small text-muted">
            {{ __('You can browse packages here. Please log in to book a session.') }}
        </p>
    @endif
</div>

<div class="row g-4">
    @forelse($packages as $p)
        <div class="col-md-6 col-lg-3">
            <div class="studio-card p-4 h-100 d-flex flex-column">

                <h3 style="font-size:22px">
                    {{ $p->name }}
                </h3>

                <p class="text-secondary small flex-grow-1">
                    {{ $p->description }}
                </p>

                <div class="mb-1">
                    <span class="serif" style="font-size:28px">
                        {{ number_format($p->price, 2) }}
                    </span>

                    <span class="small text-muted">
                        {{ __('SAR') }}
                    </span>
                </div>

                <div class="small text-muted mb-3">
                    {{ (int) ($p->duration / 60) }} {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}
                </div>

                @if(session('user.role') === 'client')
                    <a
                        class="btn btn-studio"
                        href="{{ url('/book?package=' . $p->id) }}"
                        target="_top"
                    >
                        {{ __('Book now') }}
                    </a>
                @endif

            </div>
        </div>
    @empty
        <div class="col-12 text-center text-muted">
            {{ __('No packages yet.') }}
        </div>
    @endforelse
</div>
@endsection
