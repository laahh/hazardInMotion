<!doctype html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | BeSentry Berau Coal</title>

    <link rel="icon" href="{{ asset('theme-viho/images/favicon.png') }}" type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset('theme-viho/images/favicon.png') }}" type="image/x-icon">

    <!-- Google font (sama seperti template Viho asli) -->
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Rubik:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

    <!-- Theme: Viho (pixelstrap) -->
    <link rel="stylesheet" type="text/css" href="{{ asset('theme-viho/css/fontawesome.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('theme-viho/css/icofont.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('theme-viho/css/themify.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('theme-viho/css/feather-icon.css') }}">
    <!-- Bootstrap css -->
    <link rel="stylesheet" type="text/css" href="{{ asset('theme-viho/css/bootstrap.css') }}">
    <!-- App css -->
    <link rel="stylesheet" type="text/css" href="{{ asset('theme-viho/css/style.css') }}">
    <link id="color" rel="stylesheet" href="{{ asset('theme-viho/css/color-1.css') }}" media="screen">
    <!-- Responsive css -->
    <link rel="stylesheet" type="text/css" href="{{ asset('theme-viho/css/responsive.css') }}">

    @yield('css')
</head>

<body>
    <!-- Loader starts-->
    <div class="loader-wrapper">
        <div class="theme-loader">
            <div class="loader-p"></div>
        </div>
    </div>
    <!-- Loader ends-->

    <!-- page-wrapper Start-->
    <div class="page-wrapper compact-wrapper" id="pageWrapper">

        @include('layouts.oase.topbar')

        <!-- Page Body Start-->
        <div class="page-body-wrapper horizontal-menu">

            @include('layouts.oase.sidebar')

            <div class="page-body">
                <!-- Container-fluid starts-->
                <div class="container-fluid">
                    @yield('content')
                </div>
                <!-- Container-fluid Ends-->
            </div>

            @include('layouts.oase.footer')

        </div>
    </div>

    <!-- latest jquery-->
    <script src="{{ asset('theme-viho/js/jquery-3.5.1.min.js') }}"></script>
    <!-- feather icon js-->
    <script src="{{ asset('theme-viho/js/icons/feather-icon/feather.min.js') }}"></script>
    <script src="{{ asset('theme-viho/js/icons/feather-icon/feather-icon.js') }}"></script>
    <!-- Sidebar jquery-->
    <script src="{{ asset('theme-viho/js/sidebar-menu.js') }}"></script>
    <script src="{{ asset('theme-viho/js/config.js') }}"></script>
    <!-- Bootstrap js-->
    <script src="{{ asset('theme-viho/js/bootstrap/popper.min.js') }}"></script>
    <script src="{{ asset('theme-viho/js/bootstrap/bootstrap.min.js') }}"></script>
    <!-- Theme js-->
    <script src="{{ asset('theme-viho/js/script.js') }}"></script>

    @yield('scripts')
</body>
</html>
