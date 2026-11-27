<style>
    .bg-2 {
        background-color: #941E25 !important; /* Dark red */
        color: #ffffff;
        margin-top: -10px;
    }

    .menu-link .menu-icon {
    color: #ffffff !important;
}

</style>

<!-- Menu -->
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme bg-dark " style="margin-top: -10px;">


    @include("layouts.vertical.menu-app-brand")

    <div class="menu-inner-shadow"></div>

    {{-- active open --}}

    <ul class="menu-inner bg-2" style="margin-top: 0px;">
        <!-- Dashboards -->
        <li class="menu-item @if(request()->url() === route('dashboard')) {{ 'active' }} @endif">
            <a href="{{ route('dashboard') }}" class="menu-link text-white">
                <i class="menu-icon tf-icons bx bx-home-circle"></i>
                <div data-i18n="Dashboard">Dashboard</div>
            </a>
        </li>
        {{-- Live feed monitor --}}
        <li class="menu-item {{\App\Helpers\Helper::ActiveMenu(route('live_feed_monitor'))}}">
            <a href="{{ route('live_feed_monitor') }}" class="menu-link text-white">
                <i class="menu-icon fa fa-feed"></i>
                <div data-i18n="Live Feed Monitor" class="text-white">Live Feed Monitor</div>
            </a>
        </li>

        <li class="menu-item @if (request()->url() === route('comments.index')) {{ 'active' }} @endif">
            <a href="{{ route('comments.index') }}" class="menu-link text-white">
                <i class="menu-icon fas fa-comment"></i>
                <div data-i18n="Comments">Comments</div>
            </a>
        </li>


        <!--Commercial Department-->
         @auth
            @if (auth()->user()->hasRole(['Super Admin','Commercial Department']))
                <li class="menu-item @if(request()->url() === route('subscribers')) {{ 'active' }} @endif">
                    <a href="{{ route('subscribers') }}" class="menu-link text-white">
                        <i class="menu-icon fas fa-solid fa-users"></i>
                        <div data-i18n="Subscriptions" >Subscriptions</div>
                    </a>
                </li>

                <li class="menu-item @if(request()->url() === route('sales')) {{ 'active' }} @endif">
                    <a href="{{ route('sales') }}" class="menu-link text-white">
                        <i class="menu-icon fas fa-money-check-alt"></i>
                        <div data-i18n="Payments">Payments</div>
                    </a>
                </li>
            @endif
        @endauth


        <!--News Room-->
        @auth
            @if (auth()->user()->hasRole(['Super Admin','Newsroom']))
                <li class="menu-item @if(request()->url() === route('news')) {{ 'active' }} @endif">
                    <a href="{{ route('news') }}" class="menu-link text-white">
                        <i class="menu-icon fas fa-solid fa-newspaper"></i>
                        <div data-i18n="News">News</div>
                    </a>
                </li>

                <li class="menu-item @if(request()->url() === route('categories')) {{ 'active' }} @endif">
                    <a href="{{ route('categories') }}" class="menu-link text-white">
                        <i class="menu-icon fas fa-solid fa-layer-group"></i>
                        <div data-i18n="Categories">Categories</div>
                    </a>
                </li>
            @endif
        @endauth
        <!--End of NewsRoom-->

        <!--Programs-->
        @auth
            @if (auth()->user()->hasRole(['Super Admin','Production']))
                <li class="menu-item @if(request()->url() === route('programs')) {{ 'active' }} @endif">
                    <a href="{{ route('programs') }}" class="menu-link text-white">
                        <i class="menu-icon fas fa-solid fa-tv"></i>
                        <div data-i18n="Tv Programs">Tv Programs</div>
                    </a>
                </li>
            @endif
        @endauth


        <!--Commercial Department-->
        @auth
            @if(auth()->user()->hasAnyRole(['Super Admin', 'Commercial Department']))
                <li class="menu-item @if(request()->url() === route('advertisements')) {{ 'active' }} @endif">
                    <a href="{{ route('advertisements') }}" class="menu-link text-white">
                        <i class="menu-icon fas fa-solid fa-radio"></i>
                        <div data-i18n="Video Adverts">Video Adverts</div>
                    </a>
                </li>

                <li class="menu-item @if(request()->url() === route('radio-adverts')) {{ 'active' }} @endif">
                    <a href="{{ route('radio-adverts') }}" class="menu-link text-white">
                        <i class="menu-icon fas fa-solid fa-radio"></i>
                        <div data-i18n="Radio adverts">Radio adverts</div>
                    </a>
                </li>
            @endif
        @endauth
        <!---End of Commercial Department-->



<!-- Admin view only -->
 @auth
    @if(auth()->user()->hasRole('Super Admin'))
        <li class="menu-item @if(request()->url() === route('reports')) {{ 'active' }} @endif">
            <a href="{{ route('reports') }}" class="menu-link text-white">
                <i class="menu-icon fas fa-solid fa-print"></i>
                <div data-i18n="Reports">Reports</div>
            </a>
        </li>



        <li class="menu-item @if(request()->url() === route('push-messages')) {{ 'active' }} @endif">
            <a href="{{ route('push-messages') }}" class="menu-link text-white">
                <i class="menu-icon fas fa-solid fa-message"></i>
                <div data-i18n="Push Messages">Push Messages</div>
            </a>
        </li>


   
        <li class="menu-item has-sub {{ request()->is('user*') ? 'active open' : '' }}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon fas fa-users-cog"></i>
                <div class="menu-header-text text-white">User Management</div>
            </a>

            <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('user_index') ? 'active' : '' }}">
                    <a href="{{ route('user_index') }}" class="menu-link">
                        <i class="menu-icon fas fa-users"></i>
                        <div class="menu-header-text text-white"> View Users</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->routeIs('super-user') ? 'active' : '' }}">
                    <a href="{{ route('super-user') }}" class="menu-link">
                        <i class="menu-icon fas fa-user-plus"></i>
                        <div class="menu-header-text text-white"> Create User </div>
                    </a> 
                </li>
            </ul>
        </li>
    @endif
@endauth


    </ul>
</aside>
<!-- / Menu -->

