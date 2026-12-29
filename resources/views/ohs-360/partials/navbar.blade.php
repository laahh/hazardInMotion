@php
    // Satu alur enam langkah, dilihat dari empat sudut pandang.
    $sudutPandang = ['manajemen' => 'Manajemen', 'departemen' => 'Departemen', 'intervensi' => 'Intervensi', 'evaluator' => 'Evaluator'];
@endphp
<div class="navbar-header o-bilah">
    <a href="{{ route('ohs-360.index') }}" class="o-merek" data-menu='{"sudut":"manajemen"}'>
        <img src="{{ asset('build/images/logo-removebg.png') }}" alt="Berau Coal" class="o-logo">
        <span>OHS 360</span>
    </a>
    <nav class="o-menu" id="menu-sudut" aria-label="Sudut pandang">
        @foreach ($sudutPandang as $kode => $nama)
            <a href="{{ route('ohs-360.index', $kode) }}" data-menu='@json(['sudut' => $kode])'>{{ $nama }}</a>
        @endforeach
    </nav>
    <div class="o-bilah-kanan">
        <div class="navbar-search" id="cari">
            <input type="text" id="cari-apa" placeholder="Cari indikator, site, departemen" autocomplete="off" aria-label="Cari indikator, site, atau departemen">
            <i class="ri-search-line icon"></i>
            <div class="o-hasil-cari shadow radius-8" id="cari-hasil" hidden></div>
        </div>
        <span class="o-contoh">Data contoh</span>
        <button type="button" data-theme-toggle class="w-40-px h-40-px bg-neutral-200 rounded-circle d-flex justify-content-center align-items-center"></button>
        <span class="o-pengguna">{{ auth()->user()?->name }}</span>
    </div>
</div>
