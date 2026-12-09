
@extends('layouts.app')

@section('title', __('ui.register.title'))

@section('content')

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">

        <div class="text-center mb-4">
            <p class="eyebrow">{{ __('ui.register.eyebrow') }}</p>
            <h1 class="display-5 fw-semibold">{{ __('ui.register.headline') }}</h1>
            <p class="text-muted">
                {{ __('ui.register.description') }}
            </p>
        </div>

        <div class="studio-card p-4 p-md-5">

            <h2 class="h3 mb-2">{{ __('ui.register.card_title') }}</h2>
            <p class="text-muted mb-4">
                {{ __('ui.register.card_description') }}
            </p>

            <div id="responseMessage"></div>

            <form id="registerForm" method="POST" action="/api/register">

                <div class="mb-3">
                    <label for="name" class="form-label">{{ __('ui.register.name') }}</label>
                    <input
                        type="text"
                        class="form-control"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="{{ __('ui.register.name_placeholder') }}"
                        required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">{{ __('ui.register.email') }}</label>
                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="{{ __('ui.register.email_placeholder') }}"
                        required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">{{ __('ui.register.password') }}</label>
                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="{{ __('ui.register.password_placeholder') }}"
                        required>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">
                    {{ __('ui.register.password_confirmation') }}
                    </label>
                    <input
                        type="password"
                        class="form-control"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="{{ __('ui.register.password_confirmation_placeholder') }}"
                        required>
                </div>

                <button type="submit" id="registerButton" class="btn btn-brown w-100">
                    {{ __('ui.register.submit') }}
                </button>

            </form>

            <div class="text-center mt-4">
                <p class="mb-0">
                    {{ __('ui.register.already_have_account') }}
                    <a href="{{ route('login') }}" class="fw-semibold">
                        {{ __('ui.register.login') }}
                    </a>
                </p>
            </div>

        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
const REGISTER_TEXT = @json(__('ui.register.js'));
const PROFILES_REVIEWS_URL = @json(rtrim(config('services.profiles_reviews.url'), '/'));

document.getElementById('registerForm').addEventListener('submit', async function (event) {
    event.preventDefault();

    const form = event.target;
    const responseMessage = document.getElementById('responseMessage');
    const registerButton = document.getElementById('registerButton');

    const formData = {
        name: form.name.value,
        email: form.email.value,
        password: form.password.value,
        password_confirmation: form.password_confirmation.value
    };

    registerButton.disabled = true;
    registerButton.textContent = @json(__('ui.register.submitting'));

    try {
        const response = await fetch('/api/register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'Accept-Language': document.documentElement.lang
            },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (response.ok) {
            const handoffResponse = await fetch('/api/profile-handoff', {method:'POST',headers:{'Accept':'application/json','Authorization':`Bearer ${data.token}`,'Content-Type':'application/json'},body:JSON.stringify({audience:'profiles_reviews'})});
            const handoffData = await handoffResponse.json();
            if (!handoffResponse.ok || !handoffData.code) throw new Error(handoffData.message || REGISTER_TEXT.registration_failed);
            const handoffForm=document.createElement('form'); handoffForm.method='POST'; handoffForm.action=`${PROFILES_REVIEWS_URL}/auth/handoff`;
            const code=document.createElement('input'); code.type='hidden'; code.name='code'; code.value=handoffData.code; handoffForm.appendChild(code); document.body.appendChild(handoffForm); handoffForm.submit(); return;
        } else {
            let errors = '';

            if (data.errors) {
                errors = Object.values(data.errors)
                    .flat()
                    .map(error => `<li>${error}</li>`)
                    .join('');
            } else {
                errors = `<li>${data.message || REGISTER_TEXT.registration_failed}</li>`;
            }

            responseMessage.innerHTML = `
                <div class="alert alert-danger">
                    <ul class="mb-0">${errors}</ul>
                </div>
            `;
        }

    } catch (error) {
        responseMessage.innerHTML = `
            <div class="alert alert-danger">
                ${REGISTER_TEXT.something_wrong}
            </div>
        `;
    } finally {
        registerButton.disabled = false;
        registerButton.textContent = @json(__('ui.register.submit'));
    }
});
</script>
@endpush
