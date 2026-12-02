@extends('peta-risiko-pja._layout-drm')

@section('title', 'Pengajuan #'.$pengajuan->id.' · Status Relevansi')

@section('hero-aksi')
  <a class="pr-back" href="{{ route('peta-risiko-pja.master.relevansi.pengajuan.index') }}"><span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Daftar Pengajuan</a>
@endsection

@section('hero')
  <p class="pr-kicker"><span>Peta Risiko PJA</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span>Status Relevansi</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span class="tp-kini">Pengajuan #{{ $pengajuan->id }}</span></p>
  <h1 class="pr-title">Pengajuan #{{ $pengajuan->id }} — {{ $pengajuan->ringkasan }}</h1>
  <p class="pr-sub">Sumber: <b>{{ $pengajuan->sumber === 'excel' ? 'Excel' : 'Manual' }}</b>@if ($pengajuan->nama_berkas) ({{ $pengajuan->nama_berkas }})@endif · Diajukan oleh <b>{{ $pengajuan->diajukan_oleh_nama ?: '–' }}</b> pada {{ $pengajuan->created_at?->format('d/m/Y H:i') }}.</p>
@endsection

@section('content')
@php
  $B = \App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel::STATUS_BALIK;
  $labelStatusHarian = fn (string $kode) => $kode === 'relevan' ? 'Aktif' : 'Non Aktif';
  $labelDari = fn (string $k, string $v) => $v === '' ? '(tidak diketahui)' : ($B[$k][$v] ?? $v);
  $labelKe = fn (string $k, string $v) => $B[$k][$v] ?? $v;
  $badge = [
      \App\Models\DrmStatusRelevansiPengajuan::STATUS_PENDING => ['Menunggu', 'warn'],
      \App\Models\DrmStatusRelevansiPengajuan::STATUS_APPROVED => ['Disetujui', 'ok'],
      \App\Models\DrmStatusRelevansiPengajuan::STATUS_REJECTED => ['Ditolak', 'err'],
  ];
  [$labelStatus, $warnaStatus] = $badge[$pengajuan->status] ?? [$pengajuan->status, 'warn'];
  $perubahan = $pengajuan->perubahan_relevansi ?? [];
  $jadwal = $pengajuan->jadwal_baru ?? [];
