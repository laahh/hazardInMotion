<div class="navbar-header">
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-4">
            <button type="button" class="sidebar-toggle" aria-label="Lipat menu"><i class="ri-menu-line icon"></i></button>
            <button type="button" class="sidebar-mobile-toggle" aria-label="Buka menu"><i class="ri-menu-line icon"></i></button>
            <div class="navbar-search" id="cari">
                <input type="text" id="cari-apa" placeholder="Cari indikator, site, atau departemen" autocomplete="off" aria-label="Cari indikator, site, atau departemen">
                <i class="ri-search-line icon"></i>
                <div class="o-hasil-cari shadow radius-8" id="cari-hasil" hidden></div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="o-lencana o-perhatian">Data contoh</span>
            <button type="button" data-theme-toggle class="w-40-px h-40-px bg-neutral-200 rounded-circle d-flex justify-content-center align-items-center"></button>
            <span class="d-none d-md-inline text-sm fw-medium text-primary-light">{{ auth()->user()?->name }}</span>
        </div>
    </div>
</div>
