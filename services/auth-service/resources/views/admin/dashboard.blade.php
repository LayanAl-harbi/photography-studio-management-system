
@extends('layouts.app')

@section('title', __('ui.dashboard.title'))
@section('main-class', 'dashboard-main')


@section('content')

<style>
    #dashboard-navigation .nav-link.active {
        background-color: #8C6B4F;
        color: #fff !important;
    }
</style>

<div id="admin-dashboard" hidden>
<div class="container-fluid py-4">

    <!-- Dashboard Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">{{ __('ui.dashboard.heading') }}</h2>
            <p class="text-muted mb-0">{{ __('ui.dashboard.description') }}</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-dark px-3 py-2">{{ __('ui.dashboard.admin') }}</span>
            <button type="button" class="btn btn-outline-dark" id="logout-button">
                {{ __('ui.dashboard.logout') }}
            </button>
        </div>
    </div>

    <nav class="nav nav-pills flex-wrap gap-2 mb-4" id="dashboard-navigation" aria-label="{{ __('ui.dashboard.title') }}">
        <button type="button" class="nav-link active" role="tab" aria-selected="true" aria-controls="section-overview" data-dashboard-section="overview">{{ __('ui.dashboard.sections.overview') }}</button>
        <button type="button" class="nav-link" role="tab" aria-selected="false" aria-controls="section-users" data-dashboard-section="users">{{ __('ui.dashboard.sections.users') }}</button>
        <button type="button" class="nav-link" role="tab" aria-selected="false" aria-controls="section-bookings" data-dashboard-section="bookings">{{ __('ui.dashboard.sections.bookings') }}</button>
        <button type="button" class="nav-link" role="tab" aria-selected="false" aria-controls="section-payments" data-dashboard-section="payments">{{ __('ui.dashboard.sections.payments') }}</button>
        <button type="button" class="nav-link" role="tab" aria-selected="false" aria-controls="section-reviews" data-dashboard-section="reviews">{{ __('ui.dashboard.sections.reviews') }}</button>
        <button type="button" class="nav-link" role="tab" aria-selected="false" aria-controls="section-availability" data-dashboard-section="availability">{{ __('ui.dashboard.sections.availability') }}</button>
        <button type="button" class="nav-link" role="tab" aria-selected="false" aria-controls="section-packages" data-dashboard-section="packages">{{ __('ui.dashboard.sections.packages') }}</button>
    </nav>

    <section id="section-overview" role="tabpanel" aria-label="{{ __('ui.dashboard.sections.overview') }}">
        <div class="mb-4">
            <h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.overview') }}</h3>
            <p class="text-muted mb-0">{{ __('ui.dashboard.overview.description') }}</p>
        </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">

        <div class="col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">{{ __('ui.dashboard.overview.managed_accounts') }}</p>
                    <h3 class="fw-bold mb-0" id="total-users-count">—</h3>
                    <small class="text-muted">{{ __('ui.dashboard.overview.clients_and_photographers') }}</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">{{ __('ui.dashboard.overview.clients') }}</p>
                    <h3 class="fw-bold mb-0" id="clients-count">—</h3>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted mb-2">{{ __('ui.dashboard.overview.photographers') }}</p>
                    <h3 class="fw-bold mb-0" id="photographers-count">—</h3>
                </div>
            </div>
        </div>

    </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <p class="text-muted mb-2">{{ __('ui.dashboard.sections.bookings') }}</p><span class="badge bg-secondary-subtle text-secondary">{{ __('ui.dashboard.overview.not_connected') }}</span>
                <p class="small text-muted mt-2 mb-0">{{ __('ui.dashboard.overview.booking_pending') }}</p>
            </div></div></div>
            <div class="col-sm-6 col-xl-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <p class="text-muted mb-2">{{ __('ui.dashboard.sections.payments') }}</p><span class="badge bg-secondary-subtle text-secondary">{{ __('ui.dashboard.overview.pending_integration') }}</span>
                <p class="small text-muted mt-2 mb-0">{{ __('ui.dashboard.overview.payment_pending') }}</p>
            </div></div></div>
            <div class="col-sm-6 col-xl-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <p class="text-muted mb-2">{{ __('ui.dashboard.sections.reviews') }} / {{ __('ui.dashboard.reviews.rating') }}</p><span class="badge bg-secondary-subtle text-secondary">{{ __('ui.dashboard.overview.not_connected') }}</span>
                <p class="small text-muted mt-2 mb-0">{{ __('ui.dashboard.overview.reviews_pending') }}</p>
            </div></div></div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">{{ __('ui.dashboard.overview.recent_accounts') }}</h5></div>
                    <div class="list-group list-group-flush" id="recent-accounts-list" aria-live="polite">
                        <div class="list-group-item text-muted">{{ __('ui.dashboard.overview.loading_activity') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">{{ __('ui.dashboard.overview.quick_actions') }}</h5></div>
                    <div class="card-body d-flex flex-column align-items-start gap-2">
                        <button type="button" class="btn btn-dark" data-dashboard-section="users">{{ __('ui.dashboard.overview.manage_accounts') }}</button>
                        <button type="button" class="btn btn-outline-dark" data-dashboard-section="users" data-bs-toggle="modal" data-bs-target="#addPhotographerModal">{{ __('ui.dashboard.overview.add_photographer') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="section-users" role="tabpanel" aria-label="{{ __('ui.dashboard.sections.users') }}" hidden>
        <div class="mb-4"><h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.users') }}</h3><p class="text-muted mb-0">{{ __('ui.dashboard.users.description') }}</p></div>

    <!-- Accounts Management -->
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                <div>
                    <h5 class="fw-bold mb-1">{{ __('ui.dashboard.users.accounts_management') }}</h5>
                    <p class="text-muted small mb-0">
                        {{ __('ui.dashboard.users.manage_description') }}
                    </p>
                </div>

                <button
                    class="btn btn-dark"
                    data-bs-toggle="modal"
                    data-bs-target="#addPhotographerModal">
                    <i class="bi bi-plus-lg me-1"></i>
                    {{ __('ui.dashboard.overview.add_photographer') }}
                </button>

            </div>
        </div>

        <div class="card-body">

            <!-- Search and Filters -->
            <div class="row g-3 mb-4">

                <div class="col-md-5">
                    <input
                        type="text"
                        class="form-control"
                        id="account-search"
                        placeholder="{{ __('ui.dashboard.users.search') }}"
                    >
                </div>

                <div class="col-md-3">
                    <select class="form-select" id="account-role-filter">
                        <option value="all">{{ __('ui.dashboard.users.all_roles') }}</option>
                        <option value="client">{{ __('ui.dashboard.users.clients') }}</option>
                        <option value="photographer">{{ __('ui.dashboard.users.photographers') }}</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <select class="form-select" id="account-status-filter">
                        <option value="all">{{ __('ui.dashboard.users.all_statuses') }}</option>
                        <option value="active">{{ __('ui.dashboard.users.active_filter') }}</option>
                        <option value="inactive">{{ __('ui.dashboard.users.inactive_filter') }}</option>
                    </select>
                </div>

            </div>

            <!-- Message -->
            <div id="accounts-message" class="mb-3"></div>

            <!-- Accounts Table -->
            <div class="table-responsive">

                <table class="table align-middle table-hover">

                    <thead class="table-light">
                        <tr>
                            <th>{{ __('ui.dashboard.users.name') }}</th>
                            <th>{{ __('ui.dashboard.users.email') }}</th>
                            <th>{{ __('ui.dashboard.users.role') }}</th>
                            <th>{{ __('ui.dashboard.users.status') }}</th>
                            <th>{{ __('ui.dashboard.users.actions') }}</th>
                        </tr>
                    </thead>

                    <tbody id="accounts-table-body">
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                {{ __('ui.dashboard.users.loading') }}
                            </td>
                        </tr>
                    </tbody>

                </table>

            </div>

        </div>
    </div>

    </section>

    <section id="section-bookings" role="tabpanel" aria-label="{{ __('ui.dashboard.sections.bookings') }}" hidden>
        <div class="mb-4"><h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.bookings') }}</h3><p class="text-muted mb-0">{{ __('ui.dashboard.bookings.description') }}</p></div>
        <div class="card border-0 shadow-sm"><div class="card-body py-5 text-center">
            <span class="badge bg-secondary-subtle text-secondary mb-3">{{ __('ui.dashboard.overview.not_connected') }}</span>
            <h5 class="fw-bold">{{ __('ui.dashboard.bookings.pending_title') }}</h5>
            <p class="text-muted mb-0">{{ __('ui.dashboard.bookings.empty') }}</p>
        </div></div>
    </section>

    <section id="section-payments" role="tabpanel" aria-label="{{ __('ui.dashboard.sections.payments') }}" hidden>
        <div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.payments') }}</h3>
                <p class="text-muted mb-0">{{ __('ui.dashboard.payments.description') }}</p>
            </div>
            <button type="button" class="btn btn-outline-dark" id="retry-payments-button">{{ __('ui.dashboard.payments.retry') }}</button>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div id="payments-feedback" class="alert alert-light border mb-0" role="status" aria-live="polite">
                    {{ __('ui.dashboard.payments.open_to_load') }}
                </div>
                <div class="table-responsive" id="payments-table-container" hidden>
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">{{ __('ui.dashboard.payments.transaction_id') }}</th>
                                <th scope="col">{{ __('ui.dashboard.payments.booking_id') }}</th>
                                <th scope="col">{{ __('ui.dashboard.payments.client_id') }}</th>
                                <th scope="col">{{ __('ui.dashboard.payments.amount') }}</th>
                                <th scope="col">{{ __('ui.dashboard.payments.method') }}</th>
                                <th scope="col">{{ __('ui.dashboard.payments.status') }}</th>
                                <th scope="col">{{ __('ui.dashboard.payments.payment_date') }}</th>
                            </tr>
                        </thead>
                        <tbody id="payments-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <section id="section-reviews" role="tabpanel" aria-label="{{ __('ui.dashboard.sections.reviews') }}" hidden>
        <div class="mb-4">
            <h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.reviews') }}</h3>
            <p class="text-muted mb-0">{{ __('ui.dashboard.reviews.description') }}</p>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-1">{{ __('ui.dashboard.reviews.list') }}</h5>
                    <p class="small text-muted mb-0">{{ __('ui.dashboard.reviews.text_note') }}</p>
                </div>
                <button type="button" class="btn btn-outline-dark" id="retry-reviews-button">{{ __('ui.dashboard.payments.retry') }}</button>
            </div>
            <div class="card-body">
                <div id="reviews-feedback" class="alert alert-light border mb-0" role="status" aria-live="polite">
                    {{ __('ui.dashboard.reviews.open_to_load') }}
                </div>
                <div class="table-responsive" id="reviews-table-container" hidden>
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">{{ __('ui.dashboard.reviews.review_id') }}</th>
                                <th scope="col">{{ __('ui.dashboard.reviews.rating') }}</th>
                                <th scope="col">{{ __('ui.dashboard.reviews.comment') }}</th>
                                <th scope="col">{{ __('ui.dashboard.reviews.booking_id') }}</th>
                                <th scope="col">{{ __('ui.dashboard.reviews.client_id') }}</th>
                                <th scope="col">{{ __('ui.dashboard.reviews.photographer_id') }}</th>
                                <th scope="col">{{ __('ui.dashboard.reviews.created') }}</th>
                            </tr>
                        </thead>
                        <tbody id="reviews-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <section id="section-availability" role="tabpanel" aria-label="{{ __('ui.dashboard.sections.availability') }}" hidden>
        <div class="mb-4"><h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.availability') }}</h3><p class="text-muted mb-0">{{ __('ui.dashboard.availability.description') }}</p></div>
        <div class="card border-0 shadow-sm"><div class="card-body py-5 text-center">
            <span class="badge bg-secondary-subtle text-secondary mb-3">{{ __('ui.dashboard.overview.not_connected') }}</span>
            <h5 class="fw-bold">{{ __('ui.dashboard.availability.not_connected_title') }}</h5>
            <p class="text-muted mb-0">{{ __('ui.dashboard.availability.empty') }}</p>
        </div></div>
    </section>

    <section id="section-packages" role="tabpanel" aria-label="{{ __('ui.dashboard.sections.packages') }}" hidden>
        <div class="mb-4"><h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.packages') }}</h3><p class="text-muted mb-0">{{ __('ui.dashboard.packages.description') }}</p></div>
        <div class="card border-0 shadow-sm"><div class="card-body py-5 text-center">
            <span class="badge bg-secondary-subtle text-secondary mb-3">{{ __('ui.dashboard.overview.not_connected') }}</span>
            <h5 class="fw-bold">{{ __('ui.dashboard.packages.not_connected_title') }}</h5>
            <p class="text-muted mb-0">{{ __('ui.dashboard.packages.empty') }}</p>
        </div></div>
    </section>

</div>

<!-- Add Photographer Modal -->
<div class="modal fade" id="addPhotographerModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">{{ __('ui.dashboard.modal.title') }}</h5>
                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <div id="add-photographer-message"></div>

                <form id="add-photographer-form">

                    <div class="mb-3">
                        <label class="form-label">{{ __('ui.dashboard.modal.full_name') }}</label>
                        <input type="text"
                               class="form-control"
                               id="photographer-name"
                               name="name"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('ui.dashboard.modal.email') }}</label>
                        <input type="email"
                               class="form-control"
                               id="photographer-email"
                               name="email"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('ui.dashboard.modal.password') }}</label>
                        <input type="password"
                               class="form-control"
                               id="photographer-password"
                               name="password"
                               minlength="8"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('ui.dashboard.modal.confirm_password') }}</label>
                        <input type="password"
                               class="form-control"
                               id="photographer-password-confirmation"
                               name="password_confirmation"
                               minlength="8"
                               required>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">
                            {{ __('ui.dashboard.modal.cancel') }}
                        </button>

                        <button type="submit"
                                class="btn btn-dark"
                                id="add-photographer-submit">
                            {{ __('ui.dashboard.modal.create') }}
                        </button>
                    </div>

                </form>

            </div>

        </div>
    </div>
