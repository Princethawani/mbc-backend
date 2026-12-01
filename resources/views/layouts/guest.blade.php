<!DOCTYPE html>
<html lang="en" class="light-style customizer-hide" dir="ltr" data-theme="theme-default" data-assets-path="{{ asset('') }}cms/" data-template="vertical-menu-template">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>

    <meta name="description" content="{{ config('mbc.header.description') }}"/>
    <meta name="keywords" content="{{ config('mbc.header.keywords') }}">
    <link rel="canonical" href="{{ config('mbc.header.canonical') }}">
    @include('layouts.partials.favicons')

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/fonts/boxicons.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/fonts/fontawesome.css" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/css/demo.css" />

    <style>
        :root { --mbc-red: #941e25; --mbc-red-dark: #5e1116; --mbc-green: #169049; }
        body { background: #f5f5f9; }

        .auth-shell { min-height: 100vh; display: flex; }

        /* Brand panel (large screens) */
        .auth-brand {
            flex: 0 0 44%; max-width: 640px; position: relative; overflow: hidden;
            background: linear-gradient(155deg, var(--mbc-red) 0%, var(--mbc-red-dark) 100%);
            color: #fff; padding: 3rem; display: flex; flex-direction: column;
        }
        .auth-brand::after {
            /* soft broadcast "waves" echoing the logo */
            content: ""; position: absolute; right: -180px; bottom: -180px; width: 520px; height: 520px;
            border-radius: 50%;
            box-shadow: 0 0 0 40px rgba(255,255,255,.04), 0 0 0 90px rgba(255,255,255,.035), 0 0 0 140px rgba(255,255,255,.03);
            pointer-events: none;
        }
        .auth-brand .brand-logo { height: 72px; width: auto; align-self: flex-start; }
        .auth-brand h2 { color: #fff; font-weight: 700; font-size: 2rem; line-height: 1.2; }
        .auth-brand .lead { color: rgba(255,255,255,.8); }
        .auth-brand .feature { display: flex; gap: .85rem; align-items: flex-start; margin-bottom: 1.1rem; }
        .auth-brand .feature i {
            flex-shrink: 0; width: 40px; height: 40px; border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(255,255,255,.12); font-size: 1.25rem;
        }
        .auth-brand .feature strong { display: block; color: #fff; }
        .auth-brand .feature span { color: rgba(255,255,255,.72); font-size: .9rem; }
        .auth-brand .brand-foot { color: rgba(255,255,255,.6); font-size: .8rem; position: relative; z-index: 1; }

        /* Form side */
        .auth-main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .auth-card {
            width: 100%; max-width: 420px; background: #fff; border-radius: 1rem;
            box-shadow: 0 .5rem 2rem rgba(67, 89, 113, .12); border-top: 4px solid var(--mbc-red);
            padding: 2.25rem 2rem;
        }
        .auth-card .mobile-logo { height: 54px; width: auto; }
        .auth-card h4 { font-weight: 700; color: #2b2c40; }
        .auth-card .form-label { font-weight: 500; color: #566a7f; }
        .auth-card .form-control { padding-top: .6rem; padding-bottom: .6rem; }
        .auth-card .input-group-text { color: #a1acb8; }
        .auth-card .btn-brand {
            background: var(--mbc-red); border-color: var(--mbc-red); color: #fff;
            padding: .65rem 1rem; font-weight: 600;
        }
        .auth-card .btn-brand:hover, .auth-card .btn-brand:focus { background: #7c1920; border-color: #7c1920; color: #fff; }
        .auth-card a { color: var(--mbc-red); }
        .auth-card .form-check-input:checked { background-color: var(--mbc-red); border-color: var(--mbc-red); }
        .auth-card .form-control:focus, .auth-card .input-group:focus-within .input-group-text { border-color: var(--mbc-red); }
        .auth-legal { color: #a1acb8; font-size: .8rem; }
        .auth-legal a { color: #8592a3; }

        @media (max-width: 991.98px) {
            .auth-card { padding: 1.75rem 1.25rem; }
        }
    </style>

    @yield('style')

    <!-- Helpers -->
    <script src="{{ asset('') }}cms/vendor/js/helpers.js"></script>
    <script src="{{ asset('') }}cms/js/config.js"></script>

    @yield('head-script')
</head>

<body>
<div class="auth-shell">
    {{-- Brand panel --}}
    <aside class="auth-brand d-none d-lg-flex">
        <img src="{{ asset('images/MBC_LOGO.png') }}" alt="MBC — inspiring the nation" class="brand-logo mb-5">

        <div class="my-auto position-relative" style="z-index: 1;">
            <h2 class="mb-3">MBC App<br>Content Management</h2>
            <p class="lead mb-5">Run the MBC mobile app from one place.</p>

            <div class="feature">
                <i class="bx bx-broadcast"></i>
                <div><strong>Live TV &amp; radio</strong><span>Monitor live feeds and stream programs.</span></div>
            </div>
            <div class="feature">
                <i class="bx bx-news"></i>
                <div><strong>News &amp; programs</strong><span>Publish articles and on-demand videos.</span></div>
            </div>
            <div class="feature">
                <i class="bx bx-bar-chart-alt-2"></i>
                <div><strong>Subscriptions &amp; reports</strong><span>Track payments, adverts and audience reports.</span></div>
            </div>
        </div>

        <div class="brand-foot">&copy; {{ date('Y') }} Malawi Broadcasting Corporation · mbc…inspiring the nation</div>
    </aside>

    {{-- Form --}}
    <main class="auth-main">
        <div class="auth-card">
            <div class="text-center mb-4 d-lg-none">
                <img src="{{ asset('images/MBC_LOGO_COLOR.png') }}" alt="MBC — inspiring the nation" class="mobile-logo">
            </div>

            @yield('content')
        </div>
    </main>
</div>

<!-- Core JS -->
<script src="{{ asset('') }}cms/vendor/libs/jquery/jquery.js"></script>
<script src="{{ asset('') }}cms/vendor/libs/popper/popper.js"></script>
<script src="{{ asset('') }}cms/vendor/js/bootstrap.js"></script>
<script src="{{ asset('') }}cms/vendor/js/menu.js"></script>

<!-- Main JS (includes the password show/hide toggle) -->
<script src="{{ asset('') }}cms/js/main.js"></script>

@yield('script')
</body>
</html>
