@extends('peta-risiko-pja._layout-drm')

@section('title', 'Pratinjau Unggah · Status Relevansi')

@section('hero-aksi')
  <a class="pr-back" href="{{ route('peta-risiko-pja.master.relevansi.index') }}"><span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Status Relevansi</a>
@endsection

@section('hero')
  <p class="pr-kicker"><span>Peta Risiko PJA</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span>Status Relevansi</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span class="tp-kini">Pratinjau unggah</span></p>
  <h1 class="pr-title">Pratinjau perubahan</h1>
  <p class="pr-sub">Berkas <b>{{ $berkas }}</b>. Belum ada yang disimpan: periksa perubahan di bawah, lalu tekan <b>Ajukan untuk Disetujui</b>. Perubahan ini TIDAK langsung berlaku — semuanya dikumpulkan jadi satu pengajuan yang menunggu disetujui admin. Pratinjau berlaku 30 menit.</p>
@endsection

@section('content')
@php
  $p = $pratinjau;
  $L = \App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiLuar::class;
  $luar = $p['luar'] ?? [];
  $jumlahAjukan = count($p['ubah']) + count($p['jadwal']);
  $jumlahCatat = $luarSiap ? count($luar) : 0;
  $teksAjukan = implode(' & ', array_filter([
      $jumlahAjukan ? 'ajukan '.$jumlahAjukan.' perubahan' : '',
      $jumlahCatat ? 'catat '.$jumlahCatat.' aktivitas di luar daftar' : '',
  ])) ?: 'ajukan 0 perubahan';
