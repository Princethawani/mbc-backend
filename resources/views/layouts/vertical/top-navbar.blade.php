<!-- Navbar -->
<nav class="layout-navbar container-xxl navbar ml-0 navbar-expand-xl navbar-detached navbar-dark bg-dark navbar-dark align-items-center bg-navbar-theme" id="layout-navbar" style="margin-top: 0px; background-color: #941E25 !important;">
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0   d-xl-none ">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
            <i class="bx bx-menu bx-sm"></i>
        </a>
    </div>

    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
        <!-- Search -->
        <div class="navbar-nav align-items-center">
            <div class="nav-item navbar-search-wrapper mb-0 text-white">
                <h3 class="text-white">MBC App CMS</h3>
            </div>
        </div>
        <!-- /Search -->


        <ul class="navbar-nav flex-row align-items-center ms-auto">

            <!-- Notification -->
{{--            <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-3 me-xl-1">--}}
{{--                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">--}}
{{--                    <i class="bx bx-bell bx-sm"></i>--}}
{{--                    <span class="badge bg-danger rounded-pill badge-notifications">1</span>--}}
{{--                </a>--}}
{{--                <ul class="dropdown-menu dropdown-menu-end py-0">--}}
{{--                    <li class="dropdown-menu-header border-bottom">--}}
{{--                        <div class="dropdown-header d-flex align-items-center py-3">--}}
{{--                            <h5 class="text-body mb-0 me-auto">Notification</h5>--}}
{{--                            <a href="javascript:void(0)" class="dropdown-notifications-all text-body" data-bs-toggle="tooltip" data-bs-placement="top" title="Mark all as read"><i class="bx fs-4 bx-envelope-open"></i></a>--}}
{{--                        </div>--}}
{{--                    </li>--}}
{{--                    <li class="dropdown-notifications-list scrollable-container">--}}
{{--                        <ul class="list-group list-group-flush">--}}
{{--                            <li class="list-group-item list-group-item-action dropdown-notifications-item">--}}
{{--                                <div class="d-flex">--}}
{{--                                    <div class="flex-shrink-0 me-3">--}}
{{--                                        <div class="avatar">--}}
{{--                                            <img src="{{assert('default-user.png')}}" alt class="w-px-40 h-auto rounded-circle">--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
{{--                                    <div class="flex-grow-1">--}}
{{--                                        <h6 class="mb-1">Congratulation Lettie 🎉</h6>--}}
{{--                                        <p class="mb-0">Won the monthly best seller gold badge</p>--}}
{{--                                        <small class="text-muted">1h ago</small>--}}
{{--                                    </div>--}}
{{--                                    <div class="flex-shrink-0 dropdown-notifications-actions">--}}
{{--                                        <a href="javascript:void(0)" class="dropdown-notifications-read"><span class="badge badge-dot"></span></a>--}}
{{--                                        <a href="javascript:void(0)" class="dropdown-notifications-archive"><span class="bx bx-x"></span></a>--}}
{{--                                    </div>--}}
{{--                                </div>--}}
{{--                            </li>--}}
{{--                            <li class="list-group-item list-group-item-action dropdown-notifications-item">--}}
{{--                                <div class="d-flex">--}}
{{--                                    <div class="flex-shrink-0 me-3">--}}
{{--                                        <div class="avatar">--}}
{{--                                            <span class="avatar-initial rounded-circle bg-label-danger">CF</span>--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
{{--                                    <div class="flex-grow-1">--}}
{{--                                        <h6 class="mb-1">Charles Franklin</h6>--}}
{{--                                        <p class="mb-0">Accepted your connection</p>--}}
{{--                                        <small class="text-muted">12hr ago</small>--}}
{{--                                    </div>--}}
{{--                                    <div class="flex-shrink-0 dropdown-notifications-actions">--}}
{{--                                        <a href="javascript:void(0)" class="dropdown-notifications-read"><span class="badge badge-dot"></span></a>--}}
{{--                                        <a href="javascript:void(0)" class="dropdown-notifications-archive"><span class="bx bx-x"></span></a>--}}
{{--                                    </div>--}}
{{--                                </div>--}}
{{--                            </li>--}}
{{--                        </ul>--}}
{{--                    </li>--}}
{{--                    <li class="dropdown-menu-footer border-top">--}}
{{--                        <a href="javascript:void(0);" class="dropdown-item d-flex justify-content-center p-3">--}}
{{--                            View all notifications--}}
{{--                        </a>--}}
{{--                    </li>--}}
{{--                </ul>--}}
{{--            </li>--}}
            <!--/ Notification -->


            <!-- User -->
            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                    <div class="avatar avatar-online">
                        <img src="{{asset('default-user.png')}}" alt class="w-px-40 h-auto rounded-circle">
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="">
                            <div class="d-flex">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar avatar-online">
                                        <img src="{{asset('default-user.png')}}" alt class="w-px-40 h-auto rounded-circle">
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="fw-semibold d-block">{{\App\Helpers\UserSession::Name()}}</span>
                                    <small class="text-muted">{{\App\Helpers\UserSession::PrimaryRole()}}</small>
                                </div>
                            </div>
                        </a>
                    </li>
                    <li>
                        <div class="dropdown-divider"></div>
                    </li>


                    <li>
                        <div class="dropdown-divider"></div>
                    </li>

                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <a class="dropdown-item" id="main-logout-link" href="#" onclick="event.preventDefault(); this.closest('form').submit();">
                                <i class="bx bx-power-off me-2"></i>
                                <span class="align-middle">Log Out</span>
                            </a>
                        </form>
                    </li>
                </ul>
            </li>
            <!--/ User -->


        </ul>
    </div>


    <!-- Search Small Screens -->
    <div class="navbar-search-wrapper search-input-wrapper  d-none">
        <input type="text" class="form-control search-input container-xxl border-0" placeholder="Search..." aria-label="Search...">
        <i class="bx bx-x bx-sm search-toggler cursor-pointer"></i>
    </div>
</nav>
<!-- / Navbar -->
