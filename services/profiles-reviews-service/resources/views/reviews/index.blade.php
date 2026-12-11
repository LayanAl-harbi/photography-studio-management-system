<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ __('messages.atelier_frame_photographer_reviews') }}</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ app()->getLocale() == 'ar' ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">

<style>
:root {
    --blue: #c9def6;
    --ink: #34241e;
    --brown: #583522;
    --cream: #faf7f1;
    --sand: #e9d9c8;
    --paper: #f0e5d7;
    --line: #e6d9cd;
}

* {
    box-sizing: border-box;
}

body {
    background: var(--cream);
    color: var(--ink);
    font-family: 'DM Sans', Arial, sans-serif;
    font-size: 14px;
}

h1, h2, h3, h4, .serif {
    font-family: 'Playfair Display', Georgia, serif;
}

.site {
    width: 100%;
    max-width: none;
    min-height: 100vh;
    margin: 0;
    background: #e9f1f9;
    display: flex;
    flex-direction: column;
}

.site .navbar {
    background: var(--blue);
    padding: 16px clamp(20px, 4vw, 72px);
    min-height: 80px;
}

.brand {
    font: italic 29px/1 'Playfair Display', Georgia, serif;
    color: var(--brown);
    text-decoration: none;
}

.brand small {
    display: block;
    font: 600 9px 'DM Sans', sans-serif;
    letter-spacing: 3px;
    margin-top: 6px;
}

.nav-link {
    font-size: 10px;
    letter-spacing: 1.2px;
    font-weight: 700;
    text-transform: uppercase;
    color: #463a35 !important;
}

.nav-link:hover,
.nav-link.active {
    color: #8c5c43 !important;
}

.nav-btn {
    font-size: 11px !important;
    border: 1px solid #816451 !important;
    border-radius: 0 !important;
    padding: 8px 14px !important;
}

.eyebrow {
    font-size: 10px;
    letter-spacing: 2.8px;
    text-transform: uppercase;
    font-weight: 700;
    color: #927460;
}

.btn-brown {
    background: var(--brown);
    color: white;
    border-radius: 30px;
    padding: 13px 26px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: .5px;
    border: 1px solid var(--brown);
}

.btn-brown:hover {
    background: #79513b;
    color: white;
}

.section {
    flex: 1;
    padding: 75px 7%;
}

.section-title {
    font-size: clamp(36px, 4vw, 54px);
    line-height: 1.1;
}

.section-intro {
    line-height: 1.8;
    color: #85756a;
    max-width: 530px;
}

.soft-blue {
    background: #e9f1f9;
}

.form-select,
.form-control {
    border-color: #d9c9b9;
    border-radius: 0;
    font-size: 13px;
    min-height: 43px;
}

.form-control:focus,
.form-select:focus {
    border-color: #806b5d;
    box-shadow: 0 0 0 .15rem #b5d6ee60;
}

.form-panel {
    background: #fffaf4;
    border: 1px solid #e8d9cb;
    padding: 30px;
    box-shadow: 7px 7px 0 #dfd0bf;
}

.rating-button {
    border: 0;
    background: none;
    font-size: 38px;
    color: #cdbeb0;
    padding: 0 3px;
    line-height: 1.1;
    transition: transform .1s;
}

.rating-button:hover {
    transform: scale(1.12);
}

.rating-button.selected {
    color: #af7d44;
}

.footer {
    background: #c9def6;
    padding: 42px 7%;
    text-align: center;
}

.footer .brand {
    font-size: 33px;
}

.notice {
    background: #ffffffb5;
    border-left: 3px solid #9abedc;
    padding: 13px 15px;
    color: #574a42;
    font-size: 12px;
}

.toast-box {
    position: fixed;
    right: 24px;
    bottom: 24px;
    background: #503223;
    color: white;
    padding: 16px 24px;
    z-index: 9999;
    display: none;
    box-shadow: 0 10px 25px #0003;
}

@media(max-width:767px) {
    .section {
        padding: 55px 6%;
    }

    .form-panel {
        padding: 20px;
    }
}
</style>
<link rel="stylesheet" href="{{ asset('studio-language.css') }}">
</head>

<body>
<div class="site" id="home">

@include('partials.navbar')

