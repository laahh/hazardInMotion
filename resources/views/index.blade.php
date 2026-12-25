@extends('layouts.master-home')

@section('title', 'Dashboard')

@section('css')
<style>
  html, body { background-color: #faf8f3 !important; }

  /* Header portal: diubah lewat CSS di sini supaya halaman lain yang memakai master-home tidak ikut berubah. */
  .top-header.mb-5 { margin-bottom: 0 !important; }
  .top-header .navbar { background: #faf8f3; border-bottom: 1px solid #e6e3da; min-height: 72px; }
  .top-header .btn-toggle img { height: 48px !important; filter: none !important; }
  .top-header .nav-right-links .nav-link { color: #2b332c; }
  .top-header .nav-right-links img[width="45"] { display: none; }
  .top-header .nav-right-links a.dropdown-toggle:has(> img)::after {
    content: 'account_circle';
    display: block !important;
    border: 0;
    margin: 0;
    font-family: 'Material Icons Outlined';
    font-size: 40px;
    line-height: 1;
    color: #2b332c;
  }
  main.container-fluid.mt-5 { margin-top: 0 !important; padding: 0 !important; }
  .main-content { padding: 72px 0 0 !important; margin: 0 !important; } /* header-nya fixed */

  .pt-shell { display: flex; flex-direction: column; min-height: calc(100vh - 72px); }
  .pt-isi { flex: 1; padding: 18px clamp(14px, 2.4vw, 44px) 24px; }

  .pt-cari { display: flex; align-items: center; flex-wrap: wrap; gap: 12px 32px; margin-bottom: 20px; }
  .pt-cari__kotak { position: relative; flex: 1; min-width: 240px; }
  .pt-cari__kotak span { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: #4b554c; font-size: 26px; }
  .pt-cari__kotak input { width: 100%; height: 52px; border-radius: 999px; border: 1px solid #d9d6cd; background: #fdfcf9; padding: 0 20px 0 60px; font-size: 16px; color: #1f2a21; }
  .pt-cari__kotak input:focus { outline: 2px solid #2f7d32; outline-offset: 1px; }
  .pt-tab { display: flex; align-items: center; }
  .pt-tab button { border: 0; background: none; padding: 4px 0; font-size: 14px; font-weight: 700; letter-spacing: .02em; color: #5f665f; text-transform: uppercase; }
  .pt-tab button.active { color: #1c5a24; }
  .pt-tab button + button { border-left: 1px solid #d3d0c7; margin-left: 18px; padding-left: 18px; }

  .pt-hero { position: relative; overflow: hidden; border-radius: 18px; background: #13401c; color: #fff; min-height: clamp(240px, 33vh, 400px); display: flex; flex-direction: column; justify-content: center; padding: 28px clamp(22px, 3.2vw, 56px); }
  .pt-hero__foto { position: absolute; top: 0; right: 0; bottom: 0; width: 72%; background-size: cover; background-position: center; }
  .pt-hero::after { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #13401c 0%, #13401c 27%, rgba(19,64,28,.85) 34%, rgba(19,64,28,.35) 46%, transparent 60%); }
  .pt-hero__teks { position: relative; z-index: 1; }
  .pt-garis { display: block; width: 72px; height: 6px; background: #6cbf2f; }
  .pt-hero__label { font-size: clamp(1.5rem, 2.4vw, 2.4rem); font-weight: 700; letter-spacing: .12em; margin-top: 18px; line-height: 1.1; }
  .pt-hero__nama { font-size: clamp(3.2rem, 6.2vw, 6rem); font-weight: 800; line-height: 1; color: #fff; margin: 0; }
  .pt-hero__tagline { font-size: clamp(1.05rem, 1.7vw, 1.65rem); font-weight: 600; margin-top: 8px; }
  .pt-hero__teks .pt-garis { height: 4px; }
  .pt-hero__strip { display: flex; flex-wrap: wrap; gap: 4px 0; font-size: clamp(.85rem, 1.1vw, 1.1rem); margin-top: 14px; }
  .pt-hero__strip span + span { border-left: 1px solid rgba(255,255,255,.55); margin-left: 12px; padding-left: 12px; }

  .pt-judul { display: flex; align-items: center; gap: 24px; margin: 24px 0 18px 16px; }
  .pt-judul .pt-garis { width: 56px; }
  .pt-judul h2 { font-size: clamp(1.4rem, 2.2vw, 2.15rem); font-weight: 800; color: #0e1f12; margin: 0; }

  .pt-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; }
  .pt-kartu { display: flex; flex-direction: column; background: #fff; border: 1px solid #e7e4db; border-radius: 14px; overflow: hidden; color: inherit; box-shadow: 0 4px 14px rgba(20, 50, 20, .06); transition: transform .2s ease, box-shadow .2s ease; }
  .pt-kartu:hover { transform: translateY(-3px); box-shadow: 0 12px 26px rgba(20, 50, 20, .14); color: inherit; }
  .pt-kartu:focus-visible { outline: 3px solid #2f7d32; outline-offset: 2px; }
  .pt-kartu img { width: 100%; aspect-ratio: 318 / 170; object-fit: cover; display: block; }
  .pt-kartu__isi { flex: 1; display: flex; align-items: center; gap: 14px; padding: 14px 14px 14px 18px; min-height: 100px; }
  .pt-kartu__ikon { font-size: 40px !important; color: #2f8a1f; flex: none; }
  .pt-kartu__teks { flex: 1; min-width: 0; border-left: 1px solid #dedbd2; padding-left: 14px; }
  .pt-kartu__teks b { display: block; font-size: 1.05rem; font-weight: 800; line-height: 1.2; color: #0e1f12; }
  .pt-kartu__teks small { display: block; font-size: .83rem; line-height: 1.3; color: #3f493f; margin-top: 3px; }
  .pt-kartu__panah { flex: none; width: 34px; height: 34px; border-radius: 50%; background: #e9f5df; color: #1c5a24; display: flex; align-items: center; justify-content: center; }
  .pt-kartu__panah span { font-size: 20px; }
  .pt-kartu:hover .pt-kartu__panah { background: #2f8a1f; color: #fff; }
  .pt-kosong { color: #5f665f; margin: 8px 16px; }

  .pt-kaki { position: relative; overflow: hidden; display: flex; align-items: center; gap: 18px; background: #f2f0e8; padding: 14px clamp(20px, 2.4vw, 44px); font-weight: 700; color: #1f2a21; min-height: 52px; }
  .pt-kaki .pt-garis { width: 40px; height: 2px; }
  .pt-kaki::after { content: ''; position: absolute; top: 0; bottom: 0; right: 0; width: 280px; background: linear-gradient(115deg, transparent 0 22%, #d5e8c6 22% 40%, #9fcf7c 40% 60%, #5d9e48 60% 100%); }

  @media (max-width: 1399px) { .pt-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  @media (max-width: 899px) { .pt-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 767px) {
    .pt-hero__foto { width: 100%; }
    .pt-hero::after { background: linear-gradient(90deg, rgba(19,64,28,.94) 0%, rgba(19,64,28,.72) 60%, rgba(19,64,28,.45) 100%); }
    .pt-judul { margin-left: 0; }
    header.top-header .navbar .navbar-menu { display: none !important; }
    header.top-header .navbar .btn-toggle { position: static !important; transform: none !important; left: auto !important; width: max-content !important; min-width: max-content !important; height: auto !important; margin: 0 !important; padding: 0 !important; justify-content: flex-start !important; }
    header.top-header .navbar .btn-toggle img { height: 38px !important; margin: 0 !important; }
    header.top-header .navbar .btn-toggle a { flex: none; width: max-content; height: auto; }
  }
  @media (max-width: 559px) { .pt-grid { grid-template-columns: 1fr; } }
</style>
@endsection

@section('content')
<div class="pt-shell">
  <div class="pt-isi">

    <div class="pt-cari">
      <div class="pt-cari__kotak">
        <span class="material-icons-outlined">search</span>
        <input type="search" id="deptSearch" placeholder="Cari departemen..." autocomplete="off" aria-label="Cari departemen">
      </div>
      <div class="pt-tab">
        <button type="button" class="active">People</button><button type="button">Planet</button><button type="button">Progress</button>
      </div>
    </div>

    @foreach ($divisions as $division)
      <div class="pt-hero">
        <div class="pt-hero__foto" style="background-image: url('{{ URL::asset($division['hero'] ?? $division['background']) }}')"></div>
        <div class="pt-hero__teks">
          <span class="pt-garis"></span>
          <div class="pt-hero__label">DIVISI</div>
          <h1 class="pt-hero__nama">{{ $division['name'] }}</h1>
          <div class="pt-hero__tagline">{{ $division['tagline'] }}</div>
          <span class="pt-garis mt-4"></span>
          <div class="pt-hero__strip">
            @foreach ($division['strip'] as $s)<span>{{ $s }}</span>@endforeach
          </div>
        </div>
      </div>

      <div class="pt-judul">
        <span class="pt-garis"></span>
        <h2>Departemen {{ $division['name'] }}</h2>
      </div>

      <div class="pt-grid">
        @foreach ($division['depts'] as $dept)
          <a href="{{ route('home.dept', $dept['key']) }}" class="pt-kartu text-decoration-none" data-dept-name="{{ strtolower($dept['name'].' '.$dept['subtitle']) }}">
            <img src="{{ URL::asset($dept['photo'] ?? $dept['image']) }}" alt="">
            <div class="pt-kartu__isi">
              <span class="material-icons-outlined pt-kartu__ikon">{{ $dept['icon'] }}</span>
              <div class="pt-kartu__teks"><b>{{ $dept['name'] }}</b><small>{{ $dept['subtitle'] }}</small></div>
              <span class="pt-kartu__panah"><span class="material-icons-outlined">arrow_forward</span></span>
            </div>
          </a>
        @endforeach
      </div>
    @endforeach
    <p class="pt-kosong" id="ptKosong" hidden>Departemen tidak ditemukan.</p>
  </div>

  <div class="pt-kaki"><span class="pt-garis"></span>Mining for a Brighter Tomorrow</div>
</div>
@endsection

@section('scripts')
<script>
  (function () {
    var kartu = document.querySelectorAll('.pt-kartu');
    document.getElementById('deptSearch').addEventListener('input', function () {
      var cari = this.value.toLowerCase().trim(), tampil = 0;
      kartu.forEach(function (k) {
        var cocok = k.dataset.deptName.indexOf(cari) !== -1;
        k.style.display = cocok ? '' : 'none';
        tampil += cocok ? 1 : 0;
      });
      document.getElementById('ptKosong').hidden = tampil > 0;
    });

    var tab = document.querySelectorAll('.pt-tab button');
    tab.forEach(function (b) {
      b.addEventListener('click', function () {
        tab.forEach(function (x) { x.classList.toggle('active', x === b); });
      });
    });
  })();
</script>
@endsection
