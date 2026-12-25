@extends('layouts.master-home')

@section('title', ($dept['name'] ?? null) ? $dept['name'] . ' - Module' : 'Module')

@php
  // [judul, deskripsi, ikon Material, URL atau null bila modulnya belum punya halaman]
  $modul = [
      ['Hazard In Motion', 'Pemetaan dan pengawasan hazard operasional', 'pin_drop', route('maps.map')],
      ['Validasi Tbc Hazard', 'Validasi laporan temuan hazard', 'report_problem', null],
      ['Monitoring IKK', 'Pemantauan pelaksanaan dan kepatuhan IKK', 'assignment_turned_in', route('dopmikk.dopm.dashboard')],
      ['Dashboard Roster', 'Jadwal dan ketersediaan personel', 'calendar_month', route('sistem-roster.dashboard.index')],
      ['Monthly Report', 'Akses laporan bulanan', 'assessment', null],
      ['Investigasi', 'Pengelolaan data investigasi', 'search', null],
      ['Sales', 'Akses modul Sales', 'work_outline', null],
      ['Tools', 'Perangkat pendukung pekerjaan', 'build', null],
      ['Academy', 'Materi pembelajaran dan kompetensi', 'school', null],
      ['Cheating Simak K3l', 'Pemantauan kecurangan SIMAK K3L', 'gpp_maybe', null],
      ['Coverage Pengawasan Pengawas Safety', 'Cakupan pengawasan oleh pengawas safety', 'radar', null],
      ['Cuti', 'Data cuti personel', 'event_busy', null],
      ['Door To Door', 'Kegiatan kunjungan door to door', 'meeting_room', null],
      ['IKK', 'Izin Kerja Kritis', 'fact_check', null],
      ['Instalasi Cctv', 'Pemantauan instalasi CCTV', 'videocam', null],
      ['Instalasi Dms', 'Pemantauan instalasi DMS', 'sensors', null],
      ['Nilai Ca Ko', 'Rekap nilai CA KO', 'grading', null],
      ['Nilai Evaluasi K3l', 'Rekap nilai evaluasi K3L', 'leaderboard', null],
      ['Pelaksanaan Commissioning', 'Pelaksanaan commissioning', 'engineering', null],
      ['Pelaksanaan Project', 'Pelaksanaan project', 'account_tree', null],
      ['Pelaksanaan Sidak Mess', 'Pelaksanaan inspeksi mendadak mess', 'home_work', null],
      ['Pembatasan Lv', 'Pembatasan kendaraan ringan (LV)', 'directions_car', null],
      ['Pemenuhan Pengendalian Rekayasa', 'Pemenuhan pengendalian rekayasa', 'precision_manufacturing', null],
      ['Pemenuhan Regulasi', 'Pemenuhan kewajiban regulasi', 'gavel', null],
      ['Perizinan Jasa Usaha', 'Perizinan usaha jasa', 'badge', null],
      ['Road Management', 'Pengelolaan jalan tambang', 'add_road', null],
      ['Speak UP', 'Kanal penyampaian laporan dan masukan', 'campaign', null],
  ];
@endphp

