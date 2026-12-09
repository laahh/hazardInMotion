{{--
    Sidebar OASe — struktur & nav mengikuti prototipe resmi
    public/theme-viho/index.html (.shell > .sidebar: logo, navhint group,
    daftar .nav). Item nav dipetakan ke route yang benar-benar ada di app
    ini; item prototipe yang belum punya halaman (Analytics, Settings) tidak
    disertakan supaya tidak ada link mati.
--}}
<aside class="sidebar">
    <div class="logo">
        <img src="{{ asset('build/images/logo-removebg.png') }}" alt="Berau Coal">
        <div>
            <b>OAS<span class="brand-e">e</span></b>
            <small>MINI CA &middot; FIELD ASSURANCE</small>
        </div>
    </div>

    <div class="navhint">Workspace</div>
    @auth
    @if(auth()->user()->hasPermission('oase.analytics.view'))
    <a href="{{ route('oase.dashboard') }}" class="nav {{ request()->routeIs('oase.dashboard') ? 'active' : '' }}">
        <i data-feather="home"></i><span>Overview</span>
    </a>
    @endif
    @endauth
    <a href="{{ route('oase.events.index') }}" class="nav {{ request()->routeIs('oase.events.*') ? 'active' : '' }}">
        <i data-feather="calendar"></i><span>Event Planner</span>
        <span class="navnum">{{ $navEventCount ?? 0 }}</span>
    </a>
    @auth
    @if(auth()->user()->hasPermission('oase.execution.input'))
    <a href="{{ route('oase.execution.index') }}" class="nav {{ request()->routeIs('oase.execution.*') ? 'active' : '' }}">
        <i data-feather="check-square"></i><span>Execution Tracker</span>
    </a>
    @endif
    @endauth
    <a href="{{ route('oase.findings.index') }}" class="nav {{ request()->routeIs('oase.findings.*') ? 'active' : '' }}">
        <i data-feather="alert-triangle"></i><span>Findings &amp; CAPA</span>
        <span class="navnum">{{ $navFindCount ?? 0 }}</span>
    </a>
    @auth
    @if(auth()->user()->hasPermission('oase.leaderboard.view'))
    <a href="{{ route('oase.leaderboard') }}" class="nav {{ request()->routeIs('oase.leaderboard') ? 'active' : '' }}">
        <i data-feather="bar-chart-2"></i><span>Leaderboard</span>
    </a>
    @endif
    @endauth

    @auth
    @if(auth()->user()->hasPermission('oase.access.manage'))
    <div class="navhint">Governance</div>
    <a href="{{ route('oase.access.index') }}" class="nav {{ request()->routeIs('oase.access.*') ? 'active' : '' }}">
        <i data-feather="shield"></i><span>User &amp; Access</span>
    </a>
    @endif
    @endauth

    <div class="sidefoot">
        <div class="oase-online"><span class="dot"></span> {{ auth()->user()->name ?? 'Guest' }}</div>
        <div>PT Berau Coal &middot; OHS</div>
    </div>
</aside>
