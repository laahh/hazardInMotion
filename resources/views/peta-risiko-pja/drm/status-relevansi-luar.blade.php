@extends('peta-risiko-pja._layout-drm')

@section('title', 'Di luar daftar · Status Relevansi')

@section('hero-aksi')
  <a class="pr-back" href="{{ route('peta-risiko-pja.master.relevansi.index') }}"><span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Status Relevansi</a>
@endsection

@section('hero')
  <p class="pr-kicker"><span>Peta Risiko PJA</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span>Status Relevansi</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span class="tp-kini">Di luar daftar</span></p>
  <h1 class="pr-title">Aktivitas di luar daftar</h1>
  <p class="pr-sub">Aktivitas yang ditambahkan perusahaan sendiri di Excel Status Relevansi, sebagai masukan untuk melengkapi HIRA. Status HIRA dicek ke master di aplikasi ini setiap halaman dibuka.</p>
@endsection

@section('content')
@php
  $L = \App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiLuar::class;
  $DP = \App\Models\DrmMasterBarisManualPengajuan::class;
  $warna = [$L::BELUM_ADA => 'err', $L::TANPA_DOKUMEN => 'warn', $L::BELUM_DIPETAKAN => 'warn', $L::RINCIAN_BARU => 'info'];
  $warnaMaster = ['' => 'netral', $DP::STATUS_PENDING => 'warn', $DP::STATUS_APPROVED => 'ok', $DP::STATUS_REJECTED => 'err'];
  $saring = array_filter($filter, fn ($v) => $v !== null && $v !== '');
  $labelAktif = $saring['label'] ?? '';
