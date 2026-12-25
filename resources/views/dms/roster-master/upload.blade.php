@extends('dms.layouts.app')

@section('title', 'Upload Roster')

@section('css')
@include('dms.roster-master._ui-css')
<style>
  .rup-langkah { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
  .rup-langkah > * { min-width: 0; }
  .rup-isi { padding: 20px 24px 24px; }
  .rup-nomor { width: 28px; height: 28px; border-radius: 8px; display: inline-grid; place-items: center; font-size: 13px; font-weight: 700; background: #EEF2FF; color: #4F46E5; flex: none; }
  .rup-kepala { display: flex; gap: 12px; align-items: flex-start; }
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
  .rup-status a:focus-visible { outline: 2px solid #6366F1; outline-offset: -2px; }
  .rup-status span { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #334155; }
  .rup-status i { width: 10px; height: 10px; border-radius: 3px; }
  .rup-status i.is-menunggu { background: #F59E0B; } .rup-status i.is-disetujui { background: #10B981; } .rup-status i.is-ditolak { background: #EF4444; }
  .rup-status b { grid-row: span 2; font-size: 26px; color: #0F172A; font-variant-numeric: tabular-nums; }
  .rup-status small { font-size: 12px; color: #94A3B8; }

  /* Kedua langkah sama tinggi, tombol menempel di bawah & sejajar. */
  .rup-langkah > .rov-kartu { display: flex; flex-direction: column; }
  .rup-isi:not([hidden]), .rup-isi > form { display: flex; flex-direction: column; flex: 1; }
  .rup-aksi { margin-top: auto; justify-content: flex-end; }
  .rup-aksi > span { margin-right: auto; max-width: 60ch; }
  .rup-isi > form > .rup-cepat, .rup-isi > form > .rup-format { margin-bottom: 16px; }
  .rup-kode { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; width: 100%; font-size: 12px; color: #64748B; }
  .rup-kode b { padding: 2px 8px; border-radius: 6px; background: #F1F5F9; color: #334155; font-size: 11.5px; }

  /* Tab jenis template berbentuk tombol bersegmen. */
  .rup-tabs { align-self: flex-start; margin: 16px 24px 0; padding: 3px; gap: 2px; border: 0; border-radius: 10px; background: #F1F5F9; }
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

  @media (max-width: 991.98px) { .rup-langkah { grid-template-columns: 1fr; } }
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

@include('dms.roster-master._alert')

{{-- Status seluruh upload; tiap angka membuka Approval dengan filter itu. --}}
<div class="rov-kartu rup-status">
  @foreach ([
      ['PENDING', 'Menunggu approval', 'menunggu', 'Perlu direview approver'],
      ['APPROVED', 'Disetujui', 'disetujui', 'Berlaku sebagai jadwal kerja'],
      ['REJECTED', 'Ditolak', 'ditolak', 'Perlu diperbaiki & upload ulang'],
  ] as [$kode, $label, $kelas, $sub])
    <a href="{{ route('dms.master-roster.approval', ['status' => $kode]) }}">
      <span><i class="is-{{ $kelas }}"></i>{{ $label }}</span>
      <b>{{ number_format($ringkas[$kode] ?? 0, 0, ',', '.') }}</b>
      <small>{{ $sub }}</small>
    </a>
  @endforeach
</div>

<div class="rup-langkah">
  {{-- Langkah 1: template (maks 12 bulan dalam satu sheet). --}}
  <div class="rov-kartu">
    <div class="rov-kartu__kepala">
      <div class="rup-kepala">
        <span class="rup-nomor">1</span>
        <div>
          <div class="rov-kartu__judul">Download template</div>
          <p class="rov-kartu__sub" data-rup-sub="perusahaan" @if ($tab !== 'perusahaan') hidden @endif>Pilih perusahaan → SID, nama, jabatan &amp; site karyawan aktif langsung terisi.</p>
          <p class="rov-kartu__sub" data-rup-sub="safety" @if ($tab !== 'safety') hidden @endif>Personil Safety Operations terisi otomatis di sheet Roster; lokasi tugas &amp; yang dicek per tanggal (boleh beberapa, dipisah koma).</p>
        </div>
      </div>
    </div>
    <div class="rup-tabs" role="tablist" aria-label="Jenis template">
      <button type="button" class="rup-tab" role="tab" id="rupTabPerusahaan" aria-controls="rupPanelPerusahaan" aria-selected="{{ $tab === 'perusahaan' ? 'true' : 'false' }}" data-rup-tab="perusahaan">
        <iconify-icon icon="solar:buildings-2-bold"></iconify-icon>Per perusahaan
      </button>
      <button type="button" class="rup-tab" role="tab" id="rupTabSafety" aria-controls="rupPanelSafety" aria-selected="{{ $tab === 'safety' ? 'true' : 'false' }}" data-rup-tab="safety">
        <iconify-icon icon="solar:shield-user-bold"></iconify-icon>Tim Safety
      </button>
    </div>
    <div class="rup-isi" role="tabpanel" id="rupPanelPerusahaan" aria-labelledby="rupTabPerusahaan" data-rup-panel="perusahaan" @if ($tab !== 'perusahaan') hidden @endif>
      <form action="{{ route('dms.master-roster.template', absolute: false) }}" method="GET" id="rmTemplate">
        <div class="mb-16">
          @if ($perusahaan === null)
            <label for="rmPt" class="rup-label">Perusahaan</label>
            <select id="rmPt" name="perusahaan" class="form-select" disabled>
              <option>Daftar perusahaan belum tersedia</option>
            </select>
            <span class="rup-bantu text-danger-600">
              Daftar perusahaan gagal diambil dari bep_vw_safety_karyawan_aktif{{ $perusahaanGalat ? ': '.\Illuminate\Support\Str::limit($perusahaanGalat, 160) : '.' }}
              <a href="{{ route('dms.master-roster.upload', ['segarkan_pt' => 1]) }}" class="fw-semibold text-primary-600 ms-4">Coba ambil lagi</a>
            </span>
            <span class="rup-bantu">Template tanpa perusahaan tetap bisa didownload.</span>
          @else
            <div class="rup-baris">
              <div>
                <label for="rmPt" class="rup-label">Perusahaan</label>
                <select id="rmPt" name="perusahaan" class="form-select">
                  <option value="">— Tanpa perusahaan (template kosong + contoh) —</option>
                  @foreach ($perusahaan as $p)
                    <option value="{{ $p['nama'] }}" data-site='@json($p['site'] ?? [])'>{{ $p['nama'] }} ({{ number_format($p['jumlah'], 0, ',', '.') }} karyawan)</option>
                  @endforeach
                </select>
              </div>
              <div>
                <label for="rmSite" class="rup-label">Site</label>
                <select id="rmSite" name="site" class="form-select" disabled>
                  <option value="">Semua site</option>
                </select>
              </div>
            </div>
          @endif
        </div>

        <div class="rup-bulan">
          <div>
            <label for="rmDari" class="rup-label">Dari bulan</label>
            <input type="month" id="rmDari" name="dari" value="{{ $bulanTemplate }}" class="form-control" required>
          </div>
          <div>
            <label for="rmSampai" class="rup-label">Sampai bulan</label>
            <input type="month" id="rmSampai" name="sampai" value="{{ $bulanTemplate }}" class="form-control" required>
          </div>
        </div>
        <div class="rup-cepat">
          <span>Cepat:</span>
          @foreach ([$tahunTemplate - 1, $tahunTemplate] as $th)
            <a href="{{ route('dms.master-roster.template', ['dari' => $th.'-01', 'sampai' => $th.'-12']) }}" data-rm-cepat>Setahun {{ $th }}</a>
          @endforeach
          <span>· maks {{ \App\Services\Dms\Roster\DmsRosterMasterService::MAKS_BULAN }} bulan per file</span>
        </div>
        <span class="rup-bantu text-danger-600" data-rm-galat hidden></span>

        <div class="rup-aksi">
          <div class="rup-kode" aria-label="Kode roster yang diisi per tanggal">
            <span>Kode per tanggal</span>
            @foreach (['D1–D13', 'N1–N7', 'OFF', 'CT', 'S', 'I'] as $kode)<b>{{ $kode }}</b>@endforeach
            <b title="Kegiatan on-site seperti training atau meeting site">KG</b>
            <span>KG = kegiatan on-site (training, meeting site)</span>
          </div>
          <button type="submit" class="btn btn-outline-primary-600 radius-8 d-inline-flex align-items-center gap-2">
            <iconify-icon icon="solar:file-download-bold"></iconify-icon>Download template
          </button>
        </div>
      </form>
    </div>

    {{-- Tab Tim Safety: personil dari file JSON personil OHS (config dms_roster.tim_safety). --}}
    <div class="rup-isi" role="tabpanel" id="rupPanelSafety" aria-labelledby="rupTabSafety" data-rup-panel="safety" @if ($tab !== 'safety') hidden @endif>
      <form action="{{ route('dms.master-roster.template-safety', absolute: false) }}" method="GET" id="rmTemplateSafety">
        @if ($timSafetySite === null)
          <span class="rup-bantu text-danger-600 mt-0">Personil Tim Safety belum bisa dibaca: {{ $timSafetyGalat }}</span>
        @else
          <div class="mb-16">
            <label for="rmSafetySite" class="rup-label">Site</label>
            <select id="rmSafetySite" name="site" class="form-select">
              <option value="">Semua site ({{ number_format(array_sum($timSafetySite), 0, ',', '.') }} personil)</option>
              @foreach ($timSafetySite as $nama => $jumlah)
                <option value="{{ $nama }}">{{ $nama }} ({{ number_format($jumlah, 0, ',', '.') }})</option>
              @endforeach
            </select>
            <div class="rup-site" aria-label="Personil per site">
              @foreach ($timSafetySite as $nama => $jumlah)
                <span>{{ $nama }} · {{ $jumlah }}</span>
              @endforeach
            </div>
          </div>

          <div class="rup-bulan">
            <div>
              <label for="rmSafetyDari" class="rup-label">Dari bulan</label>
              <input type="month" id="rmSafetyDari" name="dari" value="{{ $bulanTemplate }}" class="form-control" required>
            </div>
            <div>
              <label for="rmSafetySampai" class="rup-label">Sampai bulan</label>
              <input type="month" id="rmSafetySampai" name="sampai" value="{{ $bulanTemplate }}" class="form-control" required>
            </div>
          </div>
          <span class="rup-bantu text-danger-600" data-rm-galat hidden></span>

          <div class="rup-format" aria-label="Contoh isi Excel Tim Safety">
            <table>
              <thead><tr><th>Isi</th><th>01</th><th>02</th><th>03</th></tr></thead>
              <tbody>
                <tr><td class="rup-format__isi">Shift</td><td>D1</td><td>D2</td><td>OFF</td></tr>
                <tr><td class="rup-format__isi">Lokasi</td><td>Disposal, BMO 1</td><td>Jalan hauling</td><td></td></tr>
                <tr><td class="rup-format__isi">Yang dicek</td><td>Pemeriksaan APD, Housekeeping</td><td>Rambu &amp; tanggul</td><td></td></tr>
              </tbody>
            </table>
          </div>

          <div class="rup-aksi">
            <span class="text-xs text-secondary-light">
              @if (\App\Services\Dms\Roster\DmsRosterTimSafetyTemplate::adaMakro())
                File <b>.xlsm</b>: pilih beberapa lokasi dari dropdown di sel yang sama → otomatis jadi <b>Disposal, BMO 1</b>. Saat dibuka klik <i>Enable Content</i>; bila diblokir: klik kanan file → Properties → <i>Unblock</i>.
              @else
                Beberapa lokasi sehari: ketik di sel yang sama dipisah koma, mis. <b>Disposal, BMO 1</b>.
              @endif
            </span>
            <button type="submit" class="btn btn-outline-primary-600 radius-8 d-inline-flex align-items-center gap-2">
              <iconify-icon icon="solar:file-download-bold"></iconify-icon>Download template Tim Safety
            </button>
          </div>
        @endif
      </form>
    </div>
  </div>

  {{-- Langkah 2: upload. --}}
  <div class="rov-kartu">
    <div class="rov-kartu__kepala">
      <div class="rup-kepala">
        <span class="rup-nomor">2</span>
        <div>
          <div class="rov-kartu__judul">Upload roster</div>
          <p class="rov-kartu__sub">Satu baris per karyawan, satu kolom per tanggal. Setelah upload, roster menunggu approval.</p>
        </div>
      </div>
    </div>
    <div class="rup-isi">
      <form action="{{ route('dms.master-roster.store', absolute: false) }}" method="POST" enctype="multipart/form-data" id="rmUpload">
        @csrf
        <div class="mb-16">
          <label for="rmJudul" class="rup-label">Judul roster <span class="text-danger-600">*</span></label>
          <input type="text" id="rmJudul" name="judul" value="{{ old('judul') }}" class="form-control" maxlength="150" required
                 placeholder="mis. Roster PAMA BMO 2 — November 2026">
        </div>
        <div class="mb-16">
          <span class="rup-label">File Excel <span class="text-danger-600">*</span></span>
          <div class="rup-drop" data-rup-drop>
            <input type="file" id="rmFile" name="file" accept=".xlsx,.xlsm,.xls" required aria-label="File Excel roster">
            <iconify-icon icon="solar:file-text-bold-duotone" class="rup-drop__ikon"></iconify-icon>
            <div class="rup-drop__judul" data-rup-nama>Klik atau seret file Excel ke sini</div>
            <div class="rup-drop__sub" data-rup-info>.xlsx / .xlsm / .xls · maks 10 MB · maks 1 tahun (366 hari) per file</div>
          </div>
        </div>
        <div>
          <label for="rmCatatan" class="rup-label">Catatan untuk approver <span class="fw-normal text-secondary-light">(opsional)</span></label>
          <textarea id="rmCatatan" name="catatan" rows="2" class="form-control" maxlength="1000"
                    placeholder="mis. roster site BMO 2 untuk November">{{ old('catatan') }}</textarea>
        </div>
        <div class="rup-aksi">
          <span class="text-xs text-secondary-light">Di-approve oleh user yang di-assign ke perusahaan ini.</span>
          <button type="submit" class="btn btn-primary-600 radius-8 d-inline-flex align-items-center gap-2" data-rup-kirim>
            <iconify-icon icon="solar:upload-bold"></iconify-icon><span>Upload roster</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="rov-kartu rup-riwayat">
  <div class="rov-kartu__kepala">
    <div>
      <div class="rov-kartu__judul">Riwayat upload</div>
      <p class="rov-kartu__sub">Upload terbaru di atas. Klik <b>Review</b> / <b>Lihat</b> untuk membuka jadwalnya.</p>
    </div>
  </div>
  <div>
    @include('dms.roster-master._daftar', ['daftar' => $daftar, 'hapus' => true])
  </div>
</div>
@endsection

@section('page-scripts')
<script>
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
