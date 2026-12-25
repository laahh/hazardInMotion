@extends('dms.layouts.app')

@section('title', 'Upload Roster')

@section('css')
@include('dms.roster-master._ui-css')
<style>
  .rup-isi { padding: 20px 24px 24px; }
  .rup-label { font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; display: block; }
  .rup-bantu { font-size: 12px; color: #64748B; margin-top: 6px; display: block; }
  .rup-isi .form-control, .rup-isi .form-select { font-size: 14px; }
  .rup-baris { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 12px; }
  .rup-bulan { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
  .rup-cepat { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px; font-size: 12px; color: #64748B; }
  .rup-cepat a { padding: 4px 10px; border-radius: 999px; border: 1px solid #E2E8F0; color: #334155; font-weight: 600; }
  .rup-cepat a:hover { border-color: #C7D2FE; color: #4F46E5; }
  .rup-aksi { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-top: 20px; padding-top: 16px; border-top: 1px solid #F1F5F9; }

  /* Area file: input asli menutupi seluruh kotak, jadi klik & drag-drop tetap bawaan browser. */
  .rup-drop { position: relative; border: 1.5px dashed #CBD5E1; border-radius: 12px; background: #F8FAFC; padding: 22px 16px; text-align: center; transition: border-color .15s ease, background .15s ease; }
  .rup-drop:hover, .rup-drop.is-seret { border-color: #6366F1; background: #EEF2FF; }
  .rup-drop.is-terisi { border-style: solid; border-color: #A5B4FC; background: #F5F7FF; }
  .rup-drop input[type=file] { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
  .rup-drop__ikon { display: block; width: fit-content; margin: 0 auto; font-size: 28px; color: #6366F1; }
  .rup-drop__judul { font-size: 14px; font-weight: 600; color: #0F172A; margin-top: 4px; word-break: break-all; }
  .rup-drop__sub { font-size: 12px; color: #64748B; margin-top: 2px; }
  .rup-drop:focus-within { outline: 2px solid #6366F1; outline-offset: 2px; }

  /* Tab sumber template: per perusahaan / Tim Safety. */
  .rup-tabs { display: flex; gap: 4px; padding: 0 24px; border-bottom: 1px solid #E2E8F0; }
  .rup-tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 14px; border: 0; background: none; color: #64748B; font-weight: 600; font-size: 13px; border-bottom: 2px solid transparent; margin-bottom: -1px; cursor: pointer; }
  .rup-tab:hover { color: #0F172A; }
  .rup-tab[aria-selected="true"] { color: var(--primary-600, #487FFF); border-bottom-color: var(--primary-600, #487FFF); }
  .rup-site { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
  .rup-site span { padding: 3px 10px; border-radius: 999px; background: #F1F5F9; font-size: 12px; color: #334155; font-variant-numeric: tabular-nums; }
  .rup-format { margin-top: 16px; border: 1px solid #E2E8F0; border-radius: 10px; overflow: hidden; font-size: 12px; }
  .rup-format table { width: 100%; border-collapse: collapse; }
  .rup-format th, .rup-format td { padding: 5px 8px; border-bottom: 1px solid #F1F5F9; text-align: left; }
  .rup-format th { background: #F8FAFC; color: #64748B; font-weight: 600; }
  .rup-format td.rup-format__isi { color: #4F46E5; font-weight: 600; white-space: nowrap; }

  /* Ringkasan status: satu kartu tipis, bukan tiga kartu besar. */
  .rup-status { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-bottom: 16px; }
  .rup-status a { display: grid; grid-template-columns: 1fr auto; align-items: center; column-gap: 12px; padding: 14px 24px; border-left: 1px solid #EEF2F7; color: inherit; }
  .rup-status a:first-child { border-left: 0; }
  .rup-status a:hover { background: #FAFBFF; }
  .rup-status a.is-aktif { background: #EEF2FF; box-shadow: inset 0 -2px 0 #4F46E5; }
  .rup-status a:focus-visible { outline: 2px solid #6366F1; outline-offset: -2px; }
  .rup-status span { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #334155; }
  .rup-status i { width: 10px; height: 10px; border-radius: 3px; }
  .rup-status i.is-menunggu { background: #F59E0B; } .rup-status i.is-disetujui { background: #10B981; } .rup-status i.is-ditolak { background: #EF4444; }
  .rup-status b { grid-row: span 2; font-size: 26px; color: #0F172A; font-variant-numeric: tabular-nums; }
  .rup-status small { font-size: 12px; color: #94A3B8; }

  .rup-aksi { justify-content: flex-end; }
  .rup-aksi > span { margin-right: auto; max-width: 60ch; }
  .rup-isi > form > .rup-cepat, .rup-isi > form > .rup-format { margin-bottom: 16px; }
  .rup-kode { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; width: 100%; font-size: 12px; color: #64748B; }
  .rup-kode b { padding: 2px 8px; border-radius: 6px; background: #F1F5F9; color: #334155; font-size: 11.5px; }

  /* Tab jenis template berbentuk tombol bersegmen. */
  .rup-tabs { width: fit-content; margin: 16px 24px 0; padding: 3px; gap: 2px; border: 0; border-radius: 10px; background: #F1F5F9; }
  .rup-tab { border: 0; margin: 0; padding: 6px 14px; border-radius: 8px; }
  .rup-tab[aria-selected="true"] { background: #fff; color: #0F172A; box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }

  /* Riwayat: tabel menyatu dengan kartu. Dibatasi di halaman ini saja. */
  .rup-riwayat .rm-daftar.bordered-table, .rup-riwayat .rm-daftar.bordered-table tr > * { border-left: 0 !important; border-right: 0 !important; border-radius: 0 !important; }
  .rup-riwayat .rm-daftar.bordered-table { border: 0; }
  .rup-riwayat .rm-daftar.bordered-table tr > :first-child { padding-left: 24px !important; }
  .rup-riwayat .rm-daftar.bordered-table tr > :last-child { padding-right: 24px !important; text-align: right; }
  .rup-riwayat .rm-daftar.bordered-table tbody tr:last-child td { border-bottom: 0 !important; }
  .rup-riwayat .rm-daftar tbody tr:hover > td { background: #FAFBFF; }
  .rup-riwayat .rm-daftar .badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
  .rup-riwayat .table-responsive + div { padding: 0 24px 16px; }

  @media (max-width: 767.98px) {
    .rup-status { grid-template-columns: 1fr; }
    .rup-status a { border-left: 0; border-top: 1px solid #EEF2F7; }
    .rup-status a:first-child { border-top: 0; }
  }
  @media (max-width: 575.98px) {
    .rup-isi { padding: 16px; }
    .rup-tabs { margin: 12px 16px 0; }
    .rup-baris, .rup-bulan { grid-template-columns: 1fr; }
  }
</style>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <div>
    <h6 class="fw-semibold mb-0">Upload Roster</h6>
    <p class="text-sm text-secondary-light mb-0 mt-4">Download template, isi kode roster per tanggal, lalu upload untuk di-approve.</p>
  </div>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{{ route('dms.index') }}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>DMS
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Master Roster</li>
    <li>-</li>
    <li class="fw-medium">Upload Roster</li>
  </ul>
</div>

@php $gagalUpload = session('galat_roster') || $errors->any(); @endphp
@unless ($gagalUpload)
  @include('dms.roster-master._alert')
@endunless

{{-- Status seluruh upload; tiap angka membuka Approval dengan filter itu. --}}
<div class="rov-kartu rup-status">
  @foreach ([
      ['PENDING', 'Menunggu approval', 'menunggu', 'Perlu direview approver'],
      ['APPROVED', 'Disetujui', 'disetujui', 'Berlaku sebagai jadwal kerja'],
      ['REJECTED', 'Ditolak', 'ditolak', 'Perlu diperbaiki & upload ulang'],
  ] as [$kode, $label, $kelas, $sub])
    <a href="{{ route('dms.master-roster.upload', $status === $kode ? [] : ['status' => $kode]) }}" @class(['is-aktif' => $status === $kode]) @if ($status === $kode) aria-current="true" @endif>
      <span><i class="is-{{ $kelas }}"></i>{{ $label }}</span>
      <b>{{ number_format($ringkas[$kode] ?? 0, 0, ',', '.') }}</b>
      <small>{{ $sub }}</small>
    </a>
  @endforeach
</div>

<div class="rov-kartu rup-riwayat">
  <div class="rov-kartu__kepala">
    <div>
      <div class="rov-kartu__judul">Roster yang saya upload</div>
      <p class="rov-kartu__sub">Hanya upload atas nama <b>{{ $pemilik }}</b>, terbaru di atas. Klik angka status di atas untuk menyaring.</p>
    </div>
    <div class="d-flex flex-wrap gap-8">
      <button type="button" class="btn btn-sm btn-outline-secondary radius-8 d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#rupPanduanModal">
        <iconify-icon icon="solar:question-circle-linear"></iconify-icon>Panduan
      </button>
      <button type="button" class="btn btn-sm btn-outline-primary-600 radius-8 d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#rupTemplateModal">
        <iconify-icon icon="solar:file-download-bold"></iconify-icon>Download template
      </button>
      <button type="button" class="btn btn-sm btn-primary-600 radius-8 d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#rupUploadModal">
        <iconify-icon icon="solar:upload-bold"></iconify-icon>Upload roster
      </button>
    </div>
  </div>
  <div>
    @include('dms.roster-master._daftar', ['daftar' => $daftar, 'hapus' => true])
  </div>
</div>

@include('dms.roster-master._upload-modal')
@include('dms.roster-master._upload-panduan')
@endsection

@section('page-scripts')
<script>
// Buka lagi modal yang relevan: upload ditolak, atau kembali dari template Tim Safety.
(function () {
    'use strict';
    var id = @json($gagalUpload ? 'rupUploadModal' : ($tab === 'safety' ? 'rupTemplateModal' : null));
    if (id) { bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show(); }
})();

// Tab jenis template: Per perusahaan / Tim Safety (?tab=safety membuka Tim Safety).
(function () {
    'use strict';
    var tabs = document.querySelectorAll('[data-rup-tab]');
    var pilih = function (nama) {
        tabs.forEach(function (t) { t.setAttribute('aria-selected', t.dataset.rupTab === nama ? 'true' : 'false'); });
        document.querySelectorAll('[data-rup-panel]').forEach(function (p) { p.hidden = p.dataset.rupPanel !== nama; });
        document.querySelectorAll('[data-rup-sub]').forEach(function (p) { p.hidden = p.dataset.rupSub !== nama; });
        var u = new URL(location.href);
        if (nama === 'safety') { u.searchParams.set('tab', 'safety'); } else { u.searchParams.delete('tab'); }
        history.replaceState(null, '', u.toString());
    };
    tabs.forEach(function (t) { t.addEventListener('click', function () { pilih(t.dataset.rupTab); }); });
})();

// Template Tim Safety: cegah rentang terbalik / lebih dari 12 bulan.
(function () {
    'use strict';
    var f = document.getElementById('rmTemplateSafety');
    if (!f || !f.dari) { return; }
    f.addEventListener('submit', function (e) {
        var d = f.dari.value.split('-'), s = f.sampai.value.split('-');
        var selisih = (+s[0] - +d[0]) * 12 + (+s[1] - +d[1]);
        var maks = {{ \App\Services\Dms\Roster\DmsRosterMasterService::MAKS_BULAN }};
        var pesan = selisih < 0 ? 'Bulan akhir harus sama dengan atau sesudah bulan awal.'
            : (selisih >= maks ? 'Rentang maksimal ' + maks + ' bulan.' : '');
        var el = f.querySelector('[data-rm-galat]');
        el.textContent = pesan;
        el.hidden = pesan === '';
        if (pesan) { e.preventDefault(); }
    });
})();

// Template: pilihan site mengikuti perusahaan; cegah rentang terbalik / lebih dari 12 bulan.
(function () {
    'use strict';
    var f = document.getElementById('rmTemplate');
    if (!f) { return; }

    // Pilihan site mengikuti perusahaan terpilih (daftar site dibawa data-site).
    var pt = document.getElementById('rmPt');
    var site = document.getElementById('rmSite');
    if (pt && site) {
        var isiSite = function () {
            var opsi = pt.options[pt.selectedIndex];
            var daftar = [];
            try { daftar = JSON.parse((opsi && opsi.dataset.site) || '[]'); } catch (err) { daftar = []; }
            site.innerHTML = '<option value="">Semua site</option>';
            daftar.forEach(function (s) {
                var o = document.createElement('option');
                o.value = s.nama;
                o.textContent = (s.nama === '-' ? '(tanpa site)' : s.nama) + ' (' + Number(s.jumlah).toLocaleString('id-ID') + ')';
                site.appendChild(o);
            });
            site.disabled = pt.value === '' || daftar.length === 0;
        };
        pt.addEventListener('change', isiSite);
        isiSite();
    }
    f.addEventListener('submit', function (e) {
        var d = f.dari.value.split('-'), s = f.sampai.value.split('-');
        var selisih = (+s[0] - +d[0]) * 12 + (+s[1] - +d[1]);
        var pesan = selisih < 0 ? 'Bulan akhir harus sama dengan atau sesudah bulan awal.'
            : (selisih >= {{ \App\Services\Dms\Roster\DmsRosterMasterService::MAKS_BULAN }} ? 'Rentang maksimal {{ \App\Services\Dms\Roster\DmsRosterMasterService::MAKS_BULAN }} bulan.' : '');
        var el = f.querySelector('[data-rm-galat]');
        el.textContent = pesan;
        el.hidden = pesan === '';
        if (pesan) { e.preventDefault(); }
    });
    // Tombol "Setahun …" ikut membawa perusahaan yang sedang dipilih.
    f.querySelectorAll('[data-rm-cepat]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            var ptNilai = f.perusahaan && !f.perusahaan.disabled ? f.perusahaan.value : '';
            if (!ptNilai) { return; }
            e.preventDefault();
            var u = new URL(btn.href, location.href);
            u.searchParams.set('perusahaan', ptNilai);
            if (f.site && !f.site.disabled && f.site.value) { u.searchParams.set('site', f.site.value); }
            location.href = u.toString();
        });
    });
})();

// Upload: tampilkan nama file terpilih & kunci tombol setelah dikirim, supaya
// klik berulang tidak membuat upload ganda.
(function () {
    'use strict';
    var form = document.getElementById('rmUpload');
    if (!form) { return; }
    var drop = form.querySelector('[data-rup-drop]');
    var input = document.getElementById('rmFile');
    var nama = form.querySelector('[data-rup-nama]');
    var info = form.querySelector('[data-rup-info]');
    var infoAwal = info.textContent;

    input.addEventListener('change', function () {
        var f = input.files && input.files[0];
        drop.classList.toggle('is-terisi', !!f);
        nama.textContent = f ? f.name : 'Klik atau seret file Excel ke sini';
        info.textContent = f ? (f.size / 1024 / 1024).toFixed(2).replace('.', ',') + ' MB · klik untuk ganti file' : infoAwal;
    });
    ['dragenter', 'dragover'].forEach(function (ev) { input.addEventListener(ev, function () { drop.classList.add('is-seret'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { input.addEventListener(ev, function () { drop.classList.remove('is-seret'); }); });

    form.addEventListener('submit', function () {
        var btn = form.querySelector('[data-rup-kirim]');
        btn.disabled = true;
        btn.querySelector('span').textContent = 'Mengupload…';
    });
})();
</script>
@endsection
