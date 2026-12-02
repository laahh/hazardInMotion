@extends('peta-risiko-pja._layout-drm')

@section('title', 'Pengajuan #'.$pengajuan->id.' · Input Manual M01')

@section('hero-aksi')
  <a class="pr-back" href="{{ route('peta-risiko-pja.master.baris.manual.pengajuan.index') }}"><span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Daftar Pengajuan</a>
@endsection

@section('hero')
  <p class="pr-kicker"><span>Peta Risiko PJA</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span>Tabel Master</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span class="tp-kini">Pengajuan #{{ $pengajuan->id }}</span></p>
  <h1 class="pr-title">Pengajuan #{{ $pengajuan->id }} — {{ $pengajuan->data['aktivitas'] ?? '' }}</h1>
  <p class="pr-sub">Diajukan oleh <b>{{ $pengajuan->diajukan_oleh_nama ?: '–' }}</b> pada {{ $pengajuan->created_at?->format('d/m/Y H:i') }}.</p>
@endsection

@section('content')
@php
  $d = $pengajuan->data ?? [];
  $DP = \App\Models\DrmMasterBarisManualPengajuan::class;
  $badge = [
      $DP::STATUS_PENDING => ['Menunggu', 'warn'],
      $DP::STATUS_APPROVED => ['Disetujui', 'ok'],
      $DP::STATUS_REJECTED => ['Ditolak', 'err'],
  ];
  [$labelStatus, $warnaStatus] = $badge[$pengajuan->status] ?? [$pengajuan->status, 'warn'];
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
  .mbm-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; padding: 20px 24px; }
  .mbm-grid div span { display: block; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #8a8d90; }
  .mbm-grid div b { display: block; font-size: 13.5px; font-weight: 600; color: #2c2f31; margin-top: 2px; white-space: pre-line; }
  .mbm-grid div.lebar { grid-column: 1 / -1; }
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
  <div class="pr-card-head"><div><b>Data yang diajukan</b>@if ($pengajuan->ri_hasil)<small>Sudah masuk master sebagai ID baris {{ $pengajuan->ri_hasil }}</small>@endif</div></div>
  <div class="mbm-grid">
    <div><span>Aktivitas</span><b>{{ $d['aktivitas'] ?? '–' }}</b></div>
    <div><span>Sub aktivitas</span><b>{{ $d['sub'] ?: '–' }}</b></div>
    <div class="lebar"><span>Bahaya-risiko</span><b>{{ $d['bahaya'] ?? '–' }}</b></div>
    <div><span>Kategori bahaya</span><b>{{ $d['kb'] ?: '–' }}</b></div>
    <div><span>Bahaya umum</span><b>{{ ($d['umum'] ?? false) ? 'Ya' : 'Tidak' }}</b></div>
    <div><span>Aktif (masuk baseline)</span><b>{{ ($d['aktif'] ?? true) ? 'Ya' : 'Tidak' }}</b></div>
    <div class="lebar"><span>Catatan</span><b>{{ $d['catatan'] ?: '–' }}</b></div>
    @if (isset($d['item_sumber_observasi']))
      <div class="lebar"><span>Item Sumber Observasi</span><b>{{ $d['item_sumber_observasi'] ?: '–' }}</b></div>
      <div class="lebar"><span>Item Sumber OAK</span><b>{{ $d['item_sumber_oak'] ?: '–' }}</b></div>
      <div class="lebar"><span>Item Sumber Ketidaksesuaian</span><b>{{ $d['item_sumber_ketidaksesuaian'] ?: '–' }}</b></div>
    @endif
  </div>
</div>

<div class="pr-card">
  <div class="pr-card-head"><div><b>Persetujuan</b> <span class="rps-badge {{ $warnaStatus }}">{{ $labelStatus }}</span></div></div>

  @if ($bolehApprove && $pengajuan->isPending())
    <div class="rps-aksi">
      <form method="post" action="{{ route('peta-risiko-pja.master.baris.manual.pengajuan.setujui', $pengajuan->id) }}" onsubmit="return confirm('Setujui pengajuan ini? Baris akan langsung masuk drm_master_baris.')">
        @csrf
        <b>Setujui</b>
        <p class="pr-meta" style="margin:4px 0 0">Baris di atas akan langsung masuk tabel master (berlaku setelah sync berikutnya).</p>
        <button class="mu-btn" type="submit"><span class="material-symbols-outlined" style="font-size:18px">check</span> Setujui</button>
      </form>
      <form method="post" action="{{ route('peta-risiko-pja.master.baris.manual.pengajuan.tolak', $pengajuan->id) }}" onsubmit="return confirm('Tolak pengajuan ini?')">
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
