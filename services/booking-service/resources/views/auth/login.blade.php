@extends('layouts.app')
@section('title', __('Login'))
@section('content')
<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="text-center mb-4">
      <div class="eyebrow mb-2">{{ __('Welcome back to the studio') }}</div>
      <h1 style="font-size:40px">{{ __('Sign in') }}</h1>
    </div>
    <div class="studio-card p-4 p-md-5">
      <form method="POST" action="{{ url('/login') }}">
        @csrf
        <div class="mb-3">
          <label class="form-label fw-semibold" for="email">{{ __('Email address') }}</label>
          <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="mb-4">
          <label class="form-label fw-semibold" for="password">{{ __('Password') }}</label>
          <input class="form-control" type="password" id="password" name="password" required>
        </div>
        <button class="btn btn-studio w-100" type="submit">{{ __('Sign in') }}</button>
      </form>
      <p class="small text-muted text-center mt-3 mb-0">{{ __('Accounts are created in the Authentication service.') }}</p>
    </div>
  </div>
</div>
@endsection
