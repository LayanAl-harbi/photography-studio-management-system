@extends('layouts.app')

@section('title', __('ui.dashboard.title'))
@section('main-class', 'dashboard-main')


@section('content')

<style>
    #dashboard-navigation .nav-link.active {
        background-color: #8C6B4F;
        color: #fff !important;
    }
    .availability-editor { background:linear-gradient(135deg,#fff 0%,#fbf7f1 100%); border:1px solid #e7ddd2; border-radius:14px; }
    .availability-editor .form-control,.availability-editor .form-select { min-height:46px; }
    .availability-editor .time-choice { background:#fff; border:1px solid #e6d9cd; border-radius:10px; padding:10px 12px; }
    .availability-editor .time-choice:focus { border-color:#8C6B4F; box-shadow:0 0 0 .18rem rgba(140,107,79,.14); }
    .availability-editor .range-fields { display:grid; grid-template-columns:1fr auto 1fr; align-items:end; gap:9px; }
    .availability-editor .range-dash { padding-bottom:12px; color:#8C6B4F; font-weight:700; }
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
            <button type="button" class="btn btn-outline-dark" id="payment-dashboard-button">{{ __('ui.dashboard.open_payment_dashboard') }}</button>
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
            <div class="col-12">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">{{ __('ui.dashboard.overview.recent_accounts') }}</h5></div>
                    <div class="list-group list-group-flush" id="recent-accounts-list" aria-live="polite">
                        <div class="list-group-item text-muted">{{ __('ui.dashboard.overview.loading_activity') }}</div>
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
        <div class="mb-4"><h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.bookings') }}</h3><p class="text-muted mb-0">{{ app()->isLocale('ar') ? 'أنشئ حجزًا لعميل مسجل باستخدام باقة وموعد متاحين.' : 'Create a booking for a registered client with an active package and available time.' }}</p></div>
        <div id="admin-bookings-message" class="mb-3" aria-live="polite"></div>
        <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white py-3 fw-bold">{{ app()->isLocale('ar') ? 'إنشاء حجز للعميل' : 'Create a client booking' }}</div><div class="card-body">
            <form id="admin-booking-form" class="row g-3 align-items-end">
                <div class="col-md-3"><label class="form-label" for="admin-booking-client">{{ app()->isLocale('ar') ? 'العميل' : 'Client' }}</label><select class="form-select" id="admin-booking-client" required></select></div>
                <div class="col-md-3"><label class="form-label" for="admin-booking-package">{{ app()->isLocale('ar') ? 'الباقة' : 'Package' }}</label><select class="form-select" id="admin-booking-package" required></select></div>
                <div class="col-md-2"><label class="form-label" for="admin-booking-photographer-name">{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}</label><input class="form-control" id="admin-booking-photographer-name" type="text" readonly placeholder="{{ app()->isLocale('ar') ? 'اختاري الباقة أولاً' : 'Choose a package first' }}"></div>
                <div class="col-md-2"><label class="form-label" for="admin-booking-duration">{{ app()->isLocale('ar') ? 'المدة' : 'Duration' }}</label><select class="form-select" id="admin-booking-duration"><option value="2">2 {{ app()->isLocale('ar') ? 'ساعة' : 'hours' }}</option><option value="4">4 {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</option><option value="6">6 {{ app()->isLocale('ar') ? 'ساعات' : 'hours' }}</option></select></div>
                <div class="col-md-3"><label class="form-label" for="admin-booking-slot">{{ app()->isLocale('ar') ? 'الموعد المتاح' : 'Available time' }}</label><select class="form-select" id="admin-booking-slot" required><option value="">{{ app()->isLocale('ar') ? 'اختاري باقة أولًا' : 'Choose a package first' }}</option></select></div>
                <div class="col-md-1"><button class="btn btn-dark w-100" id="admin-booking-submit" type="submit">{{ app()->isLocale('ar') ? 'إنشاء' : 'Create' }}</button></div>
            </form>
        </div></div>
        <div class="card border-0 shadow-sm"><div class="card-header bg-white py-3 fw-bold">{{ app()->isLocale('ar') ? 'الحجوزات المسجلة' : 'Recorded bookings' }}</div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>ID</th><th>{{ app()->isLocale('ar') ? 'العميل' : 'Client' }}</th><th>{{ app()->isLocale('ar') ? 'الباقة' : 'Package' }}</th><th>{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}</th><th>{{ app()->isLocale('ar') ? 'الموعد' : 'Session time' }}</th><th>{{ app()->isLocale('ar') ? 'الحالة' : 'Status' }}</th></tr></thead><tbody id="admin-bookings-table"><tr><td colspan="6" class="text-muted text-center py-4">{{ app()->isLocale('ar') ? 'افتحي التبويب لتحميل البيانات.' : 'Open this tab to load data.' }}</td></tr></tbody></table></div></div>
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
        <div class="mb-4"><h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.availability') }}</h3><p class="text-muted mb-0">{{ app()->isLocale('ar') ? 'حددي فترات توفر المصور بين 08:00 صباحًا و22:00 مساءً. لا يمكن إضافة فترات متداخلة.' : 'Set a photographer’s available periods between 08:00 AM and 10:00 PM. Overlapping periods are rejected.' }}</p></div>
        <div id="admin-availability-message" class="mb-3" aria-live="polite"></div>
        <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white py-3 fw-bold">{{ app()->isLocale('ar') ? 'إضافة إتاحة' : 'Add availability' }}</div><div class="card-body">
            <form id="admin-availability-form" class="row g-3 align-items-end availability-editor p-3 p-lg-4">
                <div class="col-md-4"><label class="form-label fw-semibold" for="admin-availability-package">{{ app()->isLocale('ar') ? 'الباقة' : 'Package' }}</label><select class="form-select" id="admin-availability-package" required><option value="">{{ app()->isLocale('ar') ? 'اختاري الباقة' : 'Choose a package' }}</option></select></div>
                <div class="col-md-4"><label class="form-label fw-semibold" for="admin-availability-photographer-name">{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}</label><input class="form-control" id="admin-availability-photographer-name" type="text" readonly placeholder="{{ app()->isLocale('ar') ? 'اختاري الباقة أولاً' : 'Choose a package first' }}"></div>
                <fieldset class="col-md-4"><legend class="form-label fw-semibold fs-6">{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session length' }}</legend><div class="btn-group w-100" role="group" aria-label="{{ app()->isLocale('ar') ? 'اختيار مدة الجلسة' : 'Choose session length' }}">@foreach([2,4,6] as $hours)<input class="btn-check" type="radio" name="admin_availability_duration_hours" id="admin-availability-duration-{{ $hours }}" value="{{ $hours }}" required><label class="btn btn-outline-secondary" for="admin-availability-duration-{{ $hours }}">{{ app()->isLocale('ar') ? ([2 => 'ساعتان', 4 => 'أربع ساعات', 6 => 'ست ساعات'][$hours]) : $hours . ' hours' }}</label>@endforeach</div></fieldset>
                <div class="col-md-4"><label class="form-label fw-semibold" for="admin-availability-date">{{ app()->isLocale('ar') ? 'التاريخ' : 'Date' }}</label><input class="form-control" id="admin-availability-date" type="date" min="{{ now()->toDateString() }}" required></div>
                <div class="col-md-9"><label class="form-label fw-semibold">{{ app()->isLocale('ar') ? 'الفترة المتاحة' : 'Available hours' }}</label><div class="range-fields">
                    <div><label class="small text-muted mb-1" for="admin-availability-start">{{ app()->isLocale('ar') ? 'من' : 'From' }}</label><input class="form-control time-choice" id="admin-availability-start" type="time" min="08:00" max="22:00" value="08:00" required></div>
                    <span class="range-dash">—</span>
                    <div><label class="small text-muted mb-1" for="admin-availability-end">{{ app()->isLocale('ar') ? 'إلى' : 'To' }}</label><input class="form-control time-choice" id="admin-availability-end" type="time" min="08:00" max="22:00" value="10:00" required></div>
                </div></div>
                <div class="col-md-3"><button class="btn btn-dark w-100 py-3" id="admin-availability-submit" type="submit">{{ app()->isLocale('ar') ? 'إضافة الفترة' : 'Add period' }} <span aria-hidden="true">＋</span></button></div>
                <div class="col-12 small text-muted pt-0">{{ app()->isLocale('ar') ? 'يمكن إضافة عدة فترات في اليوم نفسه ما دامت لا تتداخل.' : 'You can add multiple periods on the same day as long as they do not overlap.' }}</div>
            </form>
        </div></div>
        <div class="card border-0 shadow-sm"><div class="card-header bg-white py-3 fw-bold">{{ app()->isLocale('ar') ? 'المواعيد القادمة' : 'Upcoming availability' }}</div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>{{ app()->isLocale('ar') ? 'الباقة' : 'Package' }}</th><th>{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}</th><th>{{ app()->isLocale('ar') ? 'مدة الجلسة' : 'Session length' }}</th><th>{{ app()->isLocale('ar') ? 'البداية' : 'Starts' }}</th><th>{{ app()->isLocale('ar') ? 'النهاية' : 'Ends' }}</th><th>{{ app()->isLocale('ar') ? 'الحالة' : 'Status' }}</th></tr></thead><tbody id="admin-availability-table"><tr><td colspan="6" class="text-muted text-center py-4">{{ app()->isLocale('ar') ? 'افتحي التبويب لتحميل البيانات.' : 'Open this tab to load data.' }}</td></tr></tbody></table></div></div>
    </section>

    <section id="section-packages" role="tabpanel" aria-label="{{ __('ui.dashboard.sections.packages') }}" hidden>
        <div class="mb-4"><h3 class="fw-bold mb-1">{{ __('ui.dashboard.sections.packages') }}</h3><p class="text-muted mb-0">{{ app()->isLocale('ar') ? 'أضيفي الباقة وارفي الصورة مباشرة أو استخدمي رابط صورة مباشر.' : 'Create packages and upload a photo directly or provide a direct image URL.' }}</p></div>
        <div id="admin-packages-message" class="mb-3" aria-live="polite"></div>
        <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white py-3 fw-bold">{{ app()->isLocale('ar') ? 'إضافة باقة' : 'Add package' }}</div><div class="card-body">
            <form id="admin-package-form" class="row g-3 align-items-end">
                <div class="col-md-4"><label class="form-label" for="admin-package-name">{{ app()->isLocale('ar') ? 'اسم الباقة' : 'Package name' }}</label><input class="form-control" id="admin-package-name" maxlength="160" required></div>
                <div class="col-md-3"><label class="form-label" for="admin-package-photographer">{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}</label><select class="form-select" id="admin-package-photographer" required></select></div>
                <div class="col-md-2"><label class="form-label" for="admin-package-price">{{ app()->isLocale('ar') ? 'السعر' : 'Price' }}</label><input class="form-control" id="admin-package-price" type="number" min="0" step="0.01" required></div>
                <div class="col-md-6"><label class="form-label" for="admin-package-description">{{ app()->isLocale('ar') ? 'الوصف' : 'Description' }}</label><textarea class="form-control" id="admin-package-description" rows="2" maxlength="5000"></textarea></div>
                <div class="col-md-3"><label class="form-label" for="admin-package-image-url">{{ app()->isLocale('ar') ? 'رابط صورة مباشر (اختياري)' : 'Direct image URL (optional)' }}</label><input class="form-control" id="admin-package-image-url" type="url" maxlength="2048" placeholder="https://example.com/photo.jpg"></div>
                <div class="col-md-3"><label class="form-label" for="admin-package-image">{{ app()->isLocale('ar') ? 'أو ارفعي صورة' : 'Or upload an image' }}</label><input class="form-control" id="admin-package-image" type="file" accept="image/jpeg,image/png,image/webp"><small class="form-text text-muted">{{ app()->isLocale('ar') ? 'JPG أو PNG أو WebP · حتى 5 ميغابايت.' : 'JPG, PNG, or WebP · up to 5 MB.' }}</small></div>
                <div class="col-12"><img id="admin-package-image-preview" alt="{{ app()->isLocale('ar') ? 'معاينة صورة الباقة' : 'Package image preview' }}" hidden style="width:110px;height:76px;object-fit:cover;border-radius:8px;border:1px solid #e6d9cd"></div>
                <div class="col-12"><button class="btn btn-dark px-4" id="admin-package-submit" type="submit">{{ app()->isLocale('ar') ? 'حفظ الباقة' : 'Save package' }}</button></div>
            </form>
        </div></div>
        <div class="card border-0 shadow-sm"><div class="card-header bg-white py-3 fw-bold">{{ app()->isLocale('ar') ? 'الباقات النشطة' : 'Active packages' }}</div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>{{ app()->isLocale('ar') ? 'الباقة' : 'Package' }}</th><th>{{ app()->isLocale('ar') ? 'الصورة' : 'Image' }}</th><th>{{ app()->isLocale('ar') ? 'المصور' : 'Photographer' }}</th><th>{{ app()->isLocale('ar') ? 'السعر' : 'Price' }}</th><th></th></tr></thead><tbody id="admin-packages-table"><tr><td colspan="5" class="text-muted text-center py-4">{{ app()->isLocale('ar') ? 'افتحي التبويب لتحميل البيانات.' : 'Open this tab to load data.' }}</td></tr></tbody></table></div></div>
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
const AUTH_API = `${window.location.origin}/api`;
const BOOKING_API = @json(rtrim((string) config('services.booking_service.url'), '/') . '/api');
const BOOKING_SERVICE_URL = @json(rtrim((string) config('services.booking_service.url'), '/'));
const PAYMENT_SERVICE_URL = @json(rtrim((string) config('services.payment_service.url'), '/'));
const DASHBOARD_TEXT = @json(__('ui.dashboard.js'));
let accounts = [];
let adminPackages = [];
let adminAvailabilityPackages = [];
let adminAvailability = [];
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

async function logoutAdmin(event) {
    const button = event?.currentTarget || document.getElementById('nav-logout-button');
    if (!button || button.disabled) return;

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

async function openHandoff(audience, target, intent = null) {
    const response = await fetch(`${AUTH_API}/profile-handoff`, {
        method: 'POST',
        headers: localizedHeaders({
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${getToken() || ''}`
        }),
        body: JSON.stringify({ audience })
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.code) {
        throw new Error(data.message || 'Could not create a secure service handoff.');
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = target;
    const code = document.createElement('input');
    code.type = 'hidden'; code.name = 'code'; code.value = data.code;
    form.appendChild(code);
    if (intent) {
        const field = document.createElement('input');
        field.type = 'hidden'; field.name = 'intent'; field.value = intent;
        form.appendChild(field);
    }
    document.body.appendChild(form);
    form.submit();
}

document.getElementById('payment-dashboard-button')?.addEventListener('click', async event => {
    event.currentTarget.disabled = true;
    try { await openHandoff('payments_dashboard', `${PAYMENT_SERVICE_URL}/auth/dashboard-handoff`); }
    catch (error) { event.currentTarget.disabled = false; alert(error.message); }
});

function adminApiHeaders(json = false) {
    return localizedHeaders({
        'Accept': 'application/json',
        'Authorization': `Bearer ${getToken() || ''}`,
        ...(json ? { 'Content-Type': 'application/json' } : {})
    });
}

async function adminApiRequest(url, options = {}) {
    const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
    const response = await fetch(url, { ...options, headers: { ...adminApiHeaders(Boolean(options.body) && !isFormData), ...(options.headers || {}) } });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationMessage = data.errors ? Object.values(data.errors).flat().join(' ') : '';
        throw new Error(validationMessage || data.message || `Request failed (${response.status}).`);
    }
    return data;
}

function setAdminMessage(id, message, type = 'danger') {
    const element = document.getElementById(id);
    if (!element) return;
    element.innerHTML = message ? `<div class="alert alert-${type} py-2 mb-0">${escapeHTML(message)}</div>` : '';
}

function fillAccountSelect(selectId, role, prompt) {
    const select = document.getElementById(selectId);
    if (!select) return;
    const available = accounts.filter(user => user.role === role && isActive(user.is_active));
    select.innerHTML = `<option value="">${escapeHTML(prompt)}</option>` + available.map(user =>
        `<option value="${Number(user.id)}">${escapeHTML(user.name)} — ${escapeHTML(user.email)}</option>`
    ).join('');
    select.disabled = available.length === 0;
    if (!available.length) select.innerHTML = `<option value="">${escapeHTML(document.documentElement.lang === 'ar' ? 'لا يوجد حساب نشط' : 'No active accounts')}</option>`;
}

function populateAdminAccountSelects() {
    fillAccountSelect('admin-booking-client', 'client', document.documentElement.lang === 'ar' ? 'اختاري العميل' : 'Choose a client');
    fillAccountSelect('admin-package-photographer', 'photographer', document.documentElement.lang === 'ar' ? 'اختاري المصور' : 'Choose a photographer');
}

function formatAdminDate(value) {
    if (!value) return '—';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '—' : escapeHTML(date.toLocaleString(document.documentElement.lang));
}

async function loadAdminPackages() {
    const body = document.getElementById('admin-packages-table');
    body.innerHTML = `<tr><td colspan="5" class="text-center py-4">${escapeHTML(document.documentElement.lang === 'ar' ? 'جارٍ التحميل…' : 'Loading…')}</td></tr>`;
    try {
        const result = await adminApiRequest(`${BOOKING_API}/packages`);
        adminPackages = result.data || [];
        const photographerById = new Map(accounts.filter(user => user.role === 'photographer').map(user => [Number(user.id), user.name]));
        body.innerHTML = adminPackages.length ? adminPackages.map(pkg => `<tr>
            <td>${escapeHTML(pkg.name)}</td><td>${pkg.image_url ? `<img src="${escapeHTML(pkg.image_url)}" alt="${escapeHTML(pkg.name)}" width="52" height="52" style="object-fit:cover;border-radius:8px" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="text-muted" hidden>—</span>` : '<span class="text-muted">—</span>'}</td><td>${escapeHTML(photographerById.get(Number(pkg.photographer_id)) || `#${pkg.photographer_id}`)}</td>
            <td>${escapeHTML(pkg.price)}</td>
            <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-disable-package="${Number(pkg.id)}">${escapeHTML(document.documentElement.lang === 'ar' ? 'إيقاف' : 'Deactivate')}</button></td></tr>`).join('')
            : `<tr><td colspan="5" class="text-center text-muted py-4">${escapeHTML(document.documentElement.lang === 'ar' ? 'لا توجد باقات نشطة.' : 'No active packages.')}</td></tr>`;
        const packageSelect = document.getElementById('admin-booking-package');
        packageSelect.innerHTML = `<option value="">${escapeHTML(document.documentElement.lang === 'ar' ? 'اختاري الباقة' : 'Choose a package')}</option>` + adminPackages.map(pkg => `<option value="${Number(pkg.id)}">${escapeHTML(pkg.name)} — ${escapeHTML(photographerById.get(Number(pkg.photographer_id)) || `#${pkg.photographer_id}`)} — ${escapeHTML(pkg.price)}</option>`).join('');
        packageSelect.disabled = adminPackages.length === 0;
        document.getElementById('admin-booking-photographer-name').value = '';
    } catch (error) {
        body.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-4">${escapeHTML(error.message)}</td></tr>`;
        setAdminMessage('admin-packages-message', error.message);
    }
}

async function loadAdminAvailability() {
    const body = document.getElementById('admin-availability-table');
    body.innerHTML = `<tr><td colspan="6" class="text-center py-4">${escapeHTML(document.documentElement.lang === 'ar' ? 'جارٍ التحميل…' : 'Loading…')}</td></tr>`;
    try {
        const packageResult = await adminApiRequest(`${BOOKING_API}/packages`);
        adminAvailabilityPackages = packageResult.data || [];
        const packageSelect = document.getElementById('admin-availability-package');
        const photographers = new Map(accounts.filter(user => user.role === 'photographer').map(user => [Number(user.id), user.name]));
        packageSelect.innerHTML = `<option value="">${escapeHTML(document.documentElement.lang === 'ar' ? 'اختاري الباقة' : 'Choose a package')}</option>` + adminAvailabilityPackages.map(pkg =>
            `<option value="${Number(pkg.id)}">${escapeHTML(pkg.name)} — ${escapeHTML(photographers.get(Number(pkg.photographer_id)) || `#${pkg.photographer_id}`)}</option>`
        ).join('');
        packageSelect.disabled = adminAvailabilityPackages.length === 0;
        document.getElementById('admin-availability-photographer-name').value = '';
        const result = await adminApiRequest(`${BOOKING_API}/admin/availability`);
        adminAvailability = result.data || [];
        const packages = new Map(adminAvailabilityPackages.map(pkg => [Number(pkg.id), pkg.name]));
        body.innerHTML = adminAvailability.length ? adminAvailability.map(slot => {
            const status = isActive(slot.is_available) && Number(slot.bookings_count || 0) === 0;
            const duration = Number(slot.duration_hours || 0);
            const durationText = duration ? `${duration} ${document.documentElement.lang === 'ar' ? 'ساعات' : 'hours'}` : (document.documentElement.lang === 'ar' ? 'كل المدد' : 'Any duration');
            return `<tr><td>${escapeHTML(packages.get(Number(slot.package_id)) || (document.documentElement.lang === 'ar' ? 'كل الباقات' : 'All packages'))}</td><td>${escapeHTML(photographers.get(Number(slot.photographer_id)) || `#${slot.photographer_id}`)}</td><td>${escapeHTML(durationText)}</td><td>${formatAdminDate(slot.starts_at)}</td><td>${formatAdminDate(slot.ends_at)}</td><td><span class="badge text-bg-${status ? 'success' : 'secondary'}">${escapeHTML(status ? (document.documentElement.lang === 'ar' ? 'متاح' : 'Available') : (document.documentElement.lang === 'ar' ? 'محجوز' : 'Booked'))}</span></td></tr>`;
        }).join('') : `<tr><td colspan="6" class="text-center text-muted py-4">${escapeHTML(document.documentElement.lang === 'ar' ? 'لا توجد مواعيد قادمة.' : 'No upcoming availability.')}</td></tr>`;
    } catch (error) {
        body.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${escapeHTML(error.message)}</td></tr>`;
        setAdminMessage('admin-availability-message', error.message);
    }
}

async function loadAdminBookings() {
    const body = document.getElementById('admin-bookings-table');
    body.innerHTML = `<tr><td colspan="6" class="text-center py-4">${escapeHTML(document.documentElement.lang === 'ar' ? 'جارٍ التحميل…' : 'Loading…')}</td></tr>`;
    try {
        const result = await adminApiRequest(`${BOOKING_API}/admin/bookings`);
        const clients = new Map(accounts.filter(user => user.role === 'client').map(user => [Number(user.id), user.name]));
        const photographers = new Map(accounts.filter(user => user.role === 'photographer').map(user => [Number(user.id), user.name]));
        const rows = result.data || [];
        body.innerHTML = rows.length ? rows.map(booking => {
            const status = String(booking.status || 'pending').toLowerCase();
            const statusLabel = DASHBOARD_TEXT.booking_statuses[status] || booking.status || 'pending';
            const photographerId = Number(booking.photographer_id || booking.package?.photographer_id || 0);
            return `<tr><td>${Number(booking.id)}</td><td>${escapeHTML(clients.get(Number(booking.client_id)) || `#${booking.client_id}`)}</td><td>${escapeHTML(booking.package?.name || `#${booking.package_id}`)}</td><td>${escapeHTML(photographers.get(photographerId) || (photographerId ? `#${photographerId}` : '—'))}</td><td>${formatAdminDate(booking.starts_at || booking.availability?.starts_at)}${booking.ends_at ? ` – ${formatAdminDate(booking.ends_at)}` : ''}</td><td><span class="badge text-bg-warning">${escapeHTML(statusLabel)}</span></td></tr>`;
        }).join('')
            : `<tr><td colspan="6" class="text-center text-muted py-4">${escapeHTML(document.documentElement.lang === 'ar' ? 'لا توجد حجوزات.' : 'No bookings yet.')}</td></tr>`;
    } catch (error) {
        body.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${escapeHTML(error.message)}</td></tr>`;
    }
}

async function loadSlotsForSelectedPackage() {
    const select = document.getElementById('admin-booking-slot');
    const pkg = adminPackages.find(item => Number(item.id) === Number(document.getElementById('admin-booking-package').value));
    if (!pkg) {
        select.innerHTML = `<option value="">${escapeHTML(document.documentElement.lang === 'ar' ? 'اختاري باقة أولًا' : 'Choose a package first')}</option>`;
        return;
    }
    select.innerHTML = `<option value="">${escapeHTML(document.documentElement.lang === 'ar' ? 'جارٍ تحميل المواعيد…' : 'Loading times…')}</option>`;
    try {
        const duration = Number(document.getElementById('admin-booking-duration').value);
        const result = await adminApiRequest(`${BOOKING_API}/availability?photographer_id=${Number(pkg.photographer_id)}&duration_hours=${duration}`);
        const slots = result.data || [];
        select.innerHTML = slots.length
            ? `<option value="">${escapeHTML(document.documentElement.lang === 'ar' ? 'اختاري الموعد' : 'Choose a time')}</option>` + slots.map(slot => `<option value="${Number(slot.availability_id)}" data-start="${escapeHTML(slot.starts_at)}">${formatAdminDate(slot.starts_at)} – ${formatAdminDate(slot.ends_at)}</option>`).join('')
            : `<option value="">${escapeHTML(DASHBOARD_TEXT.no_available_time_slots)}</option>`;
    } catch (error) {
        select.innerHTML = `<option value="">${escapeHTML(DASHBOARD_TEXT.available_times_load_failed)}</option>`;
    }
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

        populateAdminAccountSelects();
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

function paymentValue(value) {
    const key = typeof value === 'string' ? value.toLowerCase() : '';
    return reviewField(DASHBOARD_TEXT.payment_values[key] || value);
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
                <td>${paymentValue(payment.payment_method)}</td>
                <td>${paymentValue(payment.status)}</td>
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
                            ${DASHBOARD_TEXT.change_status}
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
        if (section === 'bookings') { loadAdminPackages(); loadAdminBookings(); }
        if (section === 'availability') loadAdminAvailability();
        if (section === 'packages') loadAdminPackages();
    });
});

document.getElementById('admin-booking-package').addEventListener('change', () => {
    const pkg = adminPackages.find(item => Number(item.id) === Number(document.getElementById('admin-booking-package').value));
    const photographer = pkg && accounts.find(user => Number(user.id) === Number(pkg.photographer_id) && user.role === 'photographer');
    document.getElementById('admin-booking-photographer-name').value = photographer?.name || '';
    const defaultHours = Number(pkg?.duration) / 60;
    if ([2, 4, 6].includes(defaultHours)) document.getElementById('admin-booking-duration').value = String(defaultHours);
    loadSlotsForSelectedPackage();
});
document.getElementById('admin-booking-duration').addEventListener('change', loadSlotsForSelectedPackage);

document.getElementById('admin-booking-form').addEventListener('submit', async event => {
    event.preventDefault();
    const button = document.getElementById('admin-booking-submit');
    button.disabled = true;
    setAdminMessage('admin-bookings-message', '');
    try {
        const selectedSlot = document.getElementById('admin-booking-slot').selectedOptions[0];
        const result = await adminApiRequest(`${BOOKING_API}/admin/bookings`, {
            method: 'POST',
            body: JSON.stringify({
                client_id: Number(document.getElementById('admin-booking-client').value),
                package_id: Number(document.getElementById('admin-booking-package').value),
                availability_id: Number(document.getElementById('admin-booking-slot').value),
                starts_at: selectedSlot?.dataset.start,
                duration_hours: Number(document.getElementById('admin-booking-duration').value)
            })
        });
        setAdminMessage('admin-bookings-message', result.message || (document.documentElement.lang === 'ar' ? 'تم إنشاء الحجز بحالة قيد الانتظار.' : 'Booking created with pending status.'), 'success');
        document.getElementById('admin-booking-form')?.reset();
        document.getElementById('admin-booking-photographer-name').value = '';
        await Promise.all([loadAdminBookings(), loadAdminPackages()]);
    } catch (error) {
        setAdminMessage('admin-bookings-message', error.message);
        await loadSlotsForSelectedPackage();
    } finally {
        button.disabled = false;
    }
});

document.getElementById('admin-availability-form').addEventListener('submit', async event => {
    event.preventDefault();
    const button = document.getElementById('admin-availability-submit');
    button.disabled = true;
    setAdminMessage('admin-availability-message', '');
    try {
        const date = document.getElementById('admin-availability-date').value;
        const startTime = document.getElementById('admin-availability-start').value;
        const endTime = document.getElementById('admin-availability-end').value;
        const packageId = Number(document.getElementById('admin-availability-package').value || 0);
        const selectedPackage = adminAvailabilityPackages.find(pkg => Number(pkg.id) === packageId);
        if (!selectedPackage) throw new Error(document.documentElement.lang === 'ar' ? 'اختاري الباقة.' : 'Choose a package.');
        const durationHours = Number(document.querySelector('input[name="admin_availability_duration_hours"]:checked')?.value || 0);
        if (!durationHours) throw new Error(document.documentElement.lang === 'ar' ? 'اختاري مدة الجلسة.' : 'Choose a session length.');
        if (!date || !startTime || !endTime) throw new Error(document.documentElement.lang === 'ar' ? 'اختاري التاريخ والوقت.' : 'Choose a date and time.');
        if (startTime < '08:00' || endTime > '22:00' || startTime >= endTime) throw new Error(document.documentElement.lang === 'ar' ? 'اختاري فترة بين 08:00 و22:00.' : 'Choose a time range between 08:00 and 22:00.');
        const result = await adminApiRequest(`${BOOKING_API}/admin/availability`, {
            method: 'POST',
            body: JSON.stringify({
                photographer_id: Number(selectedPackage.photographer_id),
                package_id: packageId,
                duration_hours: durationHours,
                starts_at: `${date} ${startTime}:00`,
                ends_at: `${date} ${endTime}:00`
            })
        });
        setAdminMessage('admin-availability-message', result.message || (document.documentElement.lang === 'ar' ? 'تمت إضافة الموعد.' : 'Availability added.'), 'success');
        document.getElementById('admin-availability-form')?.reset();
        document.getElementById('admin-availability-photographer-name').value = '';
        await loadAdminAvailability();
    } catch (error) {
        setAdminMessage('admin-availability-message', error.message);
    } finally {
        button.disabled = false;
    }
});

document.getElementById('admin-availability-package').addEventListener('change', event => {
    const packageId = Number(event.currentTarget.value || 0);
    const selectedPackage = adminAvailabilityPackages.find(pkg => Number(pkg.id) === packageId);
    const photographer = selectedPackage && accounts.find(user =>
        Number(user.id) === Number(selectedPackage.photographer_id) && user.role === 'photographer'
    );
    document.getElementById('admin-availability-photographer-name').value = photographer?.name || '';
});

document.getElementById('admin-package-image').addEventListener('change', event => {
    const preview = document.getElementById('admin-package-image-preview');
    const file = event.currentTarget.files?.[0];
    preview.hidden = !file;
    preview.removeAttribute('src');
    if (file && file.type.startsWith('image/')) {
        preview.src = URL.createObjectURL(file);
    }
});

document.getElementById('admin-package-form').addEventListener('submit', async event => {
    event.preventDefault();
    const button = document.getElementById('admin-package-submit');
    button.disabled = true;
    setAdminMessage('admin-packages-message', '');
    try {
        const imageFile = document.getElementById('admin-package-image').files?.[0];
        const imageUrl = document.getElementById('admin-package-image-url').value.trim();
        let body;
        if (imageFile) {
            if (imageFile.size > 5 * 1024 * 1024) throw new Error(document.documentElement.lang === 'ar' ? 'حجم الصورة يجب ألا يتجاوز 5 ميغابايت.' : 'Image size must be 5 MB or less.');
            body = new FormData();
            body.append('name', document.getElementById('admin-package-name').value.trim());
            body.append('photographer_id', document.getElementById('admin-package-photographer').value);
            body.append('price', document.getElementById('admin-package-price').value);
            body.append('description', document.getElementById('admin-package-description').value.trim());
            if (imageUrl) body.append('image_url', imageUrl);
            body.append('image', imageFile);
        } else {
            body = JSON.stringify({
                name: document.getElementById('admin-package-name').value.trim(),
                photographer_id: Number(document.getElementById('admin-package-photographer').value),
                price: Number(document.getElementById('admin-package-price').value),
                description: document.getElementById('admin-package-description').value.trim() || null,
                image_url: imageUrl || null
            });
        }
        const result = await adminApiRequest(`${BOOKING_API}/packages`, {
            method: 'POST',
            body
        });
        setAdminMessage('admin-packages-message', result.message || (document.documentElement.lang === 'ar' ? 'تم حفظ الباقة.' : 'Package saved.'), 'success');
        document.getElementById('admin-package-form')?.reset();
        document.getElementById('admin-package-image-preview').hidden = true;
        document.getElementById('admin-package-image-preview').removeAttribute('src');
        await loadAdminPackages();
    } catch (error) {
        setAdminMessage('admin-packages-message', error.message);
    } finally {
        button.disabled = false;
    }
});

document.getElementById('admin-packages-table').addEventListener('click', async event => {
    const button = event.target.closest('[data-disable-package]');
    if (!button) return;
    button.disabled = true;
    try {
        await adminApiRequest(`${BOOKING_API}/packages/${Number(button.dataset.disablePackage)}`, { method: 'DELETE' });
        setAdminMessage('admin-packages-message', document.documentElement.lang === 'ar' ? 'تم إيقاف الباقة.' : 'Package deactivated.', 'success');
        await loadAdminPackages();
    } catch (error) {
        button.disabled = false;
        setAdminMessage('admin-packages-message', error.message);
    }
});

document.getElementById('retry-reviews-button')
    .addEventListener('click', () => loadReviews(true));

document.getElementById('retry-payments-button')
    .addEventListener('click', () => loadPayments(true));

document.getElementById('nav-logout-button')
    ?.addEventListener('click', logoutAdmin);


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

            form?.reset();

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
