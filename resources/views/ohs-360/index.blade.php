@php
    $wow = static fn (string $jalur): string => asset("wowdash-admin/assets/$jalur");
    $aset = static fn (string $jalur): string => asset("ohs360-assets/$jalur") . '?v=' . (@filemtime(public_path("ohs360-assets/$jalur")) ?: '1');
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OHS 360</title>
    <link rel="icon" type="image/png" href="{{ asset('build/images/logo-removebg.png') }}">
    <link rel="stylesheet" href="{{ $wow('css/remixicon.css') }}">
    <link rel="stylesheet" href="{{ $wow('css/lib/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ $wow('css/lib/apexcharts.css') }}">
    <link rel="stylesheet" href="{{ $wow('css/style.css') }}">
    <link rel="stylesheet" href="{{ $aset('css/ohs360.css') }}">
</head>
<body>

<main class="dashboard-main">
    @include('ohs-360.partials.navbar')

    <div id="isi" style="--foto: url('{{ asset('images/portal/ohs-hero.jpg') }}')" tabindex="-1" data-sudut-awal="{{ $sudut }}" data-url="{{ url('/ohs-360') }}">
        <p class="p-24 mb-0">Memuat…</p>
        <noscript>Halaman ini memerlukan JavaScript.</noscript>
    </div>
</main>

<div class="modal fade" id="rincian" tabindex="-1" aria-labelledby="rincian-judul" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content radius-12"></div>
    </div>
</div>

<script type="application/json" id="data-ohs360">@json($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)</script>
@foreach (['js/lib/jquery-3.7.1.min.js', 'js/lib/bootstrap.bundle.min.js', 'js/lib/apexcharts.min.js'] as $berkas)
    <script src="{{ $wow($berkas) }}"></script>
@endforeach
@foreach (['inti', 'komponen', 'orang', 'rantai', 'rincian', 'manajemen', 'departemen', 'intervensi', 'evaluator', 'mulai'] as $berkas)
    <script src="{{ $aset("js/$berkas.js") }}"></script>
@endforeach
<script src="{{ $wow('js/app.js') }}"></script>
</body>
</html>
