@extends('peta-risiko-pja._layout-drm')

@section('title', 'Status Relevansi · Peta Risiko PJA')

@section('hero')
  <p class="pr-kicker"><span>Dashboard</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span>Peta Risiko PJA</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span class="tp-kini">Status Relevansi</span></p>
  <h1 class="pr-title">Status relevansi Aktivitas &amp; Bahaya-risiko</h1>
  <p class="pr-sub">Site · Perusahaan · Aktivitas · Subaktivitas · Bahaya-risiko, dengan tiga status: relevansi Aktivitas, relevansi Bahaya-risiko per Aktivitas, dan status Aktivitas harian (kini jadwal rentang tanggal). Ubah lewat dropdown di tiap baris, atau borongan lewat Excel (Unduh → edit → Unggah → Ajukan) — perubahan TIDAK langsung tersimpan, melainkan menunggu disetujui admin.</p>
@endsection

@section('content')
<style>
  .sr-banner { display: flex; gap: 12px; align-items: flex-start; padding: 14px 18px; border-radius: 14px; margin-bottom: 16px; font-size: 13.5px; line-height: 1.5; }
  .sr-banner.warn { background: #fff7e6; color: #8a5300; border: 1px solid rgba(217, 119, 6, .25); }
  .sr-banner.ok { background: #e9f7ee; color: #146c34; border: 1px solid rgba(22, 163, 74, .25); }
  .sr-banner.err { background: #fdecef; color: #9b1c31; border: 1px solid rgba(200, 16, 46, .25); }
  .sr-banner.info { background: #eef1fd; color: #28347a; border: 1px solid rgba(57, 82, 188, .25); }
  .sr-banner code { background: rgba(0, 0, 0, .06); padding: 1px 6px; border-radius: 6px; }
  .sr-bar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 14px 20px; border-bottom: 1px solid rgba(171, 173, 175, .2); }
  .sr-bar input[type=search] { flex: 1 1 240px; max-width: 360px; padding: 9px 14px; border-radius: 999px; border: 1px solid rgba(171, 173, 175, .45); background: #f8fafc; font-size: 13.5px; }
  .sr-bar select { padding: 8px 12px; border-radius: 999px; border: 1px solid rgba(171, 173, 175, .45); background: #fff; font-size: 13px; }
  .sr-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 999px; border: 0; background: #3952bc; color: #fff; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; }
  .sr-btn.sek { background: #fff; color: #2c2f31; border: 1px solid rgba(171, 173, 175, .45); }
  .sr-unggah { display: inline-flex; align-items: center; gap: 6px; }
  .sr-unggah input[type=file] { font-size: 12.5px; max-width: 220px; }
  .sr-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
  .sr-tbl th { text-align: left; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #595c5e; padding: 10px 12px; border-bottom: 1px solid rgba(171, 173, 175, .3); background: #f8fafc; }
  .sr-tbl td { vertical-align: top; padding: 10px 12px; border-bottom: 1px solid rgba(171, 173, 175, .18); }
  .sr-sel { padding: 4px 24px 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; border: 1px solid transparent; cursor: pointer; appearance: none; background-repeat: no-repeat; background-position: right 6px center; background-size: 14px; }
  .sr-sel.relevan { background-color: #e9f7ee; color: #146c34; }
  .sr-sel.tidak_relevan { background-color: #fdecef; color: #9b1c31; }
  .sr-sel:disabled { opacity: .55; cursor: wait; }
  .sr-sel.sr-saved { box-shadow: 0 0 0 2px #1a7f37; transition: box-shadow .2s ease; }
  .sr-sel.sr-gagal { box-shadow: 0 0 0 2px #b42318; transition: box-shadow .2s ease; }
  .sr-menunggu { display: inline-block; margin-top: 4px; padding: 2px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 700; background: #fff7e6; color: #8a5300; white-space: nowrap; }
  .sr-jadwal-link { display: block; margin-top: 4px; font-size: 11px; font-weight: 600; color: #3952bc; text-decoration: none; white-space: nowrap; background: none; border: 0; padding: 0; cursor: pointer; font-family: inherit; }
  .sr-jadwal-link:hover { text-decoration: underline; }
  .sr-luar { display: inline-block; margin-top: 4px; padding: 2px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 700; background: #fdecef; color: #9b1c31; white-space: nowrap; }
  .sr-scroll { overflow-x: auto; }
  .sr-prompt { padding: 48px 24px; text-align: center; color: #595c5e; }
  .sr-prompt .material-symbols-outlined { font-size: 34px; color: #9ca3af; }
  /* Daftar bahaya-risiko per kelompok (Site · Perusahaan · Aktivitas) — koreksi 1 Des 2026: status relevansi
     Aktivitas & status harian cukup sekali per kelompok, bukan diulang di tiap baris bahaya-risiko. */
  .sr-expand summary { cursor: pointer; font-size: 12.5px; font-weight: 700; color: #3952bc; list-style: none; white-space: nowrap; }
  .sr-expand summary::-webkit-details-marker { display: none; }
  .sr-expand summary::before { content: '▸'; display: inline-block; margin-right: 4px; transition: transform .15s; }
  .sr-expand[open] summary::before { transform: rotate(90deg); }
  .sr-bahaya-item { display: flex; gap: 10px; align-items: flex-start; justify-content: space-between; padding: 8px 0; border-top: 1px solid rgba(171, 173, 175, .18); }
  .sr-bahaya-item:first-of-type { border-top: none; margin-top: 8px; }
  .sr-bahaya-item .sr-bahaya-teks { flex: 1; min-width: 0; }
  .sr-bahaya-item .sr-bahaya-teks small { display: block; color: #8a8d90; font-size: 11.5px; }
  .sr-bahaya-item .sr-sel { flex: none; }
  .sr-modal-overlay { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, .45); z-index: 1000; align-items: center; justify-content: center; padding: 20px; }
  .sr-modal-overlay.terbuka { display: flex; }
  .sr-modal { background: #fff; border-radius: 16px; width: 100%; max-width: 440px; padding: 22px 24px; box-shadow: 0 20px 60px rgba(15, 23, 42, .25); }
  .sr-modal h2 { margin: 0 0 4px; font-size: 18px; font-weight: 800; }
  .sr-modal p { margin: 0 0 16px; font-size: 13px; color: #595c5e; }
  .sr-modal-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: 10px; margin-bottom: 16px; }
  .sr-modal-info span { display: block; font-size: 10.5px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #8a8d90; }
  .sr-modal-info b { display: block; font-size: 13px; font-weight: 600; color: #2c2f31; margin-top: 2px; word-break: break-word; }
  .sr-modal-field { margin-bottom: 14px; }
  .sr-modal-field label { display: block; font-size: 12.5px; font-weight: 600; color: #2c2f31; margin-bottom: 4px; }
  .sr-modal-field select, .sr-modal-field input { width: 100%; padding: 9px 12px; border-radius: 10px; border: 1px solid rgba(171, 173, 175, .45); font-size: 13.5px; box-sizing: border-box; }
  .sr-modal-aksi { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
  .sr-modal-galat { display: none; padding: 10px 14px; border-radius: 10px; background: #fdecef; color: #9b1c31; font-size: 13px; margin-top: 12px; }
</style>

@if (session('pesan'))
  <div class="sr-banner ok"><span class="material-symbols-outlined">check_circle</span><div>{{ session('pesan') }}</div></div>
@endif
<div class="sr-banner ok" id="sr-banner-diajukan" style="display:none"><span class="material-symbols-outlined">check_circle</span><div>Pengajuan jadwal berhasil dikirim, menunggu persetujuan.</div></div>
@if ($errors->any())
  <div class="sr-banner err"><span class="material-symbols-outlined">error</span><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>
@endif

@if (! $siap)
  <div class="sr-banner warn"><span class="material-symbols-outlined">database</span><div>Master database belum siap. Isi dulu tabel master (<code>php artisan peta-risiko:master-db --isi</code>) sebelum memakai halaman ini.</div></div>
@else
  <div class="sr-banner info"><span class="material-symbols-outlined">history</span><div>Perubahan tidak langsung tersimpan — setiap pengajuan menunggu persetujuan admin (lihat tombol <b>Daftar Pengajuan</b> di bawah). Riwayat perubahan yang sudah disetujui tetap bisa dilihat di <a href="{{ route('peta-risiko-pja.master.log') }}"><b>Riwayat Perubahan Master</b></a> (filter kolom Tabel: <code>drm_status_relevansi_aktivitas</code>, <code>drm_status_relevansi_bahaya</code>).</div></div>

  @if ($terlaluBanyak)
    <div class="sr-banner warn"><span class="material-symbols-outlined">warning</span><div>Hasil filter ini {{ number_format($jumlahBaris, 0, ',', '.') }} baris bahaya-risiko, melebihi batas unduhan Excel ({{ number_format(\App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel::MAKS_BARIS, 0, ',', '.') }}). Tabel di bawah tetap tampil terkelompok, tapi persempit filter dulu sebelum mengunduh Excel.</div></div>
  @endif

  <div class="pr-card" style="padding:0">
    <form class="sr-bar" method="get">
      <input type="search" id="sr-cari" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari aktivitas, sub aktivitas, atau bahaya…" aria-label="Cari">
      <select name="kb" aria-label="Risiko awal">
        <option value="">Semua risiko</option>
        @foreach (['Significant', 'High', 'Medium', 'Low'] as $lv)
          <option value="{{ $lv }}" @selected(($filter['kb'] ?? '') === $lv)>{{ $lv }}</option>
        @endforeach
      </select>
      <select name="site" aria-label="Site">
        <option value="">Semua site</option>
        @foreach ($site as $st)
          <option value="{{ $st }}" @selected(($filter['site'] ?? '') === $st)>{{ $st }}</option>
        @endforeach
      </select>
      <select name="pja" aria-label="Perusahaan" style="max-width:220px">
        <option value="">Semua perusahaan</option>
        @foreach ($perusahaan as $p)
          <option value="{{ $p }}" @selected(($filter['pja'] ?? '') === $p)>{{ $p }}</option>
        @endforeach
      </select>
      <select id="sr-filter-status" aria-label="Filter status" title="Saring tabel di bawah (tanpa reload) berdasarkan status yang sedang tersimpan">
        <option value="semua">Semua status</option>
        <option value="tidak_relevan">Hanya Tidak Relevan</option>
      </select>
      <button class="sr-btn sek" type="submit">Terapkan filter</button>
      @if (array_filter($filter))
        <a class="sr-btn sek" href="{{ route('peta-risiko-pja.master.relevansi.index') }}">Reset</a>
      @endif
      @if (($filter['site'] ?? '') !== '')
        <a class="sr-btn sek" href="{{ route('peta-risiko-pja.master.relevansi.unduh', $filter) }}" title="Unduh baris yang sedang tersaring sebagai Excel"><span class="material-symbols-outlined" style="font-size:18px">download</span> Unduh Excel</a>
      @endif
      <a class="sr-btn sek" href="{{ route('peta-risiko-pja.master.relevansi.luar.index') }}" style="margin-left:auto" title="Aktivitas yang ditambahkan perusahaan di luar daftar, termasuk yang belum ada di HIRA"><span class="material-symbols-outlined" style="font-size:18px">playlist_add</span> Di luar daftar ({{ number_format($jumlahLuar, 0, ',', '.') }})</a>
      <a class="sr-btn sek" href="{{ route('peta-risiko-pja.master.relevansi.pengajuan.index') }}" title="Lihat status pengajuan: menunggu, disetujui, atau ditolak"><span class="material-symbols-outlined" style="font-size:18px">fact_check</span> Daftar Pengajuan</a>
    </form>
    @if ($bolehUbah)
      <form class="sr-bar" method="post" action="{{ route('peta-risiko-pja.master.relevansi.unggah') }}" enctype="multipart/form-data">
        @csrf
        <span class="sr-unggah">
          <input type="file" name="berkas" accept=".xlsx" required aria-label="Berkas Excel hasil unduhan yang sudah diedit">
          <button class="sr-btn" type="submit"><span class="material-symbols-outlined" style="font-size:18px">upload</span> Unggah Excel</button>
        </span>
        <span class="pr-meta">Aktivitas belum ada di daftar? Tambahkan di baris paling bawah sheet Status Relevansi dan kosongkan ID barisnya.</span>
      </form>
    @else
      <p class="pr-meta" style="padding:0 20px 14px">Anda hanya bisa melihat; hubungi admin untuk menjadi editor master.</p>
    @endif

    @if (($filter['site'] ?? '') === '')
      <div class="sr-prompt"><span class="material-symbols-outlined">filter_alt</span><p>Pilih <b>Site</b> dulu di atas untuk menampilkan baris (tanpa itu jumlah barisnya bisa puluhan ribu — site × perusahaan × bahaya-risiko — dan berat dimuat).</p></div>
    @else
      @php
        $B = \App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel::STATUS_BALIK;
        $selStatus = function (string $field, string $nilai, array $data) use ($B, $bolehUbah) {
          if (! $bolehUbah) {
            return '<span class="sr-sel '.$nilai.'" style="display:inline-block">'.e($B[$field][$nilai]).'</span>';
          }
          $attr = collect($data)->map(fn ($v, $k) => 'data-'.$k.'="'.e($v).'"')->implode(' ');
          return '<select class="sr-sel '.$nilai.'" data-field="'.$field.'" '.$attr.'>'
            .'<option value="relevan" '.($nilai === 'relevan' ? 'selected' : '').'>'.e($B[$field]['relevan']).'</option>'
            .'<option value="tidak_relevan" '.($nilai === 'tidak_relevan' ? 'selected' : '').'>'.e($B[$field]['tidak_relevan']).'</option></select>';
        };
      @endphp
      <div class="sr-scroll">
        <table class="sr-tbl" id="sr-tabel" style="width:100%">
          <thead><tr>
            <th>Site</th><th>Perusahaan</th><th>Aktivitas</th>
            <th>Status relevansi Aktivitas</th><th>Status aktivitas (daily)</th><th>Bahaya-risiko</th>
          </tr></thead>
          <tbody>
            @forelse ($kelompok as $g)
              @php $riWakil = $g['bahaya'][0]['ri'] ?? 0; @endphp
              <tr>
                <td>{{ $g['site'] }}</td>
                <td>{{ $g['perusahaan'] }}</td>
                <td>{{ $g['aktivitas'] }}@if ($labelLuar = $hanyaManual[\App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiLuar::norm($g['aktivitas'])] ?? null)<br><span class="sr-luar" title="Aktivitas ini masuk master lewat Input Manual">{{ $labelLuar }}</span>@endif</td>
                <td>
                  {!! $selStatus('status_aktivitas', $g['status_aktivitas'], ['ri' => $riWakil, 'site' => $g['site'], 'perusahaan' => $g['perusahaan'], 'aktivitas' => $g['aktivitas']]) !!}
                  <span class="sr-menunggu" style="display:none"></span>
                </td>
                <td>
                  <span class="sr-sel {{ $g['status_harian'] }}" style="display:inline-block">{{ $g['status_harian'] === 'relevan' ? 'Aktif' : 'Non Aktif' }}</span>
                  @if ($bolehUbah)
                    <button type="button" class="sr-jadwal-link" data-site="{{ $g['site'] }}" data-perusahaan="{{ $g['perusahaan'] }}" data-aktivitas="{{ $g['aktivitas'] }}">+ Jadwal</button>
                  @endif
                </td>
                <td>
                  <details class="sr-expand">
                    <summary>{{ count($g['bahaya']) }} bahaya-risiko</summary>
                    <div class="sr-bahaya-list">
                      @foreach ($g['bahaya'] as $b)
                        <div class="sr-bahaya-item">
                          <div class="sr-bahaya-teks">{{ $b['bahaya'] ?: '(tanpa teks bahaya)' }}@if ($b['sub'])<small>{{ $b['sub'] }}</small>@endif</div>
                          <span>
                            {!! $selStatus('status_bahaya', $b['status_bahaya'], ['ri' => $b['ri'], 'site' => $g['site'], 'perusahaan' => $g['perusahaan'], 'aktivitas' => $g['aktivitas']]) !!}
                            <span class="sr-menunggu" style="display:none"></span>
                          </span>
                        </div>
                      @endforeach
                    </div>
                  </details>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="pr-empty">Tidak ada baris untuk filter ini (butuh Site + Perusahaan terisi — baris HIRA tanpa grup lokasi/PJA tidak tampil di sini).</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif
  </div>

  <div class="sr-modal-overlay" id="sr-modal-jadwal">
    <div class="sr-modal" role="dialog" aria-modal="true" aria-labelledby="sr-modal-judul">
      <h2 id="sr-modal-judul">Ajukan jadwal Aktivitas</h2>
      <p>Tentukan rentang tanggal status Aktivitas ini aktif/non aktif. Pengajuan ini menunggu disetujui admin sebelum berlaku.</p>
      <div class="sr-modal-info">
        <div><span>Site</span><b id="sr-modal-site"></b></div>
        <div><span>Perusahaan</span><b id="sr-modal-perusahaan"></b></div>
        <div><span>Aktivitas</span><b id="sr-modal-aktivitas"></b></div>
      </div>
      <div class="sr-modal-field">
        <label for="sr-modal-status">Status</label>
        <select id="sr-modal-status">
          <option value="Aktif">Aktif</option>
          <option value="Non Aktif">Non Aktif</option>
        </select>
      </div>
      <div class="sr-modal-field">
        <label for="sr-modal-mulai">Mulai</label>
        <input type="date" id="sr-modal-mulai">
      </div>
      <div class="sr-modal-field">
        <label for="sr-modal-selesai">Selesai (opsional, kosongkan jika masih berlaku)</label>
        <input type="date" id="sr-modal-selesai">
      </div>
      <div class="sr-modal-aksi">
        <button type="button" class="sr-btn" id="sr-modal-ajukan"><span class="material-symbols-outlined" style="font-size:18px">send</span> Ajukan</button>
        <button type="button" class="sr-btn sek" id="sr-modal-batal">Batal</button>
      </div>
      <div class="sr-modal-galat" id="sr-modal-galat"></div>
    </div>
  </div>
@endif
@endsection

@section('scripts')
@if ($siap && ($filter['site'] ?? '') !== '')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-dt@2.1.8/css/dataTables.dataTables.min.css">
<style>
  #sr-tabel_wrapper .dt-layout-row { padding: 10px 20px; margin: 0; }
  #sr-tabel_wrapper .dt-length select { border-radius: 8px; padding: 4px 8px; }
  #sr-tabel_wrapper .dt-search { display: none; }
</style>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net@2.1.8/js/dataTables.min.js"></script>
<script>
  const tabel = new DataTable('#sr-tabel', { pageLength: 50, order: [], lengthMenu: [25, 50, 100, 250, 500] });

  // Filter status (tanpa reload): saring ke baris yang punya status_aktivitas, status_harian, atau salah satu
  // status_bahaya di dalamnya = Tidak Relevan — dicek langsung dari kelas .tidak_relevan di <tr>, bukan query baru.
  DataTable.ext.search.push((settings, data, dataIndex, rowData, counter) => {
    if (settings.nTable !== tabel.table().node() || document.getElementById('sr-filter-status').value !== 'tidak_relevan') return true;
    const tr = tabel.row(dataIndex).node();

    return !!(tr && tr.querySelector('.tidak_relevan'));
  });
  document.getElementById('sr-filter-status').addEventListener('change', () => tabel.draw());
  // #sr-cari sudah ikut form GET server-side (reload halaman) — bukan pencarian DataTables bawaan, supaya
  // konsisten dengan filter Site/Perusahaan/Risiko lain yang juga reload (data baris bisa sangat banyak).

  // Ajukan perubahan per baris (Task 5/6): dropdown status mengirim AJAX, tapi TIDAK langsung tersimpan —
  // server cuma membuat pengajuan PENDING menunggu persetujuan admin. Dropdown dikembalikan ke nilai semula
  // dan sebuah badge "Menunggu persetujuan" ditampilkan di sampingnya.
  const URL_UBAH = @json(route('peta-risiko-pja.master.relevansi.ubah'));
  const CSRF = @json(csrf_token());
  @php $pesanMenunggu = trim('Menunggu persetujuan '.implode(', ', (array) config('peta_risiko_drm.master.approver', []))); @endphp
  const PESAN_MENUNGGU = @json($pesanMenunggu);
  document.getElementById('sr-tabel').addEventListener('change', (e) => {
    const sel = e.target;
    if (!sel.classList.contains('sr-sel')) return;
    const nilaiLama = sel.dataset.nilai || (sel.classList.contains('tidak_relevan') ? 'tidak_relevan' : 'relevan');
    const nilaiBaru = sel.value;
    const badge = sel.nextElementSibling;
    sel.disabled = true;
    sel.classList.remove('sr-saved', 'sr-gagal');
    fetch(URL_UBAH, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        ri: sel.dataset.ri, site: sel.dataset.site, perusahaan: sel.dataset.perusahaan, aktivitas: sel.dataset.aktivitas,
        field: sel.dataset.field, status: nilaiBaru,
      }),
    })
      .then((r) => r.json().then((j) => (r.ok ? j : Promise.reject(j))))
      .then(() => {
        sel.value = nilaiLama; // belum ada yang berubah di tabel efektif — kembalikan tampilan dropdown
        if (badge && badge.classList.contains('sr-menunggu')) {
          badge.textContent = PESAN_MENUNGGU;
          badge.style.display = 'inline-block';
        }
      })
      .catch((j) => {
        sel.value = nilaiLama; // kembalikan ke nilai semula, gagal diajukan
        sel.classList.add('sr-gagal');
        setTimeout(() => sel.classList.remove('sr-gagal'), 1500);
        alert((j && (j.message || j.pesan)) || 'Gagal mengajukan, coba lagi.');
      })
      .finally(() => { sel.disabled = false; });
  });

  // Modal "+ Jadwal" (pengganti halaman terpisah — langsung di sini supaya tidak pindah halaman).
  const modal = document.getElementById('sr-modal-jadwal');
  const modalGalat = document.getElementById('sr-modal-galat');
  const modalAjukan = document.getElementById('sr-modal-ajukan');
  let modalKonteks = null;

  document.querySelectorAll('.sr-jadwal-link').forEach((tombol) => {
    tombol.addEventListener('click', () => {
      modalKonteks = { site: tombol.dataset.site, perusahaan: tombol.dataset.perusahaan, aktivitas: tombol.dataset.aktivitas };
      document.getElementById('sr-modal-site').textContent = modalKonteks.site;
      document.getElementById('sr-modal-perusahaan').textContent = modalKonteks.perusahaan;
      document.getElementById('sr-modal-aktivitas').textContent = modalKonteks.aktivitas;
      document.getElementById('sr-modal-status').value = 'Aktif';
      document.getElementById('sr-modal-mulai').value = new Date().toISOString().slice(0, 10);
      document.getElementById('sr-modal-selesai').value = '';
      modalGalat.style.display = 'none';
      modal.classList.add('terbuka');
    });
  });

  const tutupModal = () => modal.classList.remove('terbuka');
  document.getElementById('sr-modal-batal').addEventListener('click', tutupModal);
  modal.addEventListener('click', (e) => { if (e.target === modal) tutupModal(); });

  modalAjukan.addEventListener('click', () => {
    if (!modalKonteks) return;
    const statusTeks = document.getElementById('sr-modal-status').value;
    const mulai = document.getElementById('sr-modal-mulai').value;
    const selesai = document.getElementById('sr-modal-selesai').value;
    if (!mulai) {
      modalGalat.textContent = 'Tanggal Mulai wajib diisi.';
      modalGalat.style.display = 'block';
      return;
    }
    modalAjukan.disabled = true;
    modalGalat.style.display = 'none';
    fetch(URL_UBAH, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({
        ri: 1, site: modalKonteks.site, perusahaan: modalKonteks.perusahaan, aktivitas: modalKonteks.aktivitas,
        field: 'status_harian', status: statusTeks === 'Aktif' ? 'relevan' : 'tidak_relevan',
        mulai, selesai: selesai || null,
      }),
    })
      .then((r) => r.json().then((j) => (r.ok ? j : Promise.reject(j))))
      .then(() => {
        tutupModal();
        document.getElementById('sr-banner-diajukan').style.display = 'flex';
        window.scrollTo({ top: 0, behavior: 'smooth' });
      })
      .catch((j) => {
        modalGalat.textContent = (j && (j.message || j.pesan)) || 'Gagal mengajukan, periksa isian lalu coba lagi.';
        modalGalat.style.display = 'block';
      })
      .finally(() => { modalAjukan.disabled = false; });
  });
</script>
@endif
@endsection