</div>
</div>

@endsection




@push('scripts')
<script>
const AUTH_API = 'http://127.0.0.1:8002/api';
const DASHBOARD_TEXT = @json(__('ui.dashboard.js'));
let accounts = [];
let reviewsLoading = false;
let reviewsLoaded = false;
let paymentsLoading = false;
let paymentsLoaded = false;

function dashboardText(key, replacements = {}) {
    return Object.entries(replacements).reduce(
        (message, [placeholder, value]) => message.replaceAll(`:${placeholder}`, value),
        DASHBOARD_TEXT[key]
    );
}

function localizedHeaders(headers = {}) {
    return { 'Accept-Language': document.documentElement.lang, ...headers };
}

async function authorizeAdminPage() {
    const token = getToken();

    if (!token) {
        window.location.replace('/login');
        return false;
    }

    try {
        const response = await fetch(`${AUTH_API}/user`, {
            headers: localizedHeaders({
                'Accept': 'application/json',
                'Authorization': `Bearer ${token}`
            })
        });

        if (response.status === 401) {
            sessionStorage.removeItem('auth_token');
            sessionStorage.removeItem('user');
            window.location.replace('/login');
            return false;
        }

        if (!response.ok) {
            window.location.replace('/');
            return false;
        }

        const user = await response.json();
        if (user.role !== 'admin') {
            window.location.replace('/');
            return false;
        }

        document.getElementById('admin-dashboard').hidden = false;
        return true;
    } catch (error) {
        window.location.replace('/login');
        return false;
    }
}

