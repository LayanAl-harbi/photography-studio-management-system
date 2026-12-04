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
    background: #826a5e;
    color: var(--ink);
    font-family: 'DM Sans', Arial, sans-serif;
    font-size: 14px;
}

h1, h2, h3, h4, .serif {
    font-family: 'Playfair Display', Georgia, serif;
}

/* Full-width responsive layout */
.site {
    width: 100%;
    max-width: none;
    min-height: 100vh;
    margin: 0;
    background: var(--cream);
    box-shadow: none;
    overflow: hidden;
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

.hero {
    padding: 72px 7% 68px;
    background: #fffcf8;
    position: relative;
}

.hero h1 {
    font-size: clamp(43px, 5.4vw, 78px);
    line-height: 1.06;
    letter-spacing: -2px;
    max-width: 570px;
}

.hero h1 em {
    font-weight: 400;
    color: #9d7b69;
}

.hero-copy {
    max-width: 430px;
    line-height: 1.9;
    color: #776961;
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

.btn-outline-brown {
    background: transparent;
    color: var(--brown);
    border: 1px solid #a58c7d;
    border-radius: 30px;
    padding: 13px 26px;
    font-size: 12px;
}

.btn-outline-brown:hover {
    background: #f2e5d7;
}

.hero-art {
    height: 400px;
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
}

.photo-big {
    width: 76%;
    height: 340px;
    object-fit: cover;
    transform: rotate(-4deg);
    border: 9px solid white;
    box-shadow: 0 20px 50px #462d2430;
}

.photo-small {
    position: absolute;
    right: -5%;
    bottom: 4px;
    width: 44%;
    height: 180px;
    object-fit: cover;
    transform: rotate(8deg);
    border: 8px solid white;
    box-shadow: 0 12px 25px #321e1530;
}

.stamp {
    position: absolute;
    left: -1%;
    bottom: 13px;
    width: 120px;
    height: 120px;
    border: 1px dashed var(--brown);
    border-radius: 100%;
    background: #fbf2e7f2;
    display: grid;
    place-content: center;
    text-align: center;
    transform: rotate(-12deg);
    font-family: Georgia, serif;
    font-size: 17px;
    font-style: italic;
}

.ribbon {
    padding: 13px 0;
    background: #f2e7db;
    border-block: 1px solid #e1d3c4;
    overflow: hidden;
    white-space: nowrap;
    font-family: Georgia, serif;
    font-style: italic;
    color: #6e5142;
    font-size: 14px;
}

.ribbon span {
    padding: 0 28px;
}

.section {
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

.photographer-card {
    background: #f0e3d5;
    padding: 12px;
    position: relative;
    transition: transform .2s;
    height: 100%;
}

.photographer-card:hover {
    transform: translateY(-5px);
}

.photographer-card img {
    height: 238px;
    width: 100%;
    object-fit: cover;
}

.photographer-card .name {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 24px;
    margin-bottom: 2px;
}

.photographer-card .specialty {
    color: #856d5c;
    font-size: 12px;
}

.card-blue {
    background: #c9dff4;
}

.card-deep {
    background: #dcc6ac;
}

.card-actions {
    border-top: 1px solid #a18e7b40;
    padding-top: 15px;
    margin-top: 14px;
}

.text-link {
    color: #4f3324;
    text-decoration: none;
    font-weight: 700;
    font-size: 12px;
    border-bottom: 1px solid #a17d68;
    padding-bottom: 3px;
}

.stars {
    color: #aa773d;
    letter-spacing: 2px;
    font-size: 19px;
}

.star-small {
    font-size: 15px;
}

.review-area {
    background: #f3ecd9;
    position: relative;
    overflow: hidden;
    background-image:
        linear-gradient(#cbbba855 1px, transparent 1px),
        linear-gradient(90deg, #cbbba855 1px, transparent 1px);
    background-size: 34px 34px;
}

.review-area:before {
    content: '';
    display: block;
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 17px;
    background: repeating-linear-gradient(
        115deg,
        var(--blue) 0 22px,
        transparent 22px 40px
    );
    opacity: .95;
}

.review-wrap {
    position: relative;
    z-index: 1;
}

.review-top {
    text-align: center;
}

.review-kicker {
    font-size: 10px;
    letter-spacing: 2.8px;
    text-transform: uppercase;
    font-weight: 700;
    color: #6a564a;
    margin-bottom: 14px;
}

.review-title {
    font-size: clamp(56px, 7vw, 100px);
    font-weight: 700;
    letter-spacing: -2px;
    line-height: .92;
    color: var(--brown);
    margin: 0;
}

.review-title em {
    color: #8b6d5c;
    font-style: italic;
    font-weight: 400;
}

.review-subtitle {
    font-size: 15px;
    color: #6c5a4f;
    max-width: 520px;
    margin: 20px auto 0;
    line-height: 1.8;
}

.review-filters {
    max-width: 730px;
    margin: 30px auto 36px;
}

.review-filters .form-select {
    background: #fffdf8;
    border: 2px solid #886854;
    min-height: 50px;
    border-radius: 4px;
    font-size: 14px;
    color: #3e2b23;
    padding-left: 16px;
    padding-right: 42px;
    box-shadow: none;
}

.review-filters .form-select:focus {
    border-color: #715444;
    box-shadow: 0 0 0 .2rem #c9def655;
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

.review-card {
    background: #fcfbf7;
    padding: 30px 26px 24px;
    border: 3px solid #6f8ea3;
    box-shadow: 8px 8px 0 #d6c4b4;
    height: 100%;
    position: relative;
    transform: rotate(-1deg);
}

.review-card.alt-rotate {
    transform: rotate(1deg);
}

.review-card:before {
    content: '“';
    position: absolute;
    right: 18px;
    top: -8px;
    font: 74px Georgia, serif;
    color: #cfdfef;
}

.review-card p {
    line-height: 1.8;
    color: #4f4038;
    min-height: 88px;
    font-size: 14px;
}

.review-meta {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12px;
    margin-top: 18px;
}

.review-name {
    font-weight: 800;
    font-size: 16px;
    color: #3d2d25;
}

.review-for,
.review-date {
    font-size: 12px;
    color: #8a7768;
}

.avatar {
    display: none;
}

.paper-section {
    background: #563322;
    color: #fff8ef;
    position: relative;
    padding: 72px 7%;
}

.paper-section h2 {
    font-size: clamp(34px, 4vw, 53px);
}

.mini-notes {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin: 30px 0;
}

.note {
    background: #e1d7cb;
    color: #422e22;
    padding: 25px 20px;
    min-height: 150px;
    transform: rotate(-2deg);
    box-shadow: 0 7px 15px #2a170f30;
}

.note:nth-child(2) {
    background: #c6dff7;
    transform: rotate(2deg);
}

.note:nth-child(3) {
    background: #f5e9c2;
    transform: rotate(-1deg);
}

.note strong {
    font-family: Georgia, serif;
    font-style: italic;
    font-weight: 400;
    font-size: 20px;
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

.chip {
    background: #e8f2fc;
    border-radius: 20px;
    padding: 5px 12px;
    font-size: 11px;
    color: #604a3a;
    font-weight: 600;
}

.notice {
    background: #e8f1fb;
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

.empty {
    background: #fffdf8;
    padding: 34px;
    text-align: center;
    color: #72645b;
    border: 2px solid #b7a08e;
    max-width: 540px;
    margin: 0 auto;
}

@media(max-width:991px) {
    .hero {
        padding: 55px 6%;
    }

    .hero-art {
        height: 320px;
    }

    .photo-big {
        height: 270px;
    }

    .photo-small {
        height: 140px;
    }

    .hero h1 {
        font-size: 54px;
    }
}

@media(max-width:767px) {
    .site {
        margin: 0;
    }

    .hero {
        padding: 45px 6%;
    }

    .hero h1 {
        font-size: 46px;
    }

    .hero-art {
        margin-top: 30px;
        height: 300px;
    }

    .photo-big {
        height: 265px;
    }

    .section {
        padding: 55px 6%;
    }

    .mini-notes {
        grid-template-columns: 1fr;
    }

    .note {
        min-height: 100px;
    }

    .paper-section {
        padding: 55px 6%;
    }

    .form-panel {
        padding: 20px;
    }

    .photographer-card img {
        height: 270px;
    }
}

/* Reviews: exact layout of the scrapbook/pink reference, recolored for Atelier Frame */

.review-area.section {
    padding: 80px 15px;
    background: #f9f2dc;
    background-image:
        linear-gradient(#b5a48140 1px, transparent 1px),
        linear-gradient(90deg, #b5a48140 1px, transparent 1px);
    background-size: 36px 36px;
    position: relative;
    overflow: hidden;
}

.review-area:before {
    height: 18px;
    background: repeating-linear-gradient(
        115deg,
        #c9def6 0 22px,
        transparent 22px 40px
    );
    opacity: 1;
}

.review-area .review-wrap {
    max-width: 1120px;
    margin: 0 auto;
    position: relative;
}

.review-area .review-top {
    text-align: center;
}

.review-area .review-kicker {
    font-size: 12px;
    letter-spacing: 2.5px;
    font-weight: 800;
    color: #583522;
    margin-bottom: 16px;
}

.review-area .review-title {
    font-family: 'DM Sans', sans-serif;
    font-weight: 800;
    line-height: .97;
    letter-spacing: -2px;
    font-size: clamp(42px, 7vw, 79px);
    color: #583522;
    margin: 0;
}

.review-area .review-title em {
    font-family: 'Playfair Display', serif;
    font-style: italic;
    font-weight: 600;
    color: #91715e;
}

.review-area .review-subtitle {
    font-size: 16px;
    color: #493a31;
    margin: 16px auto 0;
    max-width: 680px;
    line-height: 1.5;
}

.review-area .review-filters {
    max-width: 580px;
    margin: 25px auto 37px;
}

.review-area .review-filters .form-select {
    height: 43px;
    min-height: 43px;
    font-size: 13px;
    padding: 6px 36px 6px 12px;
    background-color: #fff;
    border: 2px solid #735b49;
    border-radius: 3px;
    color: #34241e;
    box-shadow: none;
}

.review-area .review-filters .form-select:focus {
    border-color: #789ebc;
    box-shadow: 0 0 0 .2rem #c9def655;
}

.review-area .review-card {
    background: #fff;
    border: 3px solid #745a47;
    box-shadow: 6px 6px 0 #c9def6;
    padding: 23px;
    min-height: 190px;
    height: 100%;
    transform: rotate(.5deg);
    position: relative;
}

.review-area .review-card.alt-rotate {
    transform: rotate(-.5deg);
}

.review-area .review-card:before {
    content: none;
}

.review-area .review-card .stars {
    color: #a7794e;
    letter-spacing: 2px;
    font-size: 22px;
    line-height: 1.4;
    margin-bottom: 0 !important;
}

.review-area .review-card p {
    font-size: 14px;
    line-height: 1.6;
    min-height: 0;
    margin-top: 16px !important;
    margin-bottom: 18px;
    color: #46382f;
}

.review-area .review-meta {
    margin-top: auto;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 8px;
}

.review-area .review-name {
    font-size: 14px;
    font-weight: 800;
    color: #34241e;
}

.review-area .review-for,
.review-area .review-date {
    font-size: 12px;
    color: #806c5c;
}

.review-area .review-card {
    display: flex;
    flex-direction: column;
}

.review-area #reviewGrid {
    --bs-gutter-x: 1.5rem;
    --bs-gutter-y: 1.5rem;
}

@media(max-width:767px) {
    .review-area.section {
        padding: 55px 15px;
    }

    .review-area .review-title {
        letter-spacing: -1px;
    }

    .review-area .review-filters {
        margin: 25px auto 37px;
    }
}

/* Refined hero and continuous horizontal film strip */
.hero { background: #faf7f1; }
.hero h1 { font-size: clamp(38px, 4.6vw, 68px); max-width: 690px; }
.hero-art { isolation: isolate; }
.hero-art::before { content: ''; position: absolute; inset: 8% 10% 3% 5%; background: #c9def6; border-radius: 48% 48% 8% 8%; z-index: -1; }
.photo-big { width: 66%; height: 350px; border: 8px solid #fff; border-radius: 48% 48% 3px 3px; transform: none; }
.photo-small { right: 0; bottom: 0; width: 45%; transform: rotate(-7deg); }
.stamp { left: 3%; bottom: 0; background: #f0e5d7; }
 .film-strip { padding: 12px 0; background: #c9def6; border-block: 1px solid #b4cce4; }
.film-window { overflow: hidden; background: #583522; padding: 26px 0; position: relative; border-block: 3px solid #89654d; }
.film-window::before, .film-window::after { content: ''; position: absolute; left: 0; right: 0; height: 12px; background: repeating-linear-gradient(90deg,#c9def6 0 13px,transparent 13px 27px); z-index: 1; }
.film-window::before { top: 6px; }
.film-window::after { bottom: 6px; }
.film-track { display: flex; width: max-content; animation: film-scroll 52s linear infinite; }
.film-group { display: flex; flex-shrink: 0; }
.film-frame { position: relative; flex: none; width: clamp(200px, 19vw, 320px); height: clamp(160px, 15vw, 230px); margin: 0; padding: 0 5px; }
.film-frame img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: center 45%; border-radius: 7px; border: 2px solid #d9c3aa; }
.film-frame figcaption { position: absolute; bottom: 9px; left: 14px; padding: 5px 10px; background: #c9def6; color: #34241e; font-size: 11px; font-weight: 600; }
.film-strip:hover .film-track, .film-strip:focus-within .film-track { animation-play-state: paused; }
@keyframes film-scroll { from { transform: translateX(0); } to { transform: translateX(-50%); } }
.review-area .review-card { transition: transform .28s ease, box-shadow .28s ease; }
@media (hover: hover) and (pointer: fine) {
    .review-area .review-card:hover { transform: translateY(-7px) rotate(0) scale(1.025); box-shadow: 9px 11px 0 #a9c9e9; z-index: 2; }
}
@media (prefers-reduced-motion: reduce) { .review-area .review-card { transition: none; } .review-area .review-card:hover { transform: none; } }
@media (max-width: 991px) { .photo-big { height: 270px; } .hero-art { margin-top: 12px; } }
@media (prefers-reduced-motion: reduce) { .film-track { animation: none; } .film-window { overflow-x: auto; } }

</style>
<link rel="stylesheet" href="{{ asset('studio-language.css') }}">
</head>

<body>
<div class="site" id="home">

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid p-0">
        <a href="#home" class="brand">
            Atelier Frame
            <small>{{ __('messages.photography_studio') }}</small>
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNav"
            aria-controls="mainNav"
            aria-expanded="false"
            aria-label="{{ __('messages.toggle_navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse justify-content-end" id="mainNav">
            <ul class="navbar-nav align-items-lg-center gap-lg-3 mt-3 mt-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="#home">{{ __('messages.home') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#reviews">{{ __('messages.client_reviews') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-btn" href="#write-review">
                        {{ __('messages.rate_your_session') }}
                    </a>
                </li>
                @if(session()->has('auth_token'))
                <li class="nav-item">
                    <a class="nav-link nav-btn" href="{{ route('profile.me') }}">
                        {{ __('messages.my_profile_2') }}
                    </a>
                </li>
                <li class="nav-item">
                    <form method="POST" action="{{ route('auth.logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="nav-link nav-btn bg-transparent">
                            {{ __('messages.logout') }}
                        </button>
                    </form>
                </li>
                @else
                <li class="nav-item">
                    <a class="nav-link nav-btn" href="{{ rtrim(config('services.auth_service.url') ?: 'http://127.0.0.1:8002', '/') . '/login' }}">{{ __('messages.login') }}</a>
                </li>
                @endif
                <li class="nav-item">
                    <a class="nav-link studio-language-switch" href="{{ url('/lang/' . (app()->getLocale() == 'ar' ? 'en' : 'ar')) }}" lang="{{ app()->getLocale() == 'ar' ? 'en' : 'ar' }}"><span aria-hidden="true">&#127760;</span> {{ app()->getLocale() == 'ar' ? 'English' : 'العربية' }}</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<header class="hero">
    <div class="row align-items-center justify-content-center gy-4">
        <div class="col-lg-8 text-center">
            <div class="eyebrow mb-3">
                {{ __('messages.client_stories_reviews') }}
            </div>

            <h1 class="mx-auto">
                {{ __('messages.every_story_deserves_to_be') }} <em>{{ __('messages.remembered_beautifully') }}</em>
            </h1>

            <p class="hero-copy my-4 mx-auto">
                {{ __('messages.read_what_our_clients_say_about_their_photography_sessions_and_share_your_own_experience_with_atelier_frame') }}
            </p>

            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="#reviews" class="btn btn-brown">
                    {{ __('messages.read_reviews') }}
                </a>
                <a href="#write-review" class="btn btn-outline-brown">
                    {{ __('messages.share_your_experience') }}
                </a>
            </div>

            <div class="mt-5 d-flex gap-4 align-items-center justify-content-center">
                <div>
                    <strong style="font:28px Georgia,serif" id="heroAverage">—</strong>
                    <div class="stars star-small">★★★★★</div>
                </div>

                <div style="height:42px;border-left:1px solid #ccb6a6"></div>

                <div>
                    <strong style="font:28px Georgia,serif" id="heroCount">00</strong>
                    <div class="small text-secondary">
                        {{ __('messages.client_experiences_2') }}
                    </div>
                </div>
            </div>
        </div>

    </div>
</header>

<section class="film-strip" aria-label="{{ __('messages.photography_package_inspiration') }}">
    <div class="film-window">
        <div class="film-track">
            @foreach ([0, 1] as $copy)
            <div class="film-group" @if($copy) aria-hidden="true" @endif>
                @foreach ([
                    [__('messages.portrait_photography'), 'portrait-1.jpg'],
                    [__('messages.family_photography'), 'family-1.jpg'],
                    [__('messages.graduation_photography'), 'graduation-1.jpg'],
                    [__('messages.product_photography'), 'product-1.jpg'],
                    [__('messages.portrait_photography'), 'portrait-2.jpg'],
                    [__('messages.family_photography'), 'family-2.jpg'],
                    [__('messages.graduation_photography'), 'graduation-2.jpg'],
                    [__('messages.product_photography'), 'product-2.jpg']
                ] as [$label, $photo])
                <figure class="film-frame">
                    <img src="{{ asset('images/packages/' . $photo) }}" alt="{{ $copy ? '' : $label }}">
                    <figcaption>{{ $label }}</figcaption>
                </figure>
                @endforeach
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section review-area" id="reviews">
    <div class="review-wrap">
        <div class="review-top">
            <div class="review-kicker">
                {{ __('messages.02_little_love_letters') }}
            </div>

            <h2 class="review-title">
                {{ __('messages.kind') }} <em>{{ __('messages.words') }}</em>
                <span aria-hidden="true" style="font-size:.65em;color:#583522">✎</span>
            </h2>

            <p class="review-subtitle">
                {{ __('messages.real_thoughts_from_happy_clients_the_best_part_of_our_day') }}
            </p>
        </div>

        <div class="row justify-content-center review-filters g-2">
            <div class="col-md-7">
                <select
                    id="reviewFilter"
                    class="form-select"
                    aria-label="{{ __('messages.filter_reviews_by_photographer') }}">
                    <option value="all">{{ __('messages.all_photographers') }}</option>
                </select>
            </div>

            <div class="col-md-4">
                <select
                    id="starFilter"
                    class="form-select"
                    aria-label="{{ __('messages.filter_reviews_by_rating') }}">
                    <option value="all">{{ __('messages.all_ratings') }}</option>
                    <option value="5">{{ __('messages.5_stars_2') }}</option>
                    <option value="4">{{ __('messages.4_stars_2') }}</option>
                    <option value="3">{{ __('messages.3_stars_2') }}</option>
                    <option value="2">{{ __('messages.2_stars_2') }}</option>
                    <option value="1">{{ __('messages.1_star_2') }}</option>
                </select>
            </div>
        </div>

        <div class="row g-4" id="reviewGrid"></div>

        <div class="text-center mt-4">
            <a href="#write-review" class="btn btn-outline-brown">
                {{ __('messages.leave_your_own_review') }}
            </a>
        </div>
    </div>
</section>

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
                {{ __('messages.had_a_session_with_us_your_feedback_makes_a_difference_select_your_completed_booking_rate_your_photographer_and_tell_us_about_the_experience') }}
            </p>

            <div class="notice mt-4">
                {{ __('messages.only_clients_with_a') }}
                <strong>{{ __('messages.completed_photography_session') }}</strong>
                {{ __('messages.can_submit_a_review_your_completed_bookings_will_appear_here_after_the_booking_service_is_connected') }}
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
                            placeholder="{{ __('messages.e_g_sarah_a') }}"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label
                            class="form-label fw-semibold"
                            for="bookingSelect">
                            {{ __('messages.completed_booking') }}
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
                                {{ __('messages.select_a_completed_booking_first') }}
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

    <div class="small mt-2">
        {{ __('messages.built_with_bootstrap_5_reviews_loaded_from_the_database') }}
    </div>
</footer>

</div>

<div id="toast" class="toast-box" role="status" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// UI styling remains in this file. Data comes from Laravel, not localStorage.
const $ = id => document.getElementById(id);
const clean = value => String(value ?? '').replace(/[&<>"']/g,
    c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const starString = n => '★'.repeat(n) + '☆'.repeat(5 - n);
const prettyDate = value => value ? new Date(value).toLocaleDateString(@json(app()->getLocale() == 'ar' ? 'ar-SA' : 'en-US'),
    {month:'short',day:'numeric',year:'numeric'}) : '';

const photographers = @json($photographers ?? []);
const photographerName = id => photographers.find(p => Number(p.id) === Number(id))?.name || `${@json(__('messages.photographer_3'))}${id}`;
const photographerBase = @json(url("/photographer/profile"));

let reviews = @json($reviews);
let bookings = [];
let rating = 0;
let toastTimer;
const existingIds = new Set(reviews.map(r => Number(r.booking_id)));

function populateFilter() {
    const ids = [...new Set(reviews.map(r => Number(r.photographer_id)))].sort((a,b)=>a-b);
    const current = $('reviewFilter').value;
    $('reviewFilter').innerHTML = '<option value="all">{{ __('messages.all_photographers') }}</option>';
    ids.forEach(id => $('reviewFilter').add(new Option(photographerName(id), String(id))));
    if ([...$('reviewFilter').options].some(o => o.value === current)) $('reviewFilter').value = current;
}

function renderReviews() {
    const p = $('reviewFilter').value;
    const stars = $('starFilter').value;
    const list = reviews.filter(r => (p === 'all' || Number(r.photographer_id) === Number(p)) &&
        (stars === 'all' || Number(r.rating) === Number(stars)));
    $('reviewGrid').innerHTML = list.length ? list.map((r,i) => `
        <div class="col-md-6 col-lg-4"><article class="review-card ${i%2?'alt-rotate':''}">
            <div class="stars mb-3" aria-label="${Number(r.rating)} ${@json(__('messages.out_of_5_stars'))}">${starString(Number(r.rating))}</div>
            <p>“${clean(r.comment)}”</p>
            <div class="review-meta"><div>
                <div class="review-name">${@json(__('messages.client'))}${clean(r.client_user_id)}</div>
                <div class="review-for">${@json(__('messages.for'))} <a href="${photographerBase}/${Number(r.photographer_id)}">${clean(photographerName(r.photographer_id))}</a></div>
            </div><div class="review-date">${clean(prettyDate(r.created_at))}</div></div>
        </article></div>`).join('') :
        '<div class="col-12"><div class="empty">{{ __('messages.no_reviews_match_these_filters_try_another_photographer_or_rating') }}</div></div>';
    $('heroCount').textContent = String(reviews.length).padStart(2,'0');
    $('heroAverage').textContent = reviews.length ?
        (reviews.reduce((total,r)=>total+Number(r.rating),0)/reviews.length).toFixed(1) : '—';
}

function populateBookings() {
    const select = $('bookingSelect');
    select.innerHTML = '<option value="">{{ __('messages.select_your_booking') }}</option>';
    bookings.filter(b => !existingIds.has(Number(b.id))).forEach(b =>
        select.add(new Option(`${@json(__('messages.booking'))}${b.id} · ${@json(__('messages.completed_session'))}`,String(b.id))));
    if (!bookings.length) select.options[0].text = @json(__('messages.no_completed_bookings_available'));
}

// The Laravel endpoint uses the server-side auth_token; no token is exposed in JS.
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
        `<option value="${Number(b.photographer_id)}">${clean(photographerName(b.photographer_id))}</option>` :
        '<option value="">{{ __('messages.select_a_completed_booking_first') }}</option>';
});
$('reviewFilter').addEventListener('change',renderReviews);
$('starFilter').addEventListener('change',renderReviews);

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
    const booking = bookings.find(b => String(b.id) === $('bookingSelect').value);
    const comment = $('comment').value.trim();
    if (!booking) return notify(@json(__('messages.select_a_verified_completed_booking_first')));
    if (!rating) return notify(@json(__('messages.choose_a_star_rating_first')));
    if ($('clientName').value.trim().length<2 || comment.length<10)
        return notify(@json(__('messages.please_enter_a_name_and_a_comment_of_at_least_10_characters')));
    if (existingIds.has(Number(booking.id))) return notify(@json(__('messages.this_booking_has_already_been_reviewed')));

    const submit = event.target.querySelector('[type="submit"]');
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
        populateFilter();
        $('reviewFilter').value = String(result.photographer_id);
        $('starFilter').value = 'all';
        renderReviews();
        event.target.reset();
        rating=0;
        document.querySelectorAll('.rating-button').forEach(x=>{
            x.classList.remove('selected'); x.setAttribute('aria-pressed','false');
        });
        $('ratingLabel').textContent=@json(__('messages.choose_your_stars'));
        $('photographerSelect').innerHTML='<option value="">{{ __('messages.select_a_completed_booking_first') }}</option>';
        populateBookings();
        notify(@json(__('messages.thank_you_your_review_has_been_published')));
        $('reviews').scrollIntoView({behavior:'smooth'});
    } catch(error) {notify(error.message || @json(__('messages.could_not_save_review_please_try_again')));}
    finally {submit.disabled=false;}
});

function notify(message) {
    const toast = $('toast');
    toast.textContent=message; toast.style.display='block';
    clearTimeout(toastTimer);
    toastTimer=setTimeout(()=>toast.style.display='none',3600);
}

populateFilter();
renderReviews();
loadBookings();
</script>


</body>
</html>
