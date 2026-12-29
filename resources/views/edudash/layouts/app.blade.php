<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    @include('edudash.partials.head')
</head>

<body>
    <div class="body-overlay"></div>

    <div id="app">
        @include('edudash.partials.sidebar')

        <main class="dashboard-main">
            @include('edudash.partials.navbar')

            <div class="dashboard-main-body">
                @yield('content')
            </div>

            @include('edudash.partials.footer')

            {{-- panel yang di template asli berada di dalam <main> --}}
            @yield('main-overlays')
        </main>

        @include('edudash.partials.theme-customizer')

        {{-- sidebar tambah/edit, overlay, dan modal milik halaman --}}
        @yield('overlays')
    </div>

    @include('edudash.partials.scripts')
</body>

</html>
