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

    <!-- Font: Poppins — modul OASe sengaja tidak pakai Arial (lihat komentar .shell di bawah) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{--
        Shell OASe — struktur & identitas warna diambil dari prototipe resmi
        public/theme-viho/index.html (#oase-workspace-identity: sidebar gelap
        #151b1f, aksen amber #f4a313, teks "e" merah #ff262b). Semua rule
        di-scope ke .shell supaya hanya berlaku di modul OASe (layout ini
        tidak dipakai modul lain), mewarnai ulang komponen Bootstrap yang
        sudah ada (btn/table/badge) tanpa mengganti markup setiap halaman.

        Catatan font: prototipe aslinya memakai Arial (lihat #compact-enterprise
        di public/theme-viho/index.html) untuk ukuran & kerapatan komponennya,
        tapi atas permintaan user, typeface-nya sendiri diganti dari Arial ke
        Inter, lalu ke Poppins (via Google Fonts di atas) — ukuran, padding,
        dan kerapatan tetap mengikuti compact-enterprise persis, hanya
        typeface-nya yang berubah.
    --}}
    <style>
        .shell {
            --oase-bg: #f2f3f3; --oase-ink: #151b1f; --oase-muted: #626a70; --oase-stroke: #d8dcde;
            --oase-brand: #805000; --oase-brand2: #f4a313; --oase-red: #ff262b;
            display: flex; min-height: 100vh; background: var(--oase-bg); color: var(--oase-ink);
            font-family: 'Poppins', system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            font-size: 12.5px; line-height: 1.45; -webkit-font-smoothing: antialiased;
        }
        .shell h1, .shell h2, .shell h3, .shell h4, .shell h5, .shell h6 { font-family: inherit; }
        .shell .page-header h3 { font-size: 20px; font-weight: 790; letter-spacing: -.3px; margin: 0 0 2px; color: var(--oase-ink); }
        .shell .page-header p.text-muted { font-size: 11px; color: #596773; margin: 0 0 12px; }
        .shell .card-header h5 { font-size: 12px; font-weight: 700; margin: 0; color: var(--oase-ink); }
        .shell .card-header .text-muted.small { font-size: 10px; color: #596773; }

        {{--
            Ukuran teks di bawah ini disalin byte-per-byte dari
            #compact-enterprise pada public/theme-viho/index.html (satu-
            satunya blok yang mengatur font-family/font-size body dan MENANG
            di cascade, karena ia <style> terpisah yang dimuat setelah blok
            dasar — lihat .field/.btn/.status-pill/.risk/.data-table di sana).
            Sebelumnya hanya .oase-toolbar yang disamakan, jadi SEMUA form
            lain (Buat Event, Execution, CAPA, Access) masih memakai ukuran
            default Bootstrap (±16px) yang jauh lebih besar dari sekitarnya.
        --}}
        .shell label, .shell .form-label { font-size: 11px; color: #394953; font-weight: 600; margin-bottom: 4px; }
        .shell .form-control, .shell .form-select {
            border-radius: 2px; padding: 6px 7px; font-size: 12px; line-height: 1.35;
            border-color: var(--oase-stroke); color: var(--oase-ink);
        }
        .shell textarea.form-control { min-height: 44px; }
        .shell .form-control::placeholder { color: #8995a6; }
        .shell .form-control:focus, .shell .form-select:focus {
            border-color: var(--oase-brand2); box-shadow: 0 0 0 .15rem rgba(244,163,19,.18);
        }
        .shell .input-group-text { border-radius: 2px 0 0 2px; border-color: var(--oase-stroke); background: #fff; font-size: 12px; color: var(--oase-muted); }
        .shell .form-control-sm, .shell .form-select-sm { font-size: 11px; padding: 4px 6px; border-radius: 2px; }
        .shell .form-check-label { font-size: 12px; font-weight: 400; }

        .shell .sidebar {
            width: 240px; flex-shrink: 0; background: #151b1f; color: #d6dce0;
            border-right: 1px solid #30383d; padding: 22px 14px;
            position: fixed; top: 0; left: 0; bottom: 0; height: 100vh; z-index: 1030;
            display: flex; flex-direction: column; overflow-y: auto;
        }
        .shell .sidebar .logo { display: flex; align-items: center; gap: 10px; padding: 0 6px 18px; border-bottom: 1px solid #30383d; margin-bottom: 8px; }
        .shell .sidebar .logo img { max-height: 34px; }
        .shell .sidebar .logo b { display: block; font-size: 18px; letter-spacing: -.5px; color: #fff; }
        .shell .sidebar .logo .brand-e { color: var(--oase-red); }
        .shell .sidebar .logo small { display: block; font-size: 8px; letter-spacing: .6px; color: #9aa6ad; }
        .shell .navhint { font-size: 10px; letter-spacing: 1px; color: #8a949a; padding: 14px 10px 6px; text-transform: uppercase; font-weight: 700; }
        .shell .nav { display: flex; align-items: center; gap: 10px; width: 100%; border: 0; background: none;
            color: #cbd2d6; text-align: left; padding: 10px 11px; border-radius: 6px; margin: 2px 0;
            font-weight: 600; font-size: 12px; text-decoration: none; }
        .shell .nav svg, .shell .nav i { width: 16px; height: 16px; flex-shrink: 0; }
        .shell .nav:hover { background: #292d2e; color: #fff; }
        .shell .nav.active { background: #343025; color: #ffc261; box-shadow: inset 3px 0 #f4a313; }
        .shell .navnum { margin-left: auto; font-size: 10px; background: #3b3528; color: #ffd48a; padding: 2px 6px; border-radius: 4px; }
        .shell .sidefoot { margin-top: auto; border-top: 1px solid #30383d; padding: 14px 10px 0; font-size: 10px; line-height: 1.7; color: #9aa6ad; }
        .shell .sidefoot .oase-online { display: flex; gap: 6px; align-items: center; color: #77dbb7; background: none; }
        .shell .sidefoot .dot { width: 6px; height: 6px; background: #3fd69d; border-radius: 50%; }

        .shell .main { min-width: 0; flex: 1; display: flex; flex-direction: column; margin-left: 240px; }
        .shell .topbar { height: 60px; background: #fff; border-bottom: 1px solid var(--oase-stroke);
            display: flex; justify-content: space-between; align-items: center; padding: 0 20px; gap: 12px; }
        .shell .topbar .crumb { display: flex; align-items: center; gap: 10px; font-weight: 600; color: var(--oase-muted); font-size: 13px; }
        .shell .topbar .crumb strong { color: var(--oase-ink); }
        .shell .topbar .workspace-brand { font-weight: 800; color: var(--oase-ink); display: flex; align-items: center; gap: 6px; }
        .shell .topbar .workspace-brand img { height: 22px; }
        .shell .topactions { display: flex; align-items: center; gap: 6px; }
        .shell .content { flex: 1; padding: 22px 24px 40px; max-width: 1800px; margin: 0 auto; width: 100%; }

        .shell .btn { border-radius: 2px; font-size: 11px; padding: 5px 9px; min-height: 28px; }
        .shell .btn-sm { padding: 4px 8px; font-size: 10px; min-height: 24px; }
        .shell .btn-outline-secondary, .shell .btn-outline-primary { color: var(--oase-ink); border-color: var(--oase-stroke); }
        .shell .btn-outline-secondary:hover, .shell .btn-outline-primary:hover { background: #fff5e3; border-color: #d9b77e; }
        .shell .btn-primary, .shell .btn-warning, .shell .btn-success {
            background: var(--oase-brand2) !important; border-color: #d88b0a !important; color: var(--oase-ink) !important;
        }
        .shell .btn-primary:hover, .shell .btn-warning:hover, .shell .btn-success:hover { background: #ffb62e !important; }
        .shell .badge-primary { background: var(--oase-brand2) !important; color: var(--oase-ink) !important; }

        .shell .card { border-radius: 4px; }
        .shell .table thead th, .shell .data-table thead th { background: #e9ebec; color: #30383d; font-size: 10px; text-transform: uppercase;
            letter-spacing: .15px; font-weight: 700; white-space: nowrap; }
        .shell .table td, .shell .data-table td { font-size: 11px; line-height: 1.35; }
        .shell .table tbody tr:hover, .shell .data-table tbody tr:hover { background: #fff8ec; }
        .shell .table tbody tr.table-danger, .shell .data-table tbody tr.table-danger { background: #fdeeee !important; }

        .shell .metrics { display: grid; grid-template-columns: repeat(6, minmax(0,1fr)); gap: 0; margin-bottom: 16px;
            border: 1px solid var(--oase-stroke); background: #fff; border-radius: 3px; overflow: hidden; }
        .shell .metric { border-right: 1px solid var(--oase-stroke); padding: 12px 14px; min-height: 78px; }
        .shell .metric:last-child { border-right: 0; }
        .shell .metric .tag { font-size: 10px; color: var(--oase-muted); font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
        .shell .metric .big { font-size: 24px; font-weight: 800; letter-spacing: -.5px; margin: 3px 0 0; color: var(--oase-ink); line-height: 1.1; }
        .shell .metric .big.positive { color: #15836d; }
        .shell .metric .big.danger { color: #d95054; }
        .shell .metric .big.warning { color: var(--oase-brand); }
        .shell .metric .mini { font-size: 10px; color: #8995a6; }
        @media (max-width: 1100px) { .shell .metrics { grid-template-columns: repeat(3,1fr); } .shell .metric { border-bottom: 1px solid var(--oase-stroke); } }
        @media (max-width: 650px) { .shell .metrics { grid-template-columns: repeat(2,1fr); } }

        .shell .panel-card { background: #fff; border: 1px solid var(--oase-stroke); border-radius: 3px; box-shadow: none; margin-bottom: 20px; }

        .shell .status-pill { display: inline-flex; gap: 4px; align-items: center; border-radius: 2px; padding: 2px 5px;
            font-size: 10px; font-weight: 600; background: #f3f6fa; color: #6b7990; white-space: nowrap; }
        .shell .status-pill.closed, .shell .status-pill.success, .shell .status-pill.done { background: #e3f5ee; color: #168166; }
        .shell .status-pill.open { background: #fff0ef; color: #cf5353; }
        .shell .status-pill.in_progress, .shell .status-pill.warning, .shell .status-pill.planned { background: #fff0d4; color: #805000; }
        .shell .status-pill.muted, .shell .status-pill.cancelled { background: #f3f6fa; color: #6b7990; }

        .shell .risk { display: inline-flex; align-items: center; gap: 5px; font-weight: 800; font-size: 10px; }
        .shell .risk:before { content: ""; height: 7px; width: 7px; background: #a0adc0; }
        .shell .risk.red:before { background: var(--oase-red); }
        .shell .risk.yellow:before { background: #f4a313; }
        .shell .risk.green:before { background: #27a886; }
        .shell .risk.blue:before { background: #5987de; }

        .shell .eyebrow { text-transform: uppercase; color: var(--oase-brand); font-weight: 800; letter-spacing: 1.2px; font-size: 10px; }
        .shell .notice { border-radius: 2px; padding: 7px 9px; margin: 7px 0; font-size: 11px; line-height: 1.4; }
        .shell .notice:not(.alert-danger) { background: #fff8ec; border-color: #efdbba !important; color: #654819; }

        .shell.sidebar-hidden .sidebar { display: none !important; }
        .shell.sidebar-hidden .main { margin-left: 0; }
        @media (max-width: 900px) {
            .shell .sidebar { transform: translateX(-100%); transition: transform .2s; }
            .shell.sidebar-hidden .sidebar { display: flex !important; transform: translateX(0); }
            .shell .main, .shell.sidebar-hidden .main { margin-left: 0; }
        }
    </style>

    {{--
        Select2 (CDN, pola sama dengan evaluasi-well/mitra-assignments) — supaya
        SEMUA dropdown <select> di modul OASe bisa dicari, bukan cuma yang
        opsinya sedikit. Dibuat generik (lihat window.oaseSelect2 di bawah),
        bukan per-halaman, karena module ini punya banyak select: statis
        (events/execution filter, access role/user) maupun yang diisi AJAX
        atau di-clone dari <template> (lihat findings/index & execution/form).
    --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        .shell .select2-container .select2-selection--single { height: 31px; border: 1px solid var(--oase-stroke); border-radius: 3px; }
        .shell .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 29px; font-size: 12.5px; color: var(--oase-ink); padding-left: 10px; }
        .shell .select2-container--default .select2-selection--single .select2-selection__arrow { height: 29px; }
        .shell .select2-container .select2-selection--single .select2-selection__placeholder { color: #6c757d; }
        .shell .form-select-sm + .select2-container .select2-selection--single,
        .shell .select2-container--default.select2-container--open .select2-selection--single { border-color: var(--oase-brand2); }
        .shell .select2-dropdown { font-size: 12.5px; border-color: var(--oase-stroke); }
    </style>

    @yield('css')
</head>

<body>
    <div class="shell">
        @include('layouts.oase.sidebar')

        <div class="main">
            @include('layouts.oase.topbar')

            <main class="content">
                @yield('content')
            </main>

            @include('layouts.oase.footer')
        </div>
    </div>

    <!-- latest jquery-->
    <script src="{{ asset('theme-viho/js/jquery-3.5.1.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- feather icon js-->
    <script src="{{ asset('theme-viho/js/icons/feather-icon/feather.min.js') }}"></script>
    <script src="{{ asset('theme-viho/js/icons/feather-icon/feather-icon.js') }}"></script>
    <!-- Bootstrap js-->
    <script src="{{ asset('theme-viho/js/bootstrap/popper.min.js') }}"></script>
    <script src="{{ asset('theme-viho/js/bootstrap/bootstrap.min.js') }}"></script>

    <script>
        document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
            document.querySelector('.shell').classList.toggle('sidebar-hidden');
        });
    </script>

    {{--
        Dipakai semua halaman OASe: oaseSelect2(root) menyalakan pencarian di
        setiap <select> dalam root (default seluruh dokumen) — aman dipanggil
        berkali-kali (destroy dulu kalau sudah pernah di-select2-kan, pola sama
        dengan evaluasi-well/mitra-assignments). oaseSelectSet(select, value)
        dipakai setiap kali kode lain mengisi .value sebuah <select> lewat JS
        (bukan lewat klik user), supaya tampilan Select2-nya ikut ter-refresh.
    --}}
    <script>
        (function ($) {
            function initSelect2($el) {
                if (!$.fn.select2) return;
                if ($el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
                $el.select2({
                    width: '100%',
                    placeholder: $el.data('placeholder') || $el.find('option[value=""]').first().text() || 'Pilih…',
                    allowClear: $el.find('option[value=""]').length > 0,
                    language: {
                        noResults: function () { return 'Tidak ditemukan'; },
                        searching: function () { return 'Mencari…'; },
                    },
                });
            }

            window.oaseSelect2 = function (root) {
                const $root = root ? $(root) : $(document);
                const $selects = root ? $root.find('select').addBack('select') : $('select');
                $selects.each(function () { initSelect2($(this)); });
            };

            window.oaseSelectSet = function (selectEl, value) {
                if (!selectEl) return;
                selectEl.value = value ?? '';
                $(selectEl).trigger('change');
            };

            $(function () { window.oaseSelect2(); });

            // Select statis di dalam panel yang baru dibuka (mis. Edit CAPA,
            // Tambah Laporan Hazard/Inspeksi) baru punya ukuran benar setelah
            // kontainernya terlihat — Bootstrap collapse event ini bubbling,
            // jadi satu listener di sini cukup buat semua halaman OASe.
            document.addEventListener('shown.bs.collapse', (e) => window.oaseSelect2(e.target));
        })(jQuery);
    </script>

    @yield('scripts')
</body>
</html>