@endphp
<style>
  .sr-banner { display: flex; gap: 12px; align-items: flex-start; padding: 14px 18px; border-radius: 14px; margin-bottom: 16px; font-size: 13.5px; line-height: 1.5; }
  .sr-banner.ok { background: #e9f7ee; color: #146c34; border: 1px solid rgba(22, 163, 74, .25); }
  .sr-banner.err { background: #fdecef; color: #9b1c31; border: 1px solid rgba(200, 16, 46, .25); }
  .sr-banner.warn { background: #fff7e6; color: #8a5300; border: 1px solid rgba(217, 119, 6, .25); }
  .rl-tabs, .rl-bar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; padding: 14px 20px; border-bottom: 1px solid rgba(171, 173, 175, .2); }
  .rl-tab { padding: 7px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 600; text-decoration: none; color: #2c2f31; background: #f1f2f4; }
  .rl-tab.aktif { background: #3952bc; color: #fff; }
  .rl-bar input, .rl-bar select { padding: 8px 14px; border-radius: 999px; border: 1px solid rgba(171, 173, 175, .45); background: #fff; font-size: 13px; }
  .rl-bar input { flex: 1 1 220px; max-width: 340px; } .rl-bar select { max-width: 220px; }
  .rl-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 999px; border: 0; background: #3952bc; color: #fff; font: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; }
  .rl-btn.sek { background: #fff; color: #2c2f31; border: 1px solid rgba(171, 173, 175, .45); }
  .rl-scroll { overflow-x: auto; }
  .rl-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
  .rl-tbl th { text-align: left; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #595c5e; padding: 10px 12px; background: #f8fafc; border-bottom: 1px solid rgba(171, 173, 175, .3); }
  .rl-tbl td { vertical-align: top; padding: 10px 12px; border-bottom: 1px solid rgba(171, 173, 175, .18); }
  .rl-tbl small { display: block; color: #6b6e70; font-size: 11.5px; margin-top: 2px; }
  .rl-badge { display: inline-block; padding: 3px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
  .rl-badge.err { background: #fdecef; color: #9b1c31; } .rl-badge.warn { background: #fff7e6; color: #8a5300; }
  .rl-badge.info { background: #eef1fd; color: #28347a; } .rl-badge.ok { background: #e9f7ee; color: #146c34; } .rl-badge.netral { background: #f1f2f4; color: #595c5e; }
  .rl-pag { padding: 14px 20px; }
  .rl-dialog { border: 0; border-radius: 16px; width: min(480px, calc(100vw - 40px)); padding: 22px 24px; box-shadow: 0 20px 60px rgba(15, 23, 42, .25); }
  .rl-dialog::backdrop { background: rgba(15, 23, 42, .45); }
  .rl-dialog h2 { margin: 0 0 4px; font-size: 18px; font-weight: 800; } .rl-dialog p { margin: 0 0 16px; font-size: 13px; color: #595c5e; }
  .rl-dialog label { display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 14px; }
  .rl-dialog input, .rl-dialog textarea, .rl-dialog select { display: block; width: 100%; box-sizing: border-box; margin-top: 4px; padding: 9px 12px; border-radius: 10px; border: 1px solid rgba(171, 173, 175, .45); font: inherit; font-size: 13.5px; font-weight: 400; }
  .rl-aksi { display: flex; gap: 10px; }
</style>

@if (session('pesan'))
  <div class="sr-banner ok"><span class="material-symbols-outlined">check_circle</span><div>{{ session('pesan') }}</div></div>
@endif
@if ($errors->any())
  <div class="sr-banner err"><span class="material-symbols-outlined">error</span><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>
@endif

@if (! $siap)
  <div class="sr-banner warn"><span class="material-symbols-outlined">database</span><div>Tabel penyimpanan belum dibuat. Jalankan migrasi <code>2026_12_27_100000_create_drm_status_relevansi_luar_table</code> dulu.</div></div>
@else
@if (! $hiraTerbaca)
  <div class="sr-banner warn"><span class="material-symbols-outlined">cloud_off</span><div>Data HIRA sedang tidak terbaca. Untuk sementara, aktivitas berlabel "{{ $L::LABEL[$L::TANPA_DOKUMEN] }}" tampil sebagai "{{ $L::LABEL[$L::BELUM_ADA] }}". Muat ulang halaman ini beberapa menit lagi.</div></div>
@endif
<div class="pr-card" style="padding:0">
  <div class="rl-tabs">
    @foreach (['' => 'Semua'] + $L::LABEL as $kode => $teks)
      <a class="rl-tab @if ($labelAktif === $kode) aktif @endif" href="{{ route('peta-risiko-pja.master.relevansi.luar.index', array_filter(['label' => $kode] + $saring)) }}">{{ $teks }} ({{ number_format($kode === '' ? $jumlahSemua : ($jumlahLabel[$kode] ?? 0), 0, ',', '.') }})</a>
    @endforeach
  </div>
  <form class="rl-bar" method="get">
    @if ($labelAktif !== '')<input type="hidden" name="label" value="{{ $labelAktif }}">@endif
    <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari aktivitas, sub aktivitas, atau bahaya…" aria-label="Cari">
    <select name="site" aria-label="Site">
      <option value="">Semua site</option>
      @foreach ($site as $s)<option value="{{ $s }}" @selected(($filter['site'] ?? '') === $s)>{{ $s }}</option>@endforeach
    </select>
    <select name="perusahaan" aria-label="Perusahaan">
      <option value="">Semua perusahaan</option>
      @foreach ($perusahaan as $s)<option value="{{ $s }}" @selected(($filter['perusahaan'] ?? '') === $s)>{{ $s }}</option>@endforeach
    </select>
    <button class="rl-btn sek" type="submit">Terapkan filter</button>
    @if ($saring)<a class="rl-btn sek" href="{{ route('peta-risiko-pja.master.relevansi.luar.index') }}">Reset</a>@endif
    <a class="rl-btn sek" style="margin-left:auto" href="{{ route('peta-risiko-pja.master.relevansi.luar.unduh', $saring) }}"><span class="material-symbols-outlined" style="font-size:18px">download</span> Unduh Excel</a>
    <a class="rl-btn sek" href="{{ route('peta-risiko-pja.master.baris.manual.pengajuan.index') }}"><span class="material-symbols-outlined" style="font-size:18px">fact_check</span> Pengajuan ke master</a>
  </form>
  <div class="rl-scroll">
    <table class="rl-tbl">
      <thead><tr><th>Site / Perusahaan</th><th>Aktivitas</th><th>Bahaya-risiko</th><th>Status HIRA</th><th>Diunggah</th><th>Master</th></tr></thead>
      <tbody>
        @forelse ($daftar as $r)
          <tr>
            <td>{{ $r['site'] }}<small>{{ $r['perusahaan'] }}</small></td>
            <td>{{ $r['aktivitas'] }}@if ($r['sub'])<small>{{ $r['sub'] }}</small>@endif</td>
            <td>{{ $r['bahaya'] ?: '–' }}</td>
            <td><span class="rl-badge {{ $warna[$r['label']] }}">{{ $L::LABEL[$r['label']] }}</span>@if ($r['mirip'])<small>Mirip: {{ $r['mirip'] }}</small>@endif</td>
            <td>{{ $r['diunggah_oleh_nama'] ?: '–' }}<small>{{ \Illuminate\Support\Carbon::parse($r['created_at'])->format('d/m/Y H:i') }}</small></td>
            <td>
              @if ($r['label'] === $L::BELUM_DIPETAKAN && $r['status_master'] === '')
                <a class="rl-btn sek" href="{{ route('peta-risiko-pja.master.grup.index') }}" title="Aktivitasnya sudah ada, tinggal dihubungkan ke lokasi">Petakan ke grup lokasi</a>
              @else
                <span class="rl-badge {{ $warnaMaster[$r['status_master']] ?? 'netral' }}">{{ $L::STATUS_MASTER[$r['status_master']] ?? $r['status_master'] }}</span>
                @if ($bolehUbah && $r['label'] !== $L::BELUM_DIPETAKAN && in_array($r['status_master'], ['', $DP::STATUS_REJECTED], true))
                  <button type="button" class="rl-btn" style="margin-top:6px" data-url="{{ route('peta-risiko-pja.master.relevansi.luar.ajukan', $r['id']) }}" data-aktivitas="{{ $r['aktivitas'] }}" data-sub="{{ $r['sub'] }}" data-bahaya="{{ $r['bahaya'] }}">Ajukan ke master</button>
                @endif
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="pr-empty">{{ $saring ? 'Tidak ada aktivitas untuk filter ini.' : 'Belum ada aktivitas di luar daftar. Daftar ini terisi saat Excel Status Relevansi yang berisi baris tambahan diunggah lalu diajukan.' }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if ($daftar->hasPages())<div class="rl-pag">{{ $daftar->links() }}</div>@endif
</div>

<dialog class="rl-dialog" id="rl-dialog" aria-labelledby="rl-judul">
  <form method="post" id="rl-form">
    @csrf
    <h2 id="rl-judul">Ajukan ke master</h2>
    <p><b id="rl-aktivitas"></b><br>Baru masuk master setelah disetujui admin. Setelah itu masukkan ke grup lokasi supaya muncul di Status Relevansi.</p>
    <label>Subaktivitas <input name="sub" id="rl-sub" maxlength="500"></label>
    <label>Bahaya-risiko (wajib) <textarea name="bahaya" id="rl-bahaya" rows="3" maxlength="1000" required></textarea></label>
    <label>Risiko awal
      <select name="kb"><option value="">Belum ditentukan</option>@foreach (['Significant', 'High', 'Medium', 'Low'] as $kb)<option>{{ $kb }}</option>@endforeach</select>
    </label>
    <div class="rl-aksi"><button class="rl-btn" type="submit">Ajukan</button><button class="rl-btn sek" type="button" id="rl-batal">Batal</button></div>
  </form>
</dialog>
@endif
@endsection

@section('scripts')
@if ($siap)
<script>
  const dialog = document.getElementById('rl-dialog');
  document.querySelectorAll('[data-url]').forEach((tombol) => tombol.addEventListener('click', () => {
    document.getElementById('rl-form').action = tombol.dataset.url;
    document.getElementById('rl-aktivitas').textContent = tombol.dataset.aktivitas;
    document.getElementById('rl-sub').value = tombol.dataset.sub;
    document.getElementById('rl-bahaya').value = tombol.dataset.bahaya;
    dialog.showModal();
  }));
  document.getElementById('rl-batal').addEventListener('click', () => dialog.close());
</script>
@endif
@endsection
