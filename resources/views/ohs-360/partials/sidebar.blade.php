@php
    // Satu alur enam langkah, dilihat dari empat sudut pandang.
    $sudutPandang = [
        'manajemen' => ['Manajemen', 'ri-dashboard-line'],
        'departemen' => ['Departemen', 'ri-building-2-line'],
        'intervensi' => ['Intervensi', 'ri-user-follow-line'],
        'evaluator' => ['Evaluator', 'ri-line-chart-line'],
    ];
@endphp
<aside class="sidebar">
    <button type="button" class="sidebar-close-btn" aria-label="Tutup menu"><i class="ri-close-line"></i></button>
    <a href="{{ route('ohs-360.index') }}" class="sidebar-logo gap-2" data-menu='{"sudut":"manajemen"}'>
        <img src="{{ asset('build/images/logo-removebg.png') }}" alt="" class="o-logo">
        <span class="o-merek">OHS 360</span>
    </a>
    <div class="sidebar-menu-area">
        <ul class="sidebar-menu" id="sidebar-menu">
            @foreach ($sudutPandang as $kode => [$nama, $ikon])
                <li>
                    <a href="{{ route('ohs-360.index', $kode) }}" data-menu='@json(['sudut' => $kode])'><i class="{{ $ikon }} menu-icon"></i><span>{{ $nama }}</span></a>
                </li>
            @endforeach
        </ul>
    </div>
</aside>
