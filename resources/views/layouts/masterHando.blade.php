<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | BeSentry Berau Coal</title>

    <!--favicon-->
    <link rel="shortcut icon" href="{{ asset('theme-hando/images/favicon.ico') }}">

    <!-- Theme: Hando (https://themelock.com) -->
    <link href="{{ asset('theme-hando/css/app.min.css') }}" rel="stylesheet" type="text/css" id="app-style" />
    <link href="{{ asset('theme-hando/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <script src="{{ asset('theme-hando/js/head.js') }}"></script>

    @yield('css')
</head>

<body data-menu-color="light" data-sidebar="default">

<div id="app-layout">

    @include('layouts.hando.topbar')
    @include('layouts.hando.sidebar')

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">
                @yield('content')
            </div>
        </div>

        @include('layouts.hando.footer')
    </div>

</div>

<!-- Vendor -->
<script src="{{ asset('theme-hando/libs/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('theme-hando/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('theme-hando/libs/simplebar/simplebar.min.js') }}"></script>
<script src="{{ asset('theme-hando/libs/node-waves/waves.min.js') }}"></script>
<script src="{{ asset('theme-hando/libs/waypoints/lib/jquery.waypoints.min.js') }}"></script>
<script src="{{ asset('theme-hando/libs/jquery.counterup/jquery.counterup.min.js') }}"></script>
<script src="{{ asset('theme-hando/libs/feather-icons/feather.min.js') }}"></script>

<!-- App js -->
<script src="{{ asset('theme-hando/js/app.js') }}"></script>

@yield('scripts')

</body>
</html>