async function logoutAdmin() {
    const button = document.getElementById('logout-button');
    if (button.disabled) return;

    button.disabled = true;
    button.textContent = DASHBOARD_TEXT.logging_out;

    try {
        await fetch(`${AUTH_API}/logout`, {
            method: 'POST',
            headers: localizedHeaders({
                'Accept': 'application/json',
                'Authorization': `Bearer ${getToken() || ''}`
            })
        });
    } catch (error) {
        // The local session must still end if the service cannot be reached.
    } finally {
        sessionStorage.removeItem('auth_token');
        sessionStorage.removeItem('user');
        window.location.replace('/login');
    }
}

function getToken() {
    return sessionStorage.getItem('auth_token');
}

function openDashboardSection(sectionName) {
    const section = document.getElementById(`section-${sectionName}`);
    if (!section) return;

    document.querySelectorAll('#dashboard-navigation [data-dashboard-section]').forEach(button => {
        const selected = button.dataset.dashboardSection === sectionName;
        button.classList.toggle('active', selected);
        button.setAttribute('aria-selected', selected ? 'true' : 'false');
    });

    document.querySelectorAll('#admin-dashboard [id^="section-"]').forEach(panel => {
        panel.hidden = panel !== section;
    });
}

function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[char]));
}

function isActive(value) {
    return value === true || value === 1 || value === '1';
}

