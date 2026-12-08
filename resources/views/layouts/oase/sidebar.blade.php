<!-- Page Sidebar Start-->
<header class="main-nav">
    <div class="sidebar-user text-center">
        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center"
             style="width:70px;height:70px;background:#24695c;color:#fff;font-size:26px;font-weight:600;border:10px solid rgba(36,105,92,0.2);">
            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
        </div>
        <h6 class="mt-3 f-14 f-w-600 mb-0">{{ auth()->user()->name ?? 'Guest' }}</h6>
        <p class="mb-0 font-roboto">{{ auth()->user()?->roles?->first()?->name ?? 'OASe User' }}</p>
        {{-- Summary Plan vs Aktual - dummy sementara, belum terhubung ke data real --}}
        <ul>
            <li><span>24</span>
                <p>Plan</p>
            </li>
            <li><span>18</span>
                <p>Aktual</p>
            </li>
            <li><span>75%</span>
                <p>Capaian</p>
            </li>
        </ul>
    </div>
    <nav>
        <div class="main-navbar">
            <div class="left-arrow" id="left-arrow"><i data-feather="arrow-left"></i></div>

            <div id="mainnav">
                <ul class="nav-menu custom-scrollbar">
                    <li class="back-btn">
                        <div class="mobile-back text-end"><span>Back</span><i class="fa fa-angle-right ps-2" aria-hidden="true"></i></div>
                    </li>

                    <li class="sidebar-main-title">
                        <div><h6>OASe &middot; Mini CA</h6></div>
                    </li>

                    <li class="dropdown">
                        <a class="nav-link menu-title link-nav" href="{{ route('oase.dashboard') }}"><i data-feather="home"></i><span>Overview</span></a>
                    </li>

                    <li class="dropdown">
                        <a class="nav-link menu-title link-nav" href="{{ route('oase.events.index') }}"><i data-feather="calendar"></i><span>Event Planner</span></a>
                    </li>

                    <li class="dropdown">
                        <a class="nav-link menu-title link-nav" href="{{ route('oase.execution.index') }}"><i data-feather="check-square"></i><span>Execution Tracker</span></a>
                    </li>

                    <li class="dropdown">
                        <a class="nav-link menu-title link-nav" href="{{ route('oase.findings.index') }}"><i data-feather="alert-triangle"></i><span>Findings &amp; CAPA</span></a>
                    </li>

                    <li class="dropdown">
                        <a class="nav-link menu-title link-nav" href="{{ route('oase.leaderboard') }}"><i data-feather="bar-chart-2"></i><span>Leaderboard</span></a>
                    </li>

                    @auth
                    @if(auth()->user()->hasRole('oase-super-admin'))
                    <li class="sidebar-main-title">
                        <div><h6>Governance</h6></div>
                    </li>
                    <li class="dropdown">
                        <a class="nav-link menu-title link-nav" href="{{ route('oase.access.index') }}"><i data-feather="shield"></i><span>User &amp; Access</span></a>
                    </li>
                    @endif
                    @endauth
                </ul>
            </div>

            <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
        </div>
    </nav>
</header>
<!-- Page Sidebar Ends-->
