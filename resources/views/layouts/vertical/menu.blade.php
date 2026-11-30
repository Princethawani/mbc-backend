@php
    $user = auth()->user();
    $can = fn (...$roles) => $user && $user->hasAnyRole($roles);

    // An item is active on its index page and every sub-page (upload, edit, show…).
    $active = fn (...$patterns) => request()->is(...$patterns) ? 'active' : '';

    // Waiting approvals for this user (cached briefly: every query to the remote DB is slow).
    $approvalCount = ($user && \App\Services\Approvals::isApprover($user))
        ? \Illuminate\Support\Facades\Cache::remember('approvals.pending.' . $user->id, 60, fn () => \App\Services\Approvals::pendingCountFor($user))
        : 0;
    $approverRoles = ['Super Admin', 'News Editor', 'Programmes Approver', 'Commercial Approver'];

    // Sections are listed in order; items are only shown to the roles named (null = everyone signed in).
    $sections = [
        'Overview' => [
            ['label' => 'Dashboard', 'icon' => 'bx-home-circle', 'route' => 'dashboard', 'match' => ['dashboard', 'dashboard/online-users', 'dashboard/live-tv-radio-streams']],
            ['label' => 'Live Feed Monitor', 'icon' => 'bx-broadcast', 'route' => 'live_feed_monitor', 'match' => ['dashboard/live/*']],
            ['label' => 'Comments', 'icon' => 'bx-message-dots', 'route' => 'comments.index', 'match' => ['comments*']],
            ['label' => 'Approvals', 'icon' => 'bx-check-shield', 'route' => 'approvals.index', 'match' => ['approvals*'], 'roles' => $approverRoles, 'badge' => $approvalCount],
        ],
        'Commercial' => [
            ['label' => 'Subscriptions', 'icon' => 'bx-id-card', 'route' => 'subscribers', 'match' => ['subscribers*'], 'roles' => ['Super Admin', 'Commercial Department', 'Commercial Approver']],
            ['label' => 'Payments', 'icon' => 'bx-wallet', 'route' => 'sales', 'match' => ['sales*'], 'roles' => ['Super Admin', 'Commercial Department', 'Commercial Approver']],
            ['label' => 'Video Adverts', 'icon' => 'bx-movie-play', 'route' => 'advertisements', 'match' => ['advertisements*', 'upload-advert', 'search-advert'], 'roles' => ['Super Admin', 'Commercial Department', 'Commercial Approver']],
            ['label' => 'Radio Adverts', 'icon' => 'bx-radio', 'route' => 'radio-adverts', 'match' => ['radio-adverts*', 'upload-radio-advert', 'search-radio-advert'], 'roles' => ['Super Admin', 'Commercial Department', 'Commercial Approver']],
        ],
        'Content' => [
            ['label' => 'News', 'icon' => 'bx-news', 'route' => 'news', 'match' => ['news*', 'upload-news', 'search-news'], 'roles' => ['Super Admin', 'Newsroom', 'News Editor']],
            ['label' => 'Categories', 'icon' => 'bx-category', 'route' => 'categories', 'match' => ['categories*', 'sub-categories*', 'upload-category', 'search-category'], 'roles' => ['Super Admin', 'Newsroom', 'News Editor']],
            ['label' => 'TV Programs', 'icon' => 'bx-tv', 'route' => 'programs', 'match' => ['programs', 'programs/*', 'upload-program', 'search-program'], 'roles' => ['Super Admin', 'Production', 'Programmes Approver']],
        ],
        'Administration' => [
            ['label' => 'Reports', 'icon' => 'bx-bar-chart-alt-2', 'route' => 'reports', 'match' => ['reports*'], 'roles' => ['Super Admin']],
            ['label' => 'Push Messages', 'icon' => 'bx-bell', 'route' => 'push-messages', 'match' => ['push-messages*', 'add-push-message'], 'roles' => ['Super Admin']],
            ['label' => 'Activity Log', 'icon' => 'bx-history', 'route' => 'activity-log', 'match' => ['activity-log*'], 'roles' => ['Super Admin']],
        ],
    ];

    $userMgmtOpen = request()->is('user/index', 'super-user*');
@endphp

