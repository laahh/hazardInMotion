<!-- Page Header Start-->
<div class="page-main-header">
    <div class="main-header-right row m-0">
        <div class="main-header-left" style="justify-content:center; gap:18px;">
            <div class="logo-wrapper">
                <a href="{{ route('oase.dashboard') }}"><img class="img-fluid" src="{{ asset('build/images/logo-removebg.png') }}" alt="Berau Coal" style="max-height:46px"></a>
            </div>
            <div class="dark-logo-wrapper">
                <a href="{{ route('oase.dashboard') }}"><img class="img-fluid" src="{{ asset('build/images/logo-removebg.png') }}" alt="Berau Coal" style="max-height:46px"></a>
            </div>
            <div class="toggle-sidebar"><i class="status_toggle middle" data-feather="align-center" id="sidebar-toggle"></i></div>
        </div>

        <div class="left-menu-header col">
            <h5 class="mb-0">OASe &middot; Mini CA</h5>
        </div>

        <div class="nav-right col pull-right right-menu p-0 box-col-6">
            <ul class="nav-menus">
                <li><a class="text-dark" href="{{ url('/') }}" title="Kembali ke BeSentry"><i data-feather="arrow-left-circle"></i></a></li>
                <li><a class="text-dark" href="#!" onclick="javascript:toggleFullScreen()"><i data-feather="maximize"></i></a></li>
                <li>
                    <div class="mode"><i class="fa fa-moon-o"></i></div>
                </li>
                <li>
                    <a class="text-dark" href="javascript:void(0)"><i data-feather="user"></i> {{ auth()->user()->name ?? 'Guest' }}</a>
                </li>
                <li class="onhover-dropdown p-0">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-primary-light" type="submit"><i data-feather="log-out"></i> Keluar</button>
                    </form>
                </li>
            </ul>
        </div>

        <div class="d-lg-none mobile-toggle pull-right w-auto"><i data-feather="more-horizontal"></i></div>
    </div>
</div>
<!-- Page Header Ends-->