@section('css')
@include('portal._header-css')
<style>
  html, body { background-color: #f4faf1 !important; }
  .top-header .navbar { background: #fff; border-bottom: 2px solid #8fd14f; }
  /* Halaman departemen memakai menu teks, ikon "tandai dibaca" tidak dipakai. */
  .top-header .nav-right-links > li:first-child { display: none; }
  main.container-fluid.mt-5 { margin-top: 0 !important; padding: 0 !important; }
  .main-content { padding: 72px 0 0 !important; margin: 0 !important; } /* header-nya fixed */

  .md-menu { display: flex; align-items: center; gap: clamp(4px, 1.6vw, 34px); overflow-x: auto; scrollbar-width: none; white-space: nowrap; padding-left: 18px; }
  .md-menu__merek { font-size: 1.1rem; font-weight: 700; color: #111; border-left: 1px solid #d5d9d2; padding-left: 22px; margin-right: clamp(0px, 4vw, 70px); }
  .md-menu a { font-weight: 600; font-size: 1rem; color: #16210f; padding: 7px 18px; border-radius: 9px; }
  .md-menu a:hover { background: #eaf6df; color: #14501c; }
  .md-menu a.active { background: #14521c; color: #fff; }

  .md-shell { display: flex; flex-direction: column; min-height: calc(100vh - 72px); }
  .md-isi { flex: 1; padding: 30px clamp(14px, 1.5vw, 28px) 0; }

  .md-hero { position: relative; overflow: hidden; border-radius: 14px; min-height: 218px; background: #15491d; color: #fff; display: flex; flex-direction: column; justify-content: center; padding: 24px clamp(20px, 3.2vw, 54px); }
  .md-hero__foto { position: absolute; top: 0; right: 0; bottom: 0; width: 52%; background-size: cover; background-position: right top; }
  .md-hero::after { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #0f3d17 0%, #1d5c24 40%, rgba(29,92,36,.85) 49%, rgba(46,120,40,.25) 57%, transparent 66%); }
  .md-hero > div:last-child { position: relative; z-index: 1; }
  .md-hero__label { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; font-size: 1.1rem; border-left: 6px solid #b6f01f; padding-left: 16px; line-height: 1.3; }
  .md-hero__label b { font-weight: 700; }
  .md-hero h1 { font-size: clamp(1.8rem, 3.2vw, 3.1rem); font-weight: 800; color: #fff; margin: 16px 0 8px; }
  .md-hero h1 span { color: #b6f01f; }
  .md-hero p { font-size: clamp(.95rem, 1.3vw, 1.25rem); margin: 0; }

  .md-bilah { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin: 38px 0 24px; padding-left: 20px; }
  .md-bilah h2 { font-size: clamp(1.5rem, 2.3vw, 2.2rem); font-weight: 800; color: #0d160a; margin: 0; border-left: 9px solid #9fe31f; border-radius: 3px; padding-left: 18px; }
  .md-cari { position: relative; width: min(100%, 580px); }
  .md-cari span { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: #6b746a; }
  .md-cari input { width: 100%; height: 46px; border-radius: 999px; border: 1px solid #cfd6cb; background: #fff; padding: 0 18px 0 56px; font-size: 1rem; color: #17210f; }
  .md-cari input:focus { outline: 2px solid #2f7d32; outline-offset: 1px; }

  .md-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
  .md-kartu { display: flex; align-items: center; gap: 20px; min-height: 114px; padding: 16px 22px; background: #fff; border: 1px solid #cfe0c4; border-radius: 14px; color: inherit; transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
  .md-kartu[hidden] { display: none; }
  a.md-kartu:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(20, 60, 20, .12); border-color: #7fbf5f; color: inherit; }
  a.md-kartu:focus-visible { outline: 3px solid #2f7d32; outline-offset: 2px; }
  .md-kartu__ikon { flex: none; width: 78px; height: 78px; border-radius: 16px; background: linear-gradient(135deg, #d9f3d3, #eafbdc); color: #14521c; display: flex; align-items: center; justify-content: center; }
  .md-kartu__ikon span { font-size: 46px !important; }
  .md-kartu__teks { flex: 1; min-width: 0; }
  .md-kartu__teks b { display: block; font-size: 1.3rem; font-weight: 800; color: #0d160a; line-height: 1.25; }
  .md-kartu__teks small { display: block; font-size: .95rem; color: #2f3a2c; margin-top: 4px; line-height: 1.35; }
  .md-kartu__panah { flex: none; color: #2f7d1f; font-size: 32px !important; }
  .md-kosong { color: #5f665f; }
  .md-halaman { display: flex; justify-content: center; gap: 8px; margin-top: 20px; }
  .md-halaman button { width: 34px; height: 34px; border-radius: 50%; border: 1px solid #cfe0c4; background: #fff; font-weight: 700; color: #14521c; }
  .md-halaman button.active { background: #14521c; border-color: #14521c; color: #fff; }

  .md-kaki { position: relative; padding: 26px clamp(20px, 3vw, 48px) 30px; font-size: 1.4rem; font-style: italic; font-weight: 500; color: #17210f; }
  .md-kaki b { color: #3f9a1f; font-weight: 800; }
  .md-kaki svg { position: absolute; left: 0; bottom: 0; width: 100%; height: 62px; pointer-events: none; }
  .md-kaki span { position: relative; }

  @media (max-width: 1199px) { .md-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .md-menu__merek { display: none; } }
  @media (max-width: 767px) {
    .md-grid { grid-template-columns: 1fr; }
    .md-hero__foto { width: 100%; }
    .md-hero::after { background: linear-gradient(90deg, rgba(15,61,23,.96) 0%, rgba(29,92,36,.85) 60%, rgba(29,92,36,.55) 100%); }
    .md-bilah { padding-left: 0; }
    .md-menu { gap: 2px; padding-left: 8px; }
    .md-menu a { padding: 6px 10px; font-size: .9rem; }
    header.top-header .navbar .navbar-menu { min-width: 0; }
  }
</style>
@endsection

@section('header-menu')
<nav class="md-menu" aria-label="Departemen">
  <span class="md-menu__merek">{{ $dept['division'] }} Portal</span>
  <a href="{{ route('index') }}">Beranda</a>
  @foreach ($menu as $m)
    <a href="{{ route('home.dept', $m['key']) }}" @if ($m['key'] === $dept['key']) class="active" aria-current="page" @endif>{{ $m['name'] }}</a>
  @endforeach
</nav>
@endsection

@section('content')
<div class="md-shell">
  <div class="md-isi">
    <div class="md-hero">
      <div class="md-hero__foto" style="background-image: url('{{ URL::asset('images/portal/modul-hero.jpg') }}')"></div>
      <div>
        <div class="md-hero__label"><b>{{ $dept['name'] }}</b><span>&bull;</span>{{ $dept['subtitle'] }}</div>
        <h1>Selamat datang di <span>Portal {{ $dept['division'] }}</span></h1>
        <p>Akses seluruh modul {{ $dept['subtitle'] }} dalam satu portal.</p>
      </div>
    </div>

    <div class="md-bilah">
      <h2>Semua Modul</h2>
      <div class="md-cari">
        <span class="material-icons-outlined">search</span>
        <input type="search" id="moduleSearch" placeholder="Cari modul..." autocomplete="off" aria-label="Cari modul">
      </div>
    </div>

    <div class="md-grid">
      @foreach ($modul as [$judul, $ket, $ikon, $url])
        <{{ $url ? 'a' : 'div' }} class="md-kartu text-decoration-none" @if ($url) href="{{ $url }}" @endif data-cari="{{ strtolower($judul.' '.$ket) }}" @if ($loop->index >= 9) hidden @endif>
          <span class="md-kartu__ikon"><span class="material-icons-outlined">{{ $ikon }}</span></span>
          <span class="md-kartu__teks"><b>{{ $judul }}</b><small>{{ $ket }}</small></span>
          <span class="material-icons-outlined md-kartu__panah">chevron_right</span>
        </{{ $url ? 'a' : 'div' }}>
      @endforeach
    </div>
    <p class="md-kosong" id="mdKosong" hidden>Modul tidak ditemukan.</p>
    <div class="md-halaman" id="mdHalaman"></div>
  </div>

  <div class="md-kaki">
    <svg viewBox="0 0 1440 62" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 40C180 20 340 62 620 50S1080 0 1440 26V62H0Z" fill="#dcefd0"/>
      <path d="M0 56C300 40 520 66 820 52S1220 22 1440 44V62H0Z" fill="#c7e6b2" opacity=".8"/>
    </svg>
    <span>Mining for a <b>Brighter Tomorrow</b></span>
  </div>
</div>
@endsection

@section('scripts')
<script>
  (function () {
    var PER_HALAMAN = 9;
    var kartu = Array.prototype.slice.call(document.querySelectorAll('.md-kartu'));
    var cari = document.getElementById('moduleSearch');
    var nav = document.getElementById('mdHalaman');
    var halaman = 0;

    function gambar() {
      var teks = cari.value.toLowerCase().trim();
      var cocok = kartu.filter(function (k) { return k.dataset.cari.indexOf(teks) !== -1; });
      var jumlah = Math.ceil(cocok.length / PER_HALAMAN);
      kartu.forEach(function (k) { k.hidden = true; });
      cocok.slice(halaman * PER_HALAMAN, (halaman + 1) * PER_HALAMAN).forEach(function (k) { k.hidden = false; });
      document.getElementById('mdKosong').hidden = cocok.length > 0;
      nav.textContent = '';
      for (var i = 0; jumlah > 1 && i < jumlah; i++) {
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = i + 1;
        b.className = i === halaman ? 'active' : '';
        b.setAttribute('aria-label', 'Halaman ' + (i + 1));
        b.dataset.halaman = i;
        nav.appendChild(b);
      }
    }

    nav.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (b) { halaman = Number(b.dataset.halaman); gambar(); }
    });
    cari.addEventListener('input', function () { halaman = 0; gambar(); });
    gambar();
  })();
</script>
@endsection
