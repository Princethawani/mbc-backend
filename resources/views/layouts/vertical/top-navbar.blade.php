@php
    // Page name from the page's <title> section, e.g. "MBC: Payments" → "Payments".
    $rawTitle = trim(strip_tags($__env->yieldContent('title')));
    $pageTitle = trim(preg_replace('/^[^:|]*[:|]\s*/', '', $rawTitle)) ?: 'Dashboard';

    // Read the signed-in user directly; the session copy may be missing (e.g. after a session reset).
    $navUser = auth()->user();
    $sessionDetails = data_get(session('user_session'), 'details', []);
    $navName = $navUser->name ?? data_get($sessionDetails, 'name', 'User');
    $navEmail = $navUser->email ?? data_get($sessionDetails, 'email');
    $navRole = ($navUser && method_exists($navUser, 'getRoleNames')
            ? ($navUser->getRoleNames()->first(fn ($r) => $r !== 'Mobile App User') ?? $navUser->getRoleNames()->first())
            : null)
        ?? data_get($sessionDetails, 'primary_role');
    $initials = collect(preg_split('/\s+/', trim((string) $navName)))->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '?';
@endphp

<style>
    #layout-navbar.mbc-navbar {
        background: #fff !important; color: #384551;
        border-radius: .85rem; box-shadow: 0 .25rem 1rem rgba(67, 89, 113, .1);
        border-top: 3px solid #941e25;
    }
    #layout-navbar.mbc-navbar .nav-link { color: #566a7f; }
    #layout-navbar.mbc-navbar .page-title { font-size: 1.05rem; font-weight: 600; color: #384551; margin: 0; }
    #layout-navbar.mbc-navbar .page-kicker { font-size: .72rem; letter-spacing: .06em; text-transform: uppercase; color: #a1acb8; }
    #layout-navbar.mbc-navbar .nav-icon-btn {
        width: 38px; height: 38px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        color: #566a7f; transition: background-color .15s ease, color .15s ease;
    }
    #layout-navbar.mbc-navbar .nav-icon-btn:hover { background: rgba(148, 30, 37, .08); color: #941e25; }
    #layout-navbar.mbc-navbar .user-initials {
        width: 38px; height: 38px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        background: #941e25; color: #fff; font-weight: 600; font-size: .9rem;
    }
    #layout-navbar.mbc-navbar .dropdown-menu { min-width: 16rem; }
</style>

<!-- Navbar -->
<nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme mbc-navbar" id="layout-navbar">
    {{-- Opens the side menu on small screens --}}
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)" aria-label="Open menu">
            <i class="bx bx-menu bx-sm"></i>
        </a>
    </div>

    <div class="navbar-nav-right d-flex align-items-center w-100" id="navbar-collapse">
        <div class="d-flex flex-column justify-content-center min-w-0">
            <span class="page-kicker d-none d-sm-block">MBC App CMS</span>
            <h1 class="page-title text-truncate">{{ $pageTitle }}</h1>
        </div>

        <ul class="navbar-nav flex-row align-items-center ms-auto gap-1">
            <li class="nav-item d-none d-md-flex align-items-center me-2 text-muted small">
                <i class="bx bx-calendar me-1"></i>{{ now()->format('D, d M Y') }}
            </li>

            <li class="nav-item">
                <a class="nav-icon-btn" href="{{ route('live_feed_monitor') }}" title="Live feed monitor" aria-label="Live feed monitor">
                    <i class="bx bx-broadcast fs-4"></i>
                </a>
            </li>

            <!-- User -->
            <li class="nav-item navbar-dropdown dropdown-user dropdown ms-1">
                <a class="nav-link dropdown-toggle hide-arrow d-flex align-items-center gap-2 py-0" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                    <span class="user-initials" aria-hidden="true">{{ $initials }}</span>
                    <span class="d-none d-lg-flex flex-column lh-sm text-start">
                        <span class="fw-semibold text-body small">{{ $navName }}</span>
                        @if($navRole)<small class="text-muted">{{ $navRole }}</small>@endif
                    </span>
                    <i class="bx bx-chevron-down d-none d-lg-inline text-muted"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="px-3 py-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="user-initials flex-shrink-0" aria-hidden="true">{{ $initials }}</span>
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate">{{ $navName }}</div>
                                @if($navEmail)<small class="text-muted text-truncate d-block">{{ $navEmail }}</small>@endif
                                @if($navRole)<span class="badge bg-label-primary mt-1">{{ $navRole }}</span>@endif
                            </div>
                        </div>
                    </li>
                    <li><div class="dropdown-divider"></div></li>
                    <li>
                        <a class="dropdown-item" href="{{ route('dashboard') }}">
                            <i class="bx bx-home-circle me-2"></i><span class="align-middle">Dashboard</span>
                        </a>
                    </li>
                    @if($navUser && $navUser->hasRole('Super Admin'))
                        <li>
                            <a class="dropdown-item" href="{{ route('super-user') }}">
                                <i class="bx bx-shield-quarter me-2"></i><span class="align-middle">Staff accounts</span>
                            </a>
                        </li>
                    @endif
                    <li><div class="dropdown-divider"></div></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger" id="main-logout-link">
                                <i class="bx bx-power-off me-2"></i><span class="align-middle">Log out</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </li>
            <!--/ User -->
        </ul>
    </div>
</nav>
<!-- / Navbar -->
