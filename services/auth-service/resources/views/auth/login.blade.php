
@extends('layouts.app')

@section('title', __('ui.login.title'))

@section('content')

<div class="row justify-content-center align-items-center py-4">
    <div class="col-md-8 col-lg-6">

        <div class="text-center mb-4">
            <div class="eyebrow mb-3">{{ __('ui.login.eyebrow') }}</div>

            <h1 style="font-size: clamp(38px, 5vw, 58px);">
                {{ __('ui.login.headline') }} <em style="color:#9d7b69;">{{ __('ui.login.headline_emphasis') }}</em>
            </h1>

            <p class="text-secondary mt-3">
                {{ __('ui.login.description') }}
            </p>
        </div>

        <div class="studio-card p-4 p-md-5">

            <div class="text-center mb-4">
                <span class="serif" style="font-size:26px;">{{ __('ui.login.card_title') }}</span>
                <p class="text-muted small mt-2 mb-0">
                    {{ __('ui.login.card_description') }}
                </p>
            </div>

            <div id="responseMessage"></div>

            <form id="loginForm">

                <div class="mb-4">
                    <label for="email" class="form-label fw-semibold">
                        {{ __('ui.login.email') }}
                    </label>

                    <input type="email"
                           class="form-control"
                           id="email"
                           name="email"
                           placeholder="{{ __('ui.login.email_placeholder') }}"
                           autocomplete="email"
                           required>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">
                        {{ __('ui.login.password') }}
                    </label>

                    <input type="password"
                           class="form-control"
                           id="password"
                           name="password"
                           placeholder="{{ __('ui.login.password_placeholder') }}"
                           autocomplete="current-password"
                           required>
                </div>

                <button type="submit" class="btn btn-brown w-100" id="loginButton">
                    {{ __('ui.login.submit') }}
                </button>

            </form>

            <div class="text-center mt-4">
                <span class="text-muted">{{ __('ui.login.new_here') }}</span>
                <a href="{{ route('register') }}"
                   style="color:var(--brown); font-weight:700; text-decoration:none;">
                    {{ __('ui.login.create_account') }}
                </a>
            </div>

        </div>

        <p class="text-center mt-4 small" style="color:#e9d9c8;">
            {{ __('ui.login.tagline') }}
        </p>

    </div>
</div>

@endsection

@push('scripts')
<script>
const PROFILES_REVIEWS_URL = @json(rtrim(config('services.profiles_reviews.url'), '/'));
const LOGIN_TEXT = @json(__('ui.login.js'));

document.getElementById('loginForm').addEventListener('submit', async function (event) {
    event.preventDefault();

    const form = event.currentTarget;
    const responseMessage = document.getElementById('responseMessage');
    const loginButton = document.getElementById('loginButton');

    const formData = {
        email: form.email.value,
        password: form.password.value
    };

    loginButton.disabled = true;
    loginButton.textContent = @json(__('ui.login.submitting'));

    responseMessage.replaceChildren();

    try {
        const response = await fetch('/api/login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'Accept-Language': document.documentElement.lang
            },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        const alert = document.createElement('div');
        alert.className = response.ok
            ? 'alert alert-success'
            : 'alert alert-danger';

        alert.textContent = data.message || LOGIN_TEXT.something_wrong;
        responseMessage.appendChild(alert);

        if (response.ok) {

            const role = data.user?.role;
            form?.reset();

            if (role === 'admin') {
                if (!data.token) {
                    throw new Error(LOGIN_TEXT.unable_to_continue);
                }

                // The admin dashboard validates the bearer token before revealing its contents.
                sessionStorage.setItem('auth_token', data.token);
                sessionStorage.setItem('user', JSON.stringify(data.user));
                window.location.href = '/admin';
                return;
            }

            if (role === 'client' || role === 'photographer') {
                const handoffResponse = await fetch('/api/profile-handoff', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Accept-Language': document.documentElement.lang,
                        'Authorization': `Bearer ${data.token}`
                    }
                });
                const handoffData = await handoffResponse.json();

                if (!handoffResponse.ok || !handoffData.code) {
                    throw new Error(handoffData.message || LOGIN_TEXT.unable_to_continue);
                }

                const handoffForm = document.createElement('form');
                handoffForm.method = 'POST';
                handoffForm.action = `${PROFILES_REVIEWS_URL}/auth/handoff`;

                const codeInput = document.createElement('input');
                codeInput.type = 'hidden';
                codeInput.name = 'code';
                codeInput.value = handoffData.code;
                handoffForm.appendChild(codeInput);
                document.body.appendChild(handoffForm);
                handoffForm.submit();
                return;
            }

            window.location.href = '/';
        }

    } catch (error) {
        const alert = document.createElement('div');
        alert.className = 'alert alert-danger';
        alert.textContent = error.message || LOGIN_TEXT.unable_to_connect;
        responseMessage.appendChild(alert);

    } finally {
        loginButton.disabled = false;
        loginButton.textContent = @json(__('ui.login.submit'));
    }
});
</script>
@endpush
