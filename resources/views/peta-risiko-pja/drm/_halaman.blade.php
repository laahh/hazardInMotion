{{-- Navigasi halaman. Jangan pakai $daftar->links(): template bawaannya butuh Tailwind, yang tidak dimuat di modul ini. --}}
@if ($daftar->hasPages())
  <style>
    .hal-nav { display: flex; gap: 8px 14px; flex-wrap: wrap; align-items: center; justify-content: space-between; padding: 14px 20px; font-size: 12.5px; color: #595c5e; }
    .hal-nav div { display: flex; gap: 8px; align-items: center; }
    .hal-nav a, .hal-nav .mati { padding: 8px 14px; border-radius: 999px; border: 1px solid rgba(171, 173, 175, .45); background: #fff; color: #2c2f31; font-weight: 600; text-decoration: none; white-space: nowrap; }
    .hal-nav .mati { opacity: .45; }
  </style>
  <nav class="hal-nav" aria-label="Navigasi halaman">
    <span>{{ number_format($daftar->firstItem() ?? 0, 0, ',', '.') }}–{{ number_format($daftar->lastItem() ?? 0, 0, ',', '.') }} dari {{ number_format($daftar->total(), 0, ',', '.') }}</span>
    <div>
      @if ($daftar->previousPageUrl())<a href="{{ $daftar->previousPageUrl() }}" rel="prev">‹ Sebelumnya</a>@else<span class="mati">‹ Sebelumnya</span>@endif
      <span>Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
      @if ($daftar->nextPageUrl())<a href="{{ $daftar->nextPageUrl() }}" rel="next">Berikutnya ›</a>@else<span class="mati">Berikutnya ›</span>@endif
    </div>
  </nav>
@endif
