@auth('superadmin')
    <div class="main-header-logo">
        <!-- Logo Header -->
        <div class="logo-header" data-background-color="dark">
            <a href="index.html" class="logo">
                <img src="{{ asset('assets/img/kaiadmin/logo_light.svg') }}" alt="navbar brand" class="navbar-brand"
                    height="20" />
            </a>
            <div class="nav-toggle">
                <button class="btn btn-toggle toggle-sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <button class="btn btn-toggle sidenav-toggler">
                    <i class="fa-solid fa-angle-left"></i>
                </button>
            </div>
            <button class="topbar-toggler more">
                <i class="fa-solid fa-ellipsis-vertical"></i>
            </button>
        </div>
        <!-- End Logo Header -->
    </div>
    <!-- Navbar Header -->
    <nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
        <div class="container-fluid">
            <button type="button" class="btn btn-toggle topbar-toggler sidebar-open" aria-label="Open menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                <li class="nav-item topbar-user dropdown hidden-caret">
                    <a class="dropdown-toggle profile-pic" data-ui-toggle="dropdown" href="#" aria-expanded="false">
                        @if (Auth::user()->profile)
                            <img src="{{ asset(Auth::user()->profile ? 'assets/img/superadmin_profile/' . Auth::user()->profile : 'assets/img/default.png') }}" alt="Profile"
                                class="rounded-circle" width="30" height="30">
                        @else
                            <img src="{{ asset('assets/img/superadmin_profile/default.png') }}" alt="Profile"
                                class="rounded-circle" width="30" height="30">
                        @endif
                        <span class="profile-username">
                            <span class="fw-bold">{{ Auth::guard('superadmin')->user()->name }}</span>
                            <!-- Dynamic admin name -->
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-user animated fadeIn">
                        <div class="dropdown-user-scroll scrollbar-outer">
                            <li>
                                <div class="user-box">

                                    <div class="u-text">
                                        <h4>{{ Auth::guard('superadmin')->user()->name }}</h4> <!-- Dynamic admin name -->
                                        <p class="text-muted">{{ Auth::guard('superadmin')->user()->email }}</p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item"
                                    href="{{ route('superadmin.profile', ['superadmin' => Auth::guard('superadmin')->user()]) }}">My
                                    Profile</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="{{ route('superadmin.logout') }}"
                                    onclick="event.preventDefault();
                                document.getElementById('logout-form-admin').submit();">
                                    Logout
                                </a>
                            </li>
                        </div>
                    </ul>
                </li>
                <form id="logout-form-admin" action="{{ route('superadmin.logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </ul>
        </div>
    </nav>
    <!-- End Navbar -->
@endauth