<style>
    #layout-menu.mbc-menu {
        --mbc-menu-bg: #941e25;
        --mbc-menu-bg-dark: #6b141a;
        background: linear-gradient(180deg, var(--mbc-menu-bg) 0%, var(--mbc-menu-bg-dark) 100%) !important;
        color: #fff;
        box-shadow: 0 0 1.5rem rgba(0, 0, 0, .12);
    }
    #layout-menu.mbc-menu .menu-inner { background: transparent; padding-bottom: 1rem; }
    #layout-menu.mbc-menu .menu-inner-shadow { display: none !important; }

    /* Section headers */
    #layout-menu.mbc-menu .menu-header {
        margin: 1.1rem 0 .35rem; padding: 0 1.5rem;
        font-size: .7rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase;
        color: rgba(255, 255, 255, .55) !important;
    }
    #layout-menu.mbc-menu .menu-header::before { display: none; }

    /* Links */
    #layout-menu.mbc-menu .menu-item { margin: 1px .75rem; }
    #layout-menu.mbc-menu .menu-link {
        color: rgba(255, 255, 255, .88) !important; border-radius: .5rem;
        padding: .55rem .85rem; transition: background-color .15s ease, color .15s ease;
    }
    #layout-menu.mbc-menu .menu-link .menu-icon { color: inherit !important; font-size: 1.2rem; margin-right: .75rem; }
    #layout-menu.mbc-menu .menu-link:hover { background: rgba(255, 255, 255, .1); color: #fff !important; }

    /* Active item: white pill with brand text */
    #layout-menu.mbc-menu .menu-inner > .menu-item.active > .menu-link:not(.menu-toggle),
    #layout-menu.mbc-menu .menu-sub > .menu-item.active > .menu-link {
        background: #fff !important; color: #941e25 !important; font-weight: 600;
        box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .15);
    }
    #layout-menu.mbc-menu .menu-item.open > .menu-toggle { background: rgba(255, 255, 255, .12); color: #fff !important; }
    #layout-menu.mbc-menu .menu-toggle::after { color: rgba(255, 255, 255, .7); }

    /* Submenu */
    #layout-menu.mbc-menu .menu-sub { background: transparent !important; padding-top: .15rem; }
    #layout-menu.mbc-menu .menu-sub .menu-item { margin: 1px 0 1px .5rem; }
    #layout-menu.mbc-menu .menu-sub .menu-link::before { display: none; }

    /* Footer card */
    #layout-menu.mbc-menu .menu-footer {
        margin: auto .75rem .75rem; padding: .75rem; border-radius: .75rem;
        background: rgba(0, 0, 0, .18); color: rgba(255, 255, 255, .8); font-size: .8rem;
    }
</style>

<!-- Menu -->
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme mbc-menu" aria-label="Main navigation">

    @include("layouts.vertical.menu-app-brand")

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        @foreach($sections as $heading => $items)
            @php $visible = array_filter($items, fn ($item) => empty($item['roles']) || $can(...$item['roles'])); @endphp
            @continue(empty($visible))

            <li class="menu-header small">{{ $heading }}</li>
            @foreach($visible as $item)
                <li class="menu-item {{ $active(...$item['match']) }}">
                    <a href="{{ route($item['route']) }}" class="menu-link" @if($active(...$item['match'])) aria-current="page" @endif>
                        <i class="menu-icon tf-icons bx {{ $item['icon'] }}"></i>
                        <div>{{ $item['label'] }}</div>
                        @if(!empty($item['badge']))
                            <span class="badge rounded-pill bg-warning text-dark ms-auto" title="Waiting for your approval">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach

            {{-- User management lives at the end of Administration --}}
            @if($heading === 'Administration' && $can('Super Admin'))
                <li class="menu-item {{ $userMgmtOpen ? 'active open' : '' }}">
                    <a href="javascript:void(0);" class="menu-link menu-toggle">
                        <i class="menu-icon tf-icons bx bx-user-circle"></i>
                        <div>User Management</div>
                    </a>
                    <ul class="menu-sub">
                        <li class="menu-item {{ $active('user/index') }}">
                            <a href="{{ route('user_index') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-group"></i>
                                <div>App Users</div>
                            </a>
                        </li>
                        <li class="menu-item {{ $active('super-user*') }}">
                            <a href="{{ route('super-user') }}" class="menu-link">
                                <i class="menu-icon tf-icons bx bx-shield-quarter"></i>
                                <div>Staff Accounts</div>
                            </a>
                        </li>
                    </ul>
                </li>
            @endif
        @endforeach
    </ul>

    <div class="menu-footer d-flex align-items-center gap-2">
        <i class="bx bx-tv fs-4"></i>
        <div class="lh-sm">
            <div class="fw-semibold text-white">MBC App CMS</div>
            <small>&copy; {{ date('Y') }} Malawi Broadcasting Corporation</small>
        </div>
    </div>
</aside>
<!-- / Menu -->
