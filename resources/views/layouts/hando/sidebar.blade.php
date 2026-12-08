<!-- Left Sidebar Start -->
<div class="app-sidebar-menu">
    <div class="h-100" data-simplebar>

        <div id="sidebar-menu">

            <div class="logo-box">
                <a href="{{ route('oase.dashboard') }}" class="logo logo-light">
                    <span class="logo-sm">
                        <img src="{{ asset('theme-hando/images/logo-sm.png') }}" alt="" height="22">
                    </span>
                    <span class="logo-lg">
                        <img src="{{ asset('build/images/logo-berau.png') }}" alt="" height="28">
                    </span>
                </a>
                <a href="{{ route('oase.dashboard') }}" class="logo logo-dark">
                    <span class="logo-sm">
                        <img src="{{ asset('theme-hando/images/logo-sm.png') }}" alt="" height="22">
                    </span>
                    <span class="logo-lg">
                        <img src="{{ asset('build/images/logo-berau.png') }}" alt="" height="28">
                    </span>
                </a>
            </div>

            <ul id="side-menu">

                <li class="menu-title">OASe &middot; Mini CA</li>

                <li>
                    <a href="{{ route('oase.dashboard') }}">
                        <i data-feather="home"></i>
                        <span> Overview </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('oase.events.index') }}">
                        <i data-feather="calendar"></i>
                        <span> Event Planner </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('oase.execution.index') }}">
                        <i data-feather="check-square"></i>
                        <span> Execution Tracker </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('oase.findings.index') }}">
                        <i data-feather="alert-triangle"></i>
                        <span> Findings &amp; CAPA </span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('oase.leaderboard') }}">
                        <i data-feather="bar-chart-2"></i>
                        <span> Leaderboard </span>
                    </a>
                </li>

                @auth
                @if(auth()->user()->hasRole('oase-super-admin'))
                <li class="menu-title mt-2">Governance</li>
                <li>
                    <a href="{{ route('oase.access.index') }}">
                        <i data-feather="shield"></i>
                        <span> User &amp; Access </span>
                    </a>
                </li>
                @endif
                @endauth

            </ul>

        </div>
        <!-- End Sidebar -->

        <div class="clearfix"></div>

    </div>
</div>
<!-- Left Sidebar End -->
