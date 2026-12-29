<meta charset="UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Edudash - School, College & LMS Admin Dashboard Template')</title>
<link rel="icon" type="image/png" href="{{ asset('edudash-assets/favicon.png') }}">

{{-- urutan CSS sama dengan src/main.js di template asli --}}
<link rel="stylesheet" href="{{ asset('edudash-assets/css/remixicon.css') }}">
<link rel="stylesheet" href="{{ asset('edudash-assets/css/lib/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('edudash-assets/css/lib/apexcharts.css') }}">
<link rel="stylesheet" href="{{ asset('edudash-assets/css/lib/dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('edudash-assets/css/lib/flatpickr.min.css') }}">
<link rel="stylesheet" href="{{ asset('edudash-assets/css/lib/full-calendar.css') }}">
<link rel="stylesheet" href="{{ asset('edudash-assets/css/lib/calendar.css') }}">
<link rel="stylesheet" href="{{ asset('edudash-assets/css/style.css') }}">
@stack('styles')

{{-- tema tersimpan dipasang sebelum halaman digambar supaya tidak berkedip --}}
<script>
    (function () {
        var html = document.documentElement;
        var theme = localStorage.getItem('edudash-theme') || 'light';
        var dir = localStorage.getItem('edudash-direction');
        if (theme === 'system') theme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        html.setAttribute('data-theme', theme);
        if (dir) html.setAttribute('dir', dir);
    })();
</script>