<section class="section soft-blue" id="write-review">
    <div class="row g-5 align-items-start">
        <div class="col-lg-5">
            <div class="eyebrow mb-3">
                {{ __('messages.your_experience_matters_2') }}
            </div>

            <h2 class="section-title">
                {{ __('messages.leave_a') }} <em>{{ __('messages.little_love_note') }}</em>
            </h2>

            <p class="section-intro mt-4">
                {{ app()->getLocale() === 'ar'
                    ? 'هل حجزت باقة معنا؟ رأيك يصنع فرقًا. اختر حجزك المؤكد، وقيّم المصور، وشاركنا تجربتك.'
                    : 'Purchased a package with us? Your feedback makes a difference. Select your booked package, rate your photographer, and tell us about your experience.' }}
            </p>

            <div class="notice mt-4">
                {{ app()->getLocale() === 'ar'
                    ? 'يمكن للعملاء الذين قاموا بشراء باقة تصوير إرسال تقييمهم مباشرة.'
                    : 'Clients who have purchased a photography package can submit a review directly.' }}
            </div>

            <div
                class="mt-5 serif"
                style="font-style:italic;font-size:26px;color:#624332">
                {{ __('messages.thank_you_for_being_part_of_our_story') }}
            </div>
        </div>

        <div class="col-lg-7">
            <form id="reviewForm" class="form-panel">
                <div class="eyebrow mb-3">
                    {{ __('messages.your_review_card') }}
                </div>

                <h3 style="font-size:31px" class="mb-4">
                    {{ __('messages.how_was_your_session') }}
                </h3>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label
                            class="form-label fw-semibold"
                            for="clientName">
                            {{ __('messages.your_name') }}
                        </label>

                        <input
                            class="form-control"
                            id="clientName"
                            maxlength="60"
                            value="{{ session('auth_user_name', '') }}"
                            placeholder="{{ __('messages.e_g_sarah_a') }}"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label
                            class="form-label fw-semibold"
                            for="bookingSelect">
                            {{ app()->getLocale() === 'ar' ? 'الحجز المؤكد' : 'Booked package' }}
                        </label>

                        <select
                            id="bookingSelect"
                            class="form-select"
                            required>
                            <option value="">
                                {{ __('messages.select_your_booking') }}
                            </option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label
                            class="form-label fw-semibold"
                            for="photographerSelect">
                            {{ __('messages.photographer_2') }}
                        </label>

                        <select
                            class="form-select"
                            id="photographerSelect"
                            disabled
                            required>
                            <option value="">
                                {{ app()->getLocale() === 'ar' ? 'اختر حجزك أولاً' : 'Select a booking first' }}
                            </option>
                        </select>

                        <div class="form-text">
                            {{ __('messages.automatically_selected_based_on_your_booking') }} <a id="bookingPhotographerLink" hidden>{{ __('messages.view_photographer_profile') }}</a>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold d-block">
                            {{ __('messages.your_rating_2') }}
                        </label>

                        <div
                            id="ratingStars"
                            class="d-flex"
                            role="group"
                            aria-label="{{ __('messages.choose_a_rating_from_1_to_5_stars_2') }}">

                            <button
                                type="button"
                                class="rating-button"
                                data-value="1"
                                aria-label="{{ __('messages.1_star_2') }}">★</button>

                            <button
                                type="button"
                                class="rating-button"
                                data-value="2"
                                aria-label="{{ __('messages.2_stars_2') }}">★</button>

                            <button
                                type="button"
                                class="rating-button"
                                data-value="3"
                                aria-label="{{ __('messages.3_stars_2') }}">★</button>

                            <button
                                type="button"
                                class="rating-button"
                                data-value="4"
                                aria-label="{{ __('messages.4_stars_2') }}">★</button>

                            <button
                                type="button"
                                class="rating-button"
                                data-value="5"
                                aria-label="{{ __('messages.5_stars_2') }}">★</button>
                        </div>

                        <div class="form-text" id="ratingLabel">
                            {{ __('messages.choose_your_stars') }}
                        </div>
                    </div>

                    <div class="col-12">
                        <label
                            class="form-label fw-semibold"
                            for="comment">
                            {{ __('messages.your_experience') }}
                        </label>

                        <textarea
                            class="form-control"
                            id="comment"
                            rows="5"
                            maxlength="650"
                            minlength="10"
                            placeholder="{{ __('messages.tell_us_about_the_moments_you_loved') }}"
                            required></textarea>
                    </div>

                    <div class="col-12">
                        <button
                            class="btn btn-brown mt-2"
                            type="submit">
                            {{ __('messages.publish_my_review') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<footer class="footer">
    <a class="brand d-inline-block" href="#home">
        Atelier Frame
        <small>{{ __('messages.photography_studio') }}</small>
    </a>

    <p class="mt-3 mb-1">
        {{ __('messages.a_little_bit_of_magic_in_every_frame') }}
    </p>

    <div class="small" style="color:#6b5a4e">
        {{ __('messages.user_profiles_reviews_service_cs383_group_5_dana_aljehani') }}
    </div>
</footer>

</div>

<div id="toast" class="toast-box" role="status" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const $ = id => document.getElementById(id);
const clean = value => String(value ?? '').replace(/[&<>"']/g,
    c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

const photographers = @json($photographers ?? []);
const photographerBase = @json(url("/photographer/profile"));

let reviews = @json($reviews);
let bookings = [];
let rating = 0;
let toastTimer;
const existingIds = new Set(reviews.map(r => Number(r.booking_id)));

function resolvePhotographerName(booking) {
    if (booking?.photographer_name) return booking.photographer_name;
    const id = Number(booking?.photographer_id || 0);
    return photographers.find(p => Number(p.id) === id)?.name || `${@json(__('messages.photographer_3'))}${id}`;
}

function populateBookings() {
    const select = $('bookingSelect');
    select.innerHTML = '<option value="">{{ __('messages.select_your_booking') }}</option>';
    const unreviewed = bookings.filter(b => !existingIds.has(Number(b.id)));
    unreviewed.forEach(b => {
        const label = b.package_name
            ? `${@json(__('messages.booking'))}${b.id} · ${b.package_name}`
            : `${@json(__('messages.booking'))}${b.id}`;
        select.add(new Option(label, String(b.id)));
    });
    if (!unreviewed.length) {
        select.options[0].text = @json(app()->getLocale() === 'ar' ? 'لا توجد حجوزات متاحة للتقييم' : 'No purchased bookings available');
    }
}

async function loadBookings() {
    try {
        const response = await fetch('{{ url('/reviews/available-bookings') }}',
            {headers:{Accept:'application/json'}, credentials:'same-origin'});
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || @json(__('messages.could_not_load_bookings')));
        bookings = Array.isArray(data) ? data : [];
    } catch (error) {
        bookings = [];
        console.warn(error.message);
    }
    populateBookings();
}

$('bookingSelect').addEventListener('change', () => {
    const b = bookings.find(x => String(x.id) === $('bookingSelect').value);
    $('bookingPhotographerLink').hidden = !b;
    if (b) $('bookingPhotographerLink').href = `${photographerBase}/${Number(b.photographer_id)}`;
    $('photographerSelect').innerHTML = b ?
        `<option value="${Number(b.photographer_id)}">${clean(resolvePhotographerName(b))}</option>` :
        '<option value="">{{ app()->getLocale() === "ar" ? "اختر حجزك أولاً" : "Select a booking first" }}</option>';
});

document.querySelectorAll('.rating-button').forEach(button => button.addEventListener('click', () => {
    rating = Number(button.dataset.value);
    document.querySelectorAll('.rating-button').forEach(star => {
        const value = Number(star.dataset.value);
        star.classList.toggle('selected',value<=rating);
        star.setAttribute('aria-pressed',String(value===rating));
    });
    $('ratingLabel').textContent = `${rating} ${@json(__('messages.out_of_5_stars'))}`;
}));

$('reviewForm').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const booking = bookings.find(b => String(b.id) === $('bookingSelect').value);
    const comment = $('comment').value.trim();
    if (!booking) return notify(@json(app()->getLocale() === 'ar' ? 'يرجى اختيار حجز مؤكد أولاً' : 'Select a purchased booking first'));
    if (!rating) return notify(@json(__('messages.choose_a_star_rating_first')));
    if ($('clientName').value.trim().length<2 || comment.length<10)
        return notify(@json(__('messages.please_enter_a_name_and_a_comment_of_at_least_10_characters')));
    if (existingIds.has(Number(booking.id))) return notify(@json(__('messages.this_booking_has_already_been_reviewed')));

    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
        const response = await fetch('{{ url('/reviews/submit') }}', {
            method:'POST', credentials:'same-origin',
            headers:{'Content-Type':'application/json','Accept':'application/json',
                     'X-CSRF-TOKEN':'{{ csrf_token() }}'},
            body:JSON.stringify({booking_id:Number(booking.id),
                photographer_id:Number(booking.photographer_id),rating,comment})
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || @json(__('messages.review_could_not_be_saved')));
        reviews.unshift(result);
        existingIds.add(Number(result.booking_id));
        form?.reset();
        rating=0;
        document.querySelectorAll('.rating-button').forEach(x=>{
            x.classList.remove('selected'); x.setAttribute('aria-pressed','false');
        });
        $('ratingLabel').textContent=@json(__('messages.choose_your_stars'));
        $('photographerSelect').innerHTML='<option value="">{{ app()->getLocale() === "ar" ? "اختر حجزك أولاً" : "Select a booking first" }}</option>';
        $('bookingPhotographerLink').hidden = true;
        populateBookings();
        notify(@json(__('messages.thank_you_your_review_has_been_published')));
    } catch(error) {notify(error.message || @json(__('messages.could_not_save_review_please_try_again')));}
    finally {submit.disabled=false;}
});

function notify(message) {
    const toast = $('toast');
    toast.textContent=message; toast.style.display='block';
    clearTimeout(toastTimer);
    toastTimer=setTimeout(()=>toast.style.display='none',3600);
}

loadBookings();
</script>

</body>
</html>