function showMessage(message, type = 'danger') {
    const container = document.getElementById('accounts-message');

    container.innerHTML = `
        <div class="alert alert-${type} alert-dismissible fade show">
            ${escapeHTML(message)}
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    `;
}

async function loadAccounts() {
    const tbody = document.getElementById('accounts-table-body');

    tbody.innerHTML = `
        <tr>
            <td colspan="5" class="text-center py-4 text-muted">
            ${DASHBOARD_TEXT.loading_accounts}
            </td>
        </tr>
    `;

    try {
        const response = await fetch(`${AUTH_API}/admin/users`, {
            headers: localizedHeaders({
                'Accept': 'application/json',
                'Authorization': `Bearer ${getToken()}`
            })
        });

        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            throw new Error(data.message || DASHBOARD_TEXT.failed_to_load_accounts);
        }

        const data = await response.json();
        accounts = data.users || [];

        updateSummary();
        renderAccounts();

    } catch (error) {
        document.getElementById('total-users-count').textContent = '—';
        document.getElementById('clients-count').textContent = '—';
        document.getElementById('photographers-count').textContent = '—';
        document.getElementById('recent-accounts-list').innerHTML =
            `<div class="list-group-item text-danger">${DASHBOARD_TEXT.accounts_unavailable}</div>`;
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center text-danger py-4">
                    ${escapeHTML(error.message)}
                </td>
            </tr>
        `;
    }
}

function updateSummary() {
    const clients = accounts.filter(user => user.role === 'client');
    const photographers = accounts.filter(user => user.role === 'photographer');

    document.getElementById('total-users-count').textContent = accounts.length;
    document.getElementById('clients-count').textContent = clients.length;
    document.getElementById('photographers-count').textContent = photographers.length;
    renderRecentAccounts();
}

function renderRecentAccounts() {
    const list = document.getElementById('recent-accounts-list');

    if (accounts.length === 0) {
        list.innerHTML = `<div class="list-group-item text-muted">${DASHBOARD_TEXT.no_accounts_to_show}</div>`;
        return;
    }

    list.innerHTML = accounts.slice(0, 5).map(user => {
        const createdAt = user.created_at ? new Date(user.created_at) : null;
        const dateLabel = createdAt && !Number.isNaN(createdAt.getTime())
            ? createdAt.toLocaleDateString(document.documentElement.lang)
            : DASHBOARD_TEXT.date_unavailable;

        return `
            <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                <div class="min-w-0">
                    <div class="fw-semibold text-truncate">${escapeHTML(user.name)}</div>
                    <small class="text-muted">${user.role === 'photographer' ? DASHBOARD_TEXT.photographer : DASHBOARD_TEXT.client}</small>
                </div>
                <small class="text-muted text-nowrap">${escapeHTML(dateLabel)}</small>
            </div>
        `;
    }).join('');
}

function showReviewsFeedback(message, type = 'light') {
    const feedback = document.getElementById('reviews-feedback');
    feedback.className = `alert alert-${type} border mb-0`;
    feedback.textContent = message;
    feedback.hidden = false;
    document.getElementById('reviews-table-container').hidden = true;
}

function reviewField(value) {
    if (value === null || value === undefined || value === '') return '—';
    return escapeHTML(String(value));
}

function reviewCreatedDate(value) {
    if (!value) return '—';

    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? '—'
        : escapeHTML(date.toLocaleString(document.documentElement.lang));
}

async function loadReviews(forceRefresh = false) {
    if (reviewsLoading || (reviewsLoaded && !forceRefresh)) return;

    reviewsLoading = true;
    const retryButton = document.getElementById('retry-reviews-button');
    const tableBody = document.getElementById('reviews-table-body');
    const requestController = new AbortController();
    const timeoutId = setTimeout(() => requestController.abort(), 7000);

    retryButton.disabled = true;
    retryButton.textContent = DASHBOARD_TEXT.loading;
    tableBody.replaceChildren();
    showReviewsFeedback(DASHBOARD_TEXT.loading_reviews, 'light');

    try {
        const response = await fetch(`${AUTH_API}/admin/reviews`, {
            headers: localizedHeaders({
                'Accept': 'application/json',
                'Authorization': `Bearer ${getToken()}`
            }),
            signal: requestController.signal
        });

        if (response.status === 401) {
            sessionStorage.removeItem('auth_token');
            sessionStorage.removeItem('user');
            window.location.replace('/login');
            return;
        }

        if (response.status === 403) {
            showReviewsFeedback(DASHBOARD_TEXT.reviews_forbidden, 'danger');
            return;
        }

        if (response.status === 503) {
            showReviewsFeedback(DASHBOARD_TEXT.reviews_service_unavailable, 'warning');
            return;
        }

        if (!response.ok) {
            showReviewsFeedback(DASHBOARD_TEXT.reviews_load_failed, 'danger');
            return;
        }

        const reviews = await response.json().catch(() => null);
        if (!Array.isArray(reviews) || !reviews.every(review => review && typeof review === 'object' && !Array.isArray(review))) {
            showReviewsFeedback(DASHBOARD_TEXT.reviews_bad_response, 'danger');
            return;
        }

        reviewsLoaded = true;

        if (reviews.length === 0) {
            showReviewsFeedback(DASHBOARD_TEXT.no_reviews, 'light');
            return;
        }

        tableBody.innerHTML = reviews.map(review => {
            const rating = review.rating !== null && review.rating !== undefined && review.rating !== ''
                ? Number(review.rating)
                : NaN;
            const ratingLabel = Number.isInteger(rating) && rating >= 1 && rating <= 5
                ? `${rating} / 5`
                : '—';

            return `
                <tr>
                    <td>${reviewField(review.id)}</td>
                    <td class="text-nowrap">${ratingLabel}</td>
                    <td class="text-break">${reviewField(review.comment)}</td>
                    <td>${reviewField(review.booking_id)}</td>
                    <td>${reviewField(review.client_user_id)}</td>
                    <td>${reviewField(review.photographer_id)}</td>
                    <td class="text-nowrap">${reviewCreatedDate(review.created_at)}</td>
                </tr>
            `;
        }).join('');

        document.getElementById('reviews-feedback').hidden = true;
        document.getElementById('reviews-table-container').hidden = false;
    } catch (error) {
        const message = error.name === 'AbortError'
            ? DASHBOARD_TEXT.review_timeout
            : DASHBOARD_TEXT.auth_connection_failed;
        showReviewsFeedback(message, 'warning');
    } finally {
        clearTimeout(timeoutId);
        reviewsLoading = false;
        retryButton.disabled = false;
        retryButton.textContent = @json(__('ui.dashboard.payments.retry'));
    }
}

function showPaymentsFeedback(message, type = 'light') {
    const feedback = document.getElementById('payments-feedback');
    feedback.className = `alert alert-${type} border mb-0`;
    feedback.textContent = message;
    feedback.hidden = false;
    document.getElementById('payments-table-container').hidden = true;
}

function paymentAmount(value) {
    if (value === null || value === undefined || value === '') return '—';
    const amount = Number(value);
    return Number.isFinite(amount) ? amount.toFixed(2) : escapeHTML(String(value));
}

async function loadPayments(forceRefresh = false) {
    if (paymentsLoading || (paymentsLoaded && !forceRefresh)) return;

    paymentsLoading = true;
    const retryButton = document.getElementById('retry-payments-button');
    const tableBody = document.getElementById('payments-table-body');
    const requestController = new AbortController();
    const timeoutId = setTimeout(() => requestController.abort(), 7000);

    retryButton.disabled = true;
    retryButton.textContent = DASHBOARD_TEXT.loading;
    tableBody.replaceChildren();
    showPaymentsFeedback(DASHBOARD_TEXT.loading_payments, 'light');

    try {
        const response = await fetch(`${AUTH_API}/admin/payments`, {
            headers: localizedHeaders({
                'Accept': 'application/json',
                'Authorization': `Bearer ${getToken()}`
            }),
            signal: requestController.signal
        });

        if (response.status === 401) {
            sessionStorage.removeItem('auth_token');
            sessionStorage.removeItem('user');
            window.location.replace('/login');
            return;
        }

        if (response.status === 403) {
            showPaymentsFeedback(DASHBOARD_TEXT.payments_forbidden, 'danger');
            return;
        }

        if (response.status === 503) {
            showPaymentsFeedback(DASHBOARD_TEXT.payment_service_unavailable, 'warning');
            return;
        }

        if (!response.ok) {
            showPaymentsFeedback(DASHBOARD_TEXT.payments_load_failed, 'danger');
            return;
        }

        const payments = await response.json().catch(() => null);
        if (!Array.isArray(payments) || !payments.every(payment => payment && typeof payment === 'object' && !Array.isArray(payment))) {
            showPaymentsFeedback(DASHBOARD_TEXT.payments_bad_response, 'danger');
            return;
        }

        paymentsLoaded = true;

        if (payments.length === 0) {
            showPaymentsFeedback(DASHBOARD_TEXT.no_payments, 'light');
            return;
        }

        tableBody.innerHTML = payments.map(payment => `
            <tr>
                <td>${reviewField(payment.transaction_id)}</td>
                <td>${reviewField(payment.booking_id)}</td>
                <td>${reviewField(payment.client_id)}</td>
                <td class="text-nowrap">${paymentAmount(payment.amount)}</td>
                <td>${reviewField(payment.payment_method)}</td>
                <td>${reviewField(payment.status)}</td>
                <td class="text-nowrap">${reviewCreatedDate(payment.payment_date)}</td>
            </tr>
        `).join('');

        document.getElementById('payments-feedback').hidden = true;
        document.getElementById('payments-table-container').hidden = false;
    } catch (error) {
        const message = error.name === 'AbortError'
            ? DASHBOARD_TEXT.payment_timeout
            : DASHBOARD_TEXT.auth_connection_failed;
        showPaymentsFeedback(message, 'warning');
    } finally {
        clearTimeout(timeoutId);
        paymentsLoading = false;
        retryButton.disabled = false;
        retryButton.textContent = @json(__('ui.dashboard.payments.retry'));
    }
}

function renderAccounts() {
    const tbody = document.getElementById('accounts-table-body');

    const search = document.getElementById('account-search')
        .value.toLowerCase().trim();

    const roleFilter = document.getElementById('account-role-filter').value;
    const statusFilter = document.getElementById('account-status-filter').value;

    const filteredAccounts = accounts.filter(user => {
        const matchesSearch =
            user.name.toLowerCase().includes(search) ||
            user.email.toLowerCase().includes(search);

        const matchesRole =
            roleFilter === 'all' || user.role === roleFilter;

        const active = isActive(user.is_active);

        const matchesStatus =
            statusFilter === 'all' ||
            (statusFilter === 'active' && active) ||
            (statusFilter === 'inactive' && !active);

        return matchesSearch && matchesRole && matchesStatus;
    });

    if (filteredAccounts.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center text-muted py-4">
                ${DASHBOARD_TEXT.no_accounts_found}
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = filteredAccounts.map(user => {
        const active = isActive(user.is_active);

        const statusBadge = active
            ? `<span class="badge bg-success-subtle text-success">${DASHBOARD_TEXT.active}</span>`
            : `<span class="badge bg-secondary-subtle text-secondary">${DASHBOARD_TEXT.inactive}</span>`;

        const roleBadge = user.role === 'photographer'
            ? `<span class="badge bg-info-subtle text-info">${DASHBOARD_TEXT.photographer}</span>`
            : `<span class="badge bg-primary-subtle text-primary">${DASHBOARD_TEXT.client}</span>`;

        return `
            <tr>
                <td class="fw-medium">${escapeHTML(user.name)}</td>
                <td dir="ltr">${escapeHTML(user.email)}</td>
                <td>
                    ${roleBadge}
                </td>
                <td>
                    ${statusBadge}
                </td>
                <td>
                    <div class="d-flex flex-wrap gap-2">

                        <select class="form-select form-select-sm"
                            style="width:140px"
                            onchange="changeUserRole(${user.id}, '${user.role}', this.value)">
                            <option value="client" ${user.role === 'client' ? 'selected' : ''}>
                                ${DASHBOARD_TEXT.client}
                            </option>
                            <option value="photographer" ${user.role === 'photographer' ? 'selected' : ''}>
                                ${DASHBOARD_TEXT.photographer}
                            </option>
                        </select>

                        <button class="btn btn-sm ${active ? 'btn-outline-danger' : 'btn-outline-success'}"
                            onclick="toggleUserStatus(${user.id}, ${active})">
                            ${active ? DASHBOARD_TEXT.deactivate : DASHBOARD_TEXT.activate}
                        </button>

                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

async function changeUserRole(userId, currentRole, newRole) {
    if (currentRole === newRole) return;

    const roleLabel = role => role === 'photographer'
        ? DASHBOARD_TEXT.photographer
        : DASHBOARD_TEXT.client;
    const confirmed = confirm(dashboardText('change_role_confirmation', {
        current: roleLabel(currentRole),
        next: roleLabel(newRole)
    }));

    if (!confirmed) {
        renderAccounts();
        return;
    }

    try {
        const response = await fetch(`${AUTH_API}/admin/users/${userId}/role`, {
            method: 'PATCH',
            headers: localizedHeaders({
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${getToken()}`
            }),
            body: JSON.stringify({ role: newRole })
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || DASHBOARD_TEXT.role_update_failed);
        }

        showMessage(data.message || DASHBOARD_TEXT.role_updated, 'success');
        await loadAccounts();

    } catch (error) {
        showMessage(error.message);
        renderAccounts();
    }
}

async function toggleUserStatus(userId, currentStatus) {
    const action = currentStatus
        ? DASHBOARD_TEXT.deactivate_action
        : DASHBOARD_TEXT.activate_action;

    if (!confirm(dashboardText('account_status_confirmation', { action }))) {
        return;
    }

    try {
        const response = await fetch(`${AUTH_API}/admin/users/${userId}/status`, {
            method: 'PATCH',
            headers: localizedHeaders({
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${getToken()}`
            }),
            body: JSON.stringify({
                is_active: !currentStatus
            })
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || DASHBOARD_TEXT.status_update_failed);
        }

        showMessage(data.message || DASHBOARD_TEXT.account_status_updated, 'success');
        await loadAccounts();

    } catch (error) {
        showMessage(error.message);
    }
}

// Search & filters
document.getElementById('account-search')
    .addEventListener('input', renderAccounts);

document.getElementById('account-role-filter')
    .addEventListener('change', renderAccounts);

document.getElementById('account-status-filter')
    .addEventListener('change', renderAccounts);

document.querySelectorAll('[data-dashboard-section]').forEach(button => {
    button.addEventListener('click', () => {
        const section = button.dataset.dashboardSection;
        openDashboardSection(section);
        if (section === 'reviews') loadReviews();
        if (section === 'payments') loadPayments();
    });
});

document.getElementById('retry-reviews-button')
    .addEventListener('click', () => loadReviews(true));

document.getElementById('retry-payments-button')
    .addEventListener('click', () => loadPayments(true));

document.getElementById('logout-button')
    .addEventListener('click', logoutAdmin);


// Add Photographer
document.getElementById('add-photographer-form')
    .addEventListener('submit', async function (event) {

        event.preventDefault();

        const form = this;
        const submitButton = document.getElementById('add-photographer-submit');
        const messageContainer = document.getElementById('add-photographer-message');

        const formData = new FormData(form);

        submitButton.disabled = true;
        submitButton.textContent = DASHBOARD_TEXT.creating;
        messageContainer.innerHTML = '';

        try {
            const response = await fetch(`${AUTH_API}/admin/photographers`, {
                method: 'POST',
                headers: localizedHeaders({
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${getToken()}`
                }),
                body: formData
            });

            const data = await response.json();

            if (!response.ok) {
                let message = data.message || DASHBOARD_TEXT.photographer_create_failed;

                if (data.errors) {
                    message = Object.values(data.errors).flat().join(' ');
                }

                throw new Error(message);
            }

            messageContainer.innerHTML = `
                <div class="alert alert-success">
                    ${DASHBOARD_TEXT.photographer_created}
                </div>
            `;

            form.reset();

            await loadAccounts();

            setTimeout(() => {
                const modalElement = document.getElementById('addPhotographerModal');
                const modal = bootstrap.Modal.getInstance(modalElement);
                modal?.hide();
                messageContainer.innerHTML = '';
            }, 800);

        } catch (error) {
            messageContainer.innerHTML = `
                <div class="alert alert-danger">
                    ${escapeHTML(error.message)}
                </div>
            `;
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = @json(__('ui.dashboard.modal.create'));
        }
    });

// Verify the stored token and role before showing the dashboard or loading accounts.
authorizeAdminPage().then(authorized => {
    if (authorized) loadAccounts();
});

window.addEventListener('pageshow', event => {
    if (!event.persisted) return;

    document.getElementById('admin-dashboard').hidden = true;
    authorizeAdminPage().then(authorized => {
        if (authorized) loadAccounts();
    });
});
</script>
@endpush
