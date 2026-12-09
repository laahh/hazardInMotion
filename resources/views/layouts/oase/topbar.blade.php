{{--
    Topbar OASe — struktur mengikuti prototipe resmi public/theme-viho/index.html
    (.shell .main > .topbar: tombol toggle sidebar, breadcrumb, topactions).
--}}
<header class="topbar">
    <div class="crumb">
        <button type="button" id="sidebar-toggle" class="btn btn-sm btn-outline-secondary" title="Tampilkan / sembunyikan menu">
            <i data-feather="menu" style="width:16px;height:16px"></i>
        </button>
        <span class="workspace-brand">
            <img src="{{ asset('build/images/logo-removebg.png') }}" alt="Berau Coal">
            OAS<span class="brand-e">e</span>
        </span>
        <span style="color:#c3cbd7">/</span>
        <strong>@yield('title')</strong>
    </div>

    <div class="topactions">
        <a href="{{ url('/') }}" class="btn btn-sm btn-outline-secondary" title="Kembali ke BeSentry">
            <i data-feather="arrow-left-circle" style="width:16px;height:16px"></i>
        </a>
        <span class="small text-muted d-none d-md-inline">{{ auth()->user()->name ?? 'Guest' }}</span>
        <form method="POST" action="{{ route('logout') }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">
                <i data-feather="log-out" style="width:16px;height:16px"></i> Keluar
            </button>
        </form>
    </div>
</header>