@endphp
<style>
  .dr-scroll { overflow-x: auto; }
  .sr-banner { display: flex; gap: 12px; align-items: flex-start; padding: 14px 18px; border-radius: 14px; margin-bottom: 16px; font-size: 13.5px; line-height: 1.5; }
  .sr-banner.ok { background: #e9f7ee; color: #146c34; border: 1px solid rgba(22, 163, 74, .25); }
  .sr-banner.err { background: #fdecef; color: #9b1c31; border: 1px solid rgba(200, 16, 46, .25); }
  .rps-badge { display: inline-block; padding: 3px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
  .rps-badge.warn { background: #fff7e6; color: #8a5300; }
  .rps-badge.ok { background: #e9f7ee; color: #146c34; }
  .rps-badge.err { background: #fdecef; color: #9b1c31; }
  .mu-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
  .mu-tbl th { text-align: left; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #595c5e; padding: 10px 12px; background: #f8fafc; border-bottom: 1px solid rgba(171, 173, 175, .3); }
  .mu-tbl td { vertical-align: top; padding: 10px 12px; border-bottom: 1px solid rgba(171, 173, 175, .18); }
  .mu-tbl small { display: block; color: #8a8d90; font-size: 11.5px; }
  .mu-ubah { margin: 0 0 6px; }
  .mu-ubah > b { display: block; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; color: #595c5e; }
  .mu-dari { color: #9b1c31; text-decoration: line-through; } .mu-ke { color: #146c34; font-weight: 600; }
  .rps-aksi { display: flex; gap: 16px; flex-wrap: wrap; padding: 16px 20px; border-top: 1px solid rgba(171, 173, 175, .2); }
  .rps-aksi form { background: #f8fafc; border-radius: 12px; padding: 14px 16px; flex: 1 1 260px; }
  .rps-aksi textarea { width: 100%; box-sizing: border-box; border-radius: 10px; border: 1px solid rgba(171, 173, 175, .45); padding: 8px 10px; font-size: 13px; margin-top: 6px; min-height: 60px; }
  .mu-btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 999px; border: 0; background: #1a7f37; color: #fff; font-size: 13.5px; font-weight: 600; cursor: pointer; text-decoration: none; margin-top: 8px; }
  .mu-btn.tolak { background: #b42318; }
  .rps-review { padding: 14px 20px; font-size: 13.5px; }
  .rps-review span { display: block; font-size: 11px; color: #8a8d90; text-transform: uppercase; letter-spacing: .04em; margin-top: 10px; }
</style>

@if (session('pesan'))
  <div class="sr-banner ok"><span class="material-symbols-outlined">check_circle</span><div>{{ session('pesan') }}</div></div>
@endif
@if ($errors->any())
  <div class="sr-banner err"><span class="material-symbols-outlined">error</span><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>
@endif

<div class="pr-card" style="margin-bottom:16px">
  <div class="pr-card-head"><div><b>Perubahan relevansi</b><small>Merah = nilai sebelum, hijau = nilai sesudah.</small></div></div>
  <div class="dr-scroll">
    <table class="mu-tbl">
      <thead><tr><th style="width:90px">Baris</th><th style="min-width:160px">Site / Perusahaan</th><th style="min-width:220px">Aktivitas / Bahaya-risiko</th><th>Perubahan</th></tr></thead>
      <tbody>
        @forelse ($perubahan as $u)
          <tr>
            <td>{{ $u['baris'] ?? 0 }}<small>ID {{ $u['ri'] ?? 0 }}</small></td>
            <td>{{ $u['site'] ?? '' }}<small>{{ $u['perusahaan'] ?? '' }}</small></td>
            <td>{{ $u['aktivitas'] ?? '' }}<small>{{ $u['bahaya'] ?? '' }}</small></td>
            <td>
              @foreach (($u['ubah'] ?? []) as $k => $c)
                <div class="mu-ubah"><b>{{ $c['label'] ?: $k }}</b>
                  <span class="mu-dari">{{ $labelDari($k, (string) $c['dari']) }}</span> →
                  <span class="mu-ke">{{ $labelKe($k, (string) $c['ke']) }}</span>
                </div>
              @endforeach
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="pr-empty">Tidak ada perubahan relevansi di pengajuan ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="pr-card" style="margin-bottom:16px">
  <div class="pr-card-head"><div><b>Jadwal Aktivitas baru</b><small>Rentang tanggal status Aktivitas harian.</small></div></div>
  <div class="dr-scroll">
    <table class="mu-tbl">
      <thead><tr><th>Site</th><th>Perusahaan</th><th>Aktivitas</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr></thead>
      <tbody>
        @forelse ($jadwal as $j)
          <tr>
            <td>{{ $j['site'] ?? '' }}</td>
            <td>{{ $j['perusahaan'] ?? '' }}</td>
            <td>{{ $j['aktivitas'] ?? '' }}</td>
            <td>{{ $j['tanggal_mulai'] ?? '' }}</td>
            <td>{{ $j['tanggal_selesai'] ?? '–' }}</td>
            <td><span class="mu-ke">{{ $labelStatusHarian((string) ($j['status'] ?? 'relevan')) }}</span></td>
          </tr>
        @empty
          <tr><td colspan="6" class="pr-empty">Tidak ada jadwal baru di pengajuan ini.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="pr-card">
  <div class="pr-card-head"><div><b>Persetujuan</b> <span class="rps-badge {{ $warnaStatus }}">{{ $labelStatus }}</span></div></div>

  @if ($bolehApprove && $pengajuan->isPending())
    <div class="rps-aksi">
      <form method="post" action="{{ route('peta-risiko-pja.master.relevansi.pengajuan.setujui', $pengajuan->id) }}" onsubmit="return confirm('Setujui pengajuan ini? Perubahan akan langsung ditulis ke tabel efektif.')">
        @csrf
        <b>Setujui</b>
        <p class="pr-meta" style="margin:4px 0 0">Perubahan di atas akan langsung ditulis ke tabel efektif.</p>
        <button class="mu-btn" type="submit"><span class="material-symbols-outlined" style="font-size:18px">check</span> Setujui</button>
      </form>
      <form method="post" action="{{ route('peta-risiko-pja.master.relevansi.pengajuan.tolak', $pengajuan->id) }}" onsubmit="return confirm('Tolak pengajuan ini?')">
        @csrf
        <b>Tolak</b>
        <label for="catatan_review" class="pr-meta" style="display:block;margin-top:4px">Catatan alasan (wajib)</label>
        <textarea id="catatan_review" name="catatan_review" required maxlength="1000" placeholder="Alasan penolakan…"></textarea>
        <button class="mu-btn tolak" type="submit"><span class="material-symbols-outlined" style="font-size:18px">close</span> Tolak</button>
      </form>
    </div>
  @else
    <div class="rps-review">
      @if ($pengajuan->isPending())
        <p class="pr-meta" style="margin:0">Menunggu persetujuan admin. Anda bukan approver untuk pengajuan ini.</p>
      @else
        <span>Direview oleh</span>{{ $pengajuan->direview_oleh_nama ?: '–' }}
        <span>Pada</span>{{ $pengajuan->direview_pada?->format('d/m/Y H:i') ?? '–' }}
        <span>Catatan</span>{{ $pengajuan->catatan_review ?: '–' }}
      @endif
    </div>
  @endif
</div>
@endsection
