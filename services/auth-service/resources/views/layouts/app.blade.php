
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', __('ui.app_title'))</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ app()->isLocale('ar') ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}"
          rel="stylesheet">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap"
          rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600;700&display=swap"
          rel="stylesheet">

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
            min-height: 100vh;
            background: var(--cream);
            color: var(--ink);
            font-family: 'DM Sans', 'Noto Sans Arabic', Arial, sans-serif;
            font-size: 14px;
        }

        h1, h2, h3, h4, .serif {
            font-family: 'Playfair Display', 'Noto Naskh Arabic', Georgia, serif;
        }

        html[dir="rtl"] .brand {
            direction: ltr;
            text-align: left;
        }

        html[dir="rtl"] input[type="email"],
        html[dir="rtl"] input[type="password"] {
            direction: ltr;
            text-align: left;
        }

        html[dir="rtl"] .site-navbar .nav-link,
        html[dir="rtl"] .eyebrow,
        html[dir="rtl"] .btn-brown {
            letter-spacing: 0;
        }

        html[dir="rtl"] .site-navbar .nav-link,
        html[dir="rtl"] .eyebrow {
            text-transform: none;
        }

        .language-switcher {
            direction: ltr;
            white-space: nowrap;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .5px;
        }

        .language-switcher a {
            color: var(--brown);
            text-decoration: none;
            opacity: .72;
        }

        .language-switcher a:hover,
        .language-switcher a[aria-current="page"] {
            opacity: 1;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .site {
            display: flex;
            flex-direction: column;
            width: 100%;
            min-height: 100vh;
            margin: 0;
            background: var(--cream);
        }

        /* Navbar */
        .site-navbar {
            background: var(--blue);
            padding: 16px 5%;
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

        /* Main Content */
        .main-content {
            flex: 1;
            min-width: 0;
            min-height: 65vh;
            padding: 60px 7%;
        }

        .main-content.dashboard-main {
            padding: 32px 20px;
        }

        /* Typography */
        .eyebrow {
            font-size: 10px;
            letter-spacing: 2.8px;
            text-transform: uppercase;
            font-weight: 700;
            color: #927460;
        }

        /* Buttons */
        .btn-brown {
            background: var(--brown);
            color: white;
            border-radius: 30px;
            padding: 12px 26px;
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
            padding: 12px 26px;
            font-size: 12px;
        }

        .btn-outline-brown:hover {
            background: #f2e5d7;
            color: var(--brown);
        }

        /* Cards */
        .studio-card {
            background: #fffaf4;
            border: 1px solid var(--line);
            box-shadow: 7px 7px 0 #dfd0bf;
        }

        /* Forms */
        .form-control,
        .form-select {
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

        /* Alerts */
        .alert {
            border-radius: 0;
            font-size: 13px;
        }

        /* Footer */
        .site-footer {
            background: var(--blue);
            padding: 35px 7%;
            text-align: center;
            color: var(--brown);
        }

        .site-footer .brand {
            font-size: 30px;
        }

        /* Responsive */
        @media (max-width: 767px) {
            .main-content {
                padding: 40px 6%;
            }

            .main-content.dashboard-main {
                padding: 24px 12px;
            }

            .site-navbar {
                padding: 16px 6%;
            }
        }
    </style>
</head>

<body>

    <div class="site">

        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg site-navbar">
            <div class="container-fluid p-0">

                <a href="/" class="brand">
                    Atelier Frame
                    <small>PHOTOGRAPHY STUDIO</small>
                </a>

                <button class="navbar-toggler" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#mainNav">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse justify-content-end" id="mainNav">
                    <ul class="navbar-nav align-items-lg-center gap-lg-3 mt-3 mt-lg-0">

                        <li class="nav-item">
                            <a class="nav-link" href="/">{{ __('ui.nav.home') }}</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">{{ __('ui.nav.login') }}</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link nav-btn" href="{{ route('register') }}">
                                {{ __('ui.nav.get_started') }}
                            </a>
                        </li>

                        <li class="nav-item language-switcher ms-lg-3" aria-label="{{ __('ui.nav.language') }}">
                            <span class="visually-hidden">{{ __('ui.nav.language') }}:</span>
                            <a href="{{ route('language.switch', ['locale' => 'en', 'redirect' => request()->getRequestUri()]) }}"
                               lang="en" dir="ltr" aria-current="{{ app()->isLocale('en') ? 'page' : 'false' }}">EN</a>
                            <span aria-hidden="true"> / </span>
                            <a href="{{ route('language.switch', ['locale' => 'ar', 'redirect' => request()->getRequestUri()]) }}"
                               lang="ar" dir="rtl" aria-current="{{ app()->isLocale('ar') ? 'page' : 'false' }}">AR</a>
                        </li>

                    </ul>
                </div>

            </div>
        </nav>

        <!-- Page Content -->
        <main class="main-content @yield('main-class')">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="site-footer">
            <a href="/" class="brand d-inline-block">
                Atelier Frame
                <small>PHOTOGRAPHY STUDIO</small>
            </a>

            <p class="mt-3 mb-1">
                {{ __('ui.footer.tagline') }}
            </p>

            <div class="small mt-2">
                {{ __('ui.footer.service') }}
            </div>
        </footer>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @stack('scripts')

</body>
</html>