@endphp
<style>
  .mu-ringkas { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 16px; }
  .mu-ringkas div { background: #fff; border-radius: 14px; padding: 14px 16px; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); border-left: 4px solid var(--c); }
  .mu-ringkas small { display: block; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #595c5e; }
  .mu-ringkas b { display: block; font-size: 26px; font-weight: 800; margin-top: 2px; color: var(--c); }
  .mu-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
  .mu-tbl th { text-align: left; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #595c5e; padding: 10px 12px; background: #f8fafc; border-bottom: 1px solid rgba(171, 173, 175, .3); }
  .mu-tbl td { vertical-align: top; padding: 10px 12px; border-bottom: 1px solid rgba(171, 173, 175, .18); }
  .mu-tbl small { display: block; color: #8a8d90; font-size: 11.5px; }
  .mu-ubah { margin: 0 0 6px; }
  .mu-ubah > b { display: block; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; color: #595c5e; }
  .mu-dari { color: #9b1c31; text-decoration: line-through; } .mu-ke { color: #146c34; font-weight: 600; }
  .mu-aksi { display: flex; gap: 10px; flex-wrap: wrap; padding: 16px 20px; border-top: 1px solid rgba(171, 173, 175, .2); }
  .mu-btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 999px; border: 0; background: #3952bc; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; }
  .mu-btn.sek { background: #fff; color: #2c2f31; border: 1px solid rgba(171, 173, 175, .45); }
  .mu-btn:disabled { opacity: .5; cursor: not-allowed; }
  .mu-banner-err { display: flex; gap: 12px; align-items: flex-start; padding: 14px 18px; border-radius: 14px; margin-bottom: 16px; font-size: 13.5px; line-height: 1.5; background: #fdecef; color: #b42318; border: 1px solid rgba(180, 35, 24, .25); }
</style>

@if ($errors->any())
  <div class="mu-banner-err"><span class="material-symbols-outlined">error</span><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>
@endif

<div class="mu-ringkas">
  <div style="--c:#3952bc"><small>Baris di berkas</small><b>{{ number_format($p['total'], 0, ',', '.') }}</b></div>
  <div style="--c:#1a7f37"><small>Akan diubah</small><b>{{ number_format(count($p['ubah']), 0, ',', '.') }}</b></div>
  <div style="--c:#8a8d90"><small>Tidak berubah</small><b>{{ number_format($p['tetap'], 0, ',', '.') }}</b></div>
  <div style="--c:#c2410c"><small>Di luar daftar</small><b>{{ number_format(count($luar), 0, ',', '.') }}</b></div>
  <div style="--c:#a07a00"><small>Konflik (dilewati)</small><b>{{ number_format(count($p['konflik']), 0, ',', '.') }}</b></div>
  <div style="--c:#b42318"><small>Galat (dilewati)</small><b>{{ number_format(count($p['galat']), 0, ',', '.') }}</b></div>
</div>

<div class="pr-card">
  <div class="pr-card-head"><div><b>Perubahan yang akan diterapkan</b><small>Kolom yang tidak tercantum tidak berubah. Merah = nilai sebelum, hijau = nilai sesudah.</small></div></div>
  <div class="dr-scroll">
    <table class="mu-tbl">
      <thead><tr><th style="width:90px">Baris Excel</th><th style="min-width:160px">Site / Perusahaan</th><th style="min-width:220px">Aktivitas / Bahaya-risiko</th><th>Perubahan</th></tr></thead>
      <tbody>
        @forelse ($p['ubah'] as $u)
          <tr>
            <td>{{ $u['baris'] }}<small>ID {{ $u['ri'] }}</small></td>
            <td>{{ $u['site'] }}<small>{{ $u['perusahaan'] }}</small></td>
            <td>{{ $u['aktivitas'] }}<small>{{ $u['bahaya'] }}</small></td>
            <td>
              @foreach ($u['ubah'] as $k => $c)
                <div class="mu-ubah"><b>{{ $c['label'] }}</b>
                  <span class="mu-dari">{{ \App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel::STATUS_BALIK[$k][$c['dari']] }}</span> →
                  <span class="mu-ke">{{ \App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel::STATUS_BALIK[$k][$c['ke']] }}</span>
                </div>
              @endforeach
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="pr-empty">Tidak ada perubahan di berkas ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="mu-aksi">
    @if ($bolehUbah)
      <form method="post" action="{{ route('peta-risiko-pja.master.relevansi.ajukan', $token) }}" onsubmit="return confirm('{{ ucfirst($teksAjukan) }}? Perubahan status belum berlaku sampai disetujui admin.')">
        @csrf
        <button class="mu-btn" type="submit" @disabled(! $jumlahAjukan && ! $jumlahCatat)><span class="material-symbols-outlined" style="font-size:18px">send</span> {{ ucfirst($teksAjukan) }}</button>
      </form>
    @endif
    <a class="mu-btn sek" href="{{ route('peta-risiko-pja.master.relevansi.index') }}">Batal</a>
  </div>
</div>

<div class="pr-card" style="margin-top:16px">
  <div class="pr-card-head"><div><b>Jadwal Aktivitas baru</b><small>Rentang tanggal baru untuk status Aktivitas harian, dari sheet "Jadwal Aktivitas" di berkas.</small></div></div>
  <div class="dr-scroll">
    <table class="mu-tbl">
      <thead><tr><th>Site</th><th>Perusahaan</th><th>Aktivitas</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr></thead>
      <tbody>
        @forelse ($p['jadwal'] as $j)
          <tr>
            <td>{{ $j['site'] }}</td>
            <td>{{ $j['perusahaan'] }}</td>
            <td>{{ $j['aktivitas'] }}</td>
            <td>{{ $j['tanggal_mulai'] }}</td>
            <td>{{ $j['tanggal_selesai'] ?: '–' }}</td>
            <td><span class="mu-ke">{{ $j['status'] === 'relevan' ? 'Aktif' : 'Non Aktif' }}</span></td>
          </tr>
        @empty
          <tr><td colspan="6" class="pr-empty">Tidak ada jadwal baru di berkas ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@if ($luar)
  <div class="pr-card" style="margin-top:16px">
    <div class="pr-card-head"><div><b>Aktivitas di luar daftar</b><small>Ditambahkan sendiri di berkas. Dicatat di tab "Di luar daftar" sebagai masukan HIRA, tidak mengubah master.</small></div></div>
    @unless ($luarSiap)
      <div class="mu-banner-err" style="margin:0 20px 16px"><span class="material-symbols-outlined">database</span><div>Tabel penyimpanannya belum dibuat (migrasi <code>2026_12_27_100000_create_drm_status_relevansi_luar_table</code>), jadi baris di bawah belum bisa dicatat.</div></div>
    @endunless
    <div class="dr-scroll">
      <table class="mu-tbl">
        <thead><tr><th style="width:90px">Baris Excel</th><th style="min-width:160px">Site / Perusahaan</th><th style="min-width:220px">Aktivitas / Subaktivitas</th><th>Bahaya-risiko</th><th>Status HIRA</th></tr></thead>
        <tbody>
          @foreach ($luar as $r)
            <tr>
              <td>{{ $r['baris'] }}</td>
              <td>{{ $r['site'] }}<small>{{ $r['perusahaan'] }}</small></td>
              <td>{{ $r['aktivitas'] }}<small>{{ $r['sub'] }}</small></td>
              <td>{{ $r['bahaya'] ?: '–' }}</td>
              <td><b>{{ $L::LABEL[$r['label']] }}</b></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

@if ($p['konflik'] || $p['galat'])
  <div class="pr-card" style="margin-top:16px">
    <div class="pr-card-head"><div><b>Dilewati</b><small>Baris ini tidak diubah. Perbaiki di Excel lalu unggah ulang.</small></div></div>
    <div class="dr-scroll">
      <table class="mu-tbl">
        <thead><tr><th style="width:90px">Baris Excel</th><th style="min-width:160px">Site / Perusahaan</th><th>Alasan</th></tr></thead>
        <tbody>
          @foreach ([...array_map(fn ($x) => [...$x, 'jenis' => 'Konflik'], $p['konflik']), ...array_map(fn ($x) => [...$x, 'jenis' => 'Galat'], $p['galat'])] as $x)
            <tr>
              <td>{{ $x['baris'] }}<small>ID {{ $x['ri'] ?: '–' }}</small></td>
              <td>{{ $x['site'] ?? '–' }}<small>{{ $x['perusahaan'] ?? '' }}</small></td>
              <td><b style="color:{{ $x['jenis'] === 'Konflik' ? '#a07a00' : '#b42318' }}">{{ $x['jenis'] }}:</b> {{ $x['pesan'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif
@endsection
