<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    @include('edudash.partials.head')
</head>

<body>
    <div class="body-overlay"></div>

    <div id="app">
        @include('edudash.partials.theme-customizer')

        @yield('content')
    </div>

    @include('edudash.partials.scripts')
</body>

</html>
