@extends('peta-risiko-pja._layout-drm')

@section('title', 'Pengajuan · Status Relevansi')

@section('hero-aksi')
  <a class="pr-back" href="{{ route('peta-risiko-pja.master.relevansi.index') }}"><span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Status Relevansi</a>
@endsection

@section('hero')
  <p class="pr-kicker"><span>Peta Risiko PJA</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span>Status Relevansi</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span class="tp-kini">Pengajuan</span></p>
  <h1 class="pr-title">Pengajuan status relevansi</h1>
  <p class="pr-sub">Semua pengajuan perubahan (manual atau Excel), menunggu/disetujui/ditolak. Hanya pengajuan yang disetujui yang benar-benar menulis ke tabel efektif.</p>
@endsection

@section('content')
@php
  $DP = \App\Models\DrmStatusRelevansiPengajuan::class;
  $badge = [
      $DP::STATUS_PENDING => ['Menunggu', 'warn'],
      $DP::STATUS_APPROVED => ['Disetujui', 'ok'],
      $DP::STATUS_REJECTED => ['Ditolak', 'err'],
  ];
  $statusAktif = (string) request('status', '');
@endphp
<style>
  .sr-banner { display: flex; gap: 12px; align-items: flex-start; padding: 14px 18px; border-radius: 14px; margin-bottom: 16px; font-size: 13.5px; line-height: 1.5; }
  .sr-banner.ok { background: #e9f7ee; color: #146c34; border: 1px solid rgba(22, 163, 74, .25); }
  .sr-banner.err { background: #fdecef; color: #9b1c31; border: 1px solid rgba(200, 16, 46, .25); }
  .sr-banner.info { background: #eef1fd; color: #28347a; border: 1px solid rgba(57, 82, 188, .25); }
  .sr-scroll { overflow-x: auto; }
  .rp-tabs { display: flex; gap: 8px; flex-wrap: wrap; padding: 14px 20px; border-bottom: 1px solid rgba(171, 173, 175, .2); }
  .rp-tab { display: inline-flex; align-items: center; padding: 7px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 600; text-decoration: none; color: #2c2f31; background: #f1f2f4; }
  .rp-tab.aktif { background: #3952bc; color: #fff; }
  .rp-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
  .rp-tbl th { text-align: left; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #595c5e; padding: 10px 12px; background: #f8fafc; border-bottom: 1px solid rgba(171, 173, 175, .3); }
  .rp-tbl td { vertical-align: top; padding: 10px 12px; border-bottom: 1px solid rgba(171, 173, 175, .18); }
  .rp-tbl small { display: block; color: #8a8d90; font-size: 11.5px; }
  .rp-badge { display: inline-block; padding: 3px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
  .rp-badge.warn { background: #fff7e6; color: #8a5300; }
  .rp-badge.ok { background: #e9f7ee; color: #146c34; }
  .rp-badge.err { background: #fdecef; color: #9b1c31; }
  .rp-btn { display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 999px; border: 1px solid rgba(171, 173, 175, .45); background: #fff; color: #2c2f31; font-size: 12.5px; font-weight: 600; text-decoration: none; white-space: nowrap; }
  .rp-pag { padding: 14px 20px; }
</style>

@if (session('pesan'))
  <div class="sr-banner ok"><span class="material-symbols-outlined">check_circle</span><div>{{ session('pesan') }}</div></div>
@endif
@if ($errors->any())
  <div class="sr-banner err"><span class="material-symbols-outlined">error</span><div>{!! implode('<br>', array_map('e', $errors->all())) !!}</div></div>
@endif
@if (! $bolehApprove)
  <div class="sr-banner info"><span class="material-symbols-outlined">visibility</span><div>Anda hanya bisa melihat daftar ini; hubungi admin untuk menjadi approver.</div></div>
@endif

<div class="pr-card" style="padding:0">
  <div class="rp-tabs">
    @foreach ([
        '' => 'Semua',
        $DP::STATUS_PENDING => 'Menunggu',
        $DP::STATUS_APPROVED => 'Disetujui',
        $DP::STATUS_REJECTED => 'Ditolak',
    ] as $kode => $label)
      <a class="rp-tab @if ($statusAktif === $kode) aktif @endif" href="{{ route('peta-risiko-pja.master.relevansi.pengajuan.index', $kode !== '' ? ['status' => $kode] : []) }}">{{ $label }}</a>
    @endforeach
  </div>
  <div class="sr-scroll">
    <table class="rp-tbl">
      <thead><tr>
        <th>Sumber</th><th>Ringkasan</th><th>Status</th><th>Diajukan oleh</th><th>Tanggal</th><th></th>
      </tr></thead>
      <tbody>
        @forelse ($daftar as $p)
          @php [$labelStatus, $warnaStatus] = $badge[$p->status] ?? [$p->status, 'warn']; @endphp
          <tr>
            <td>{{ $p->sumber === 'excel' ? 'Excel' : 'Manual' }}@if ($p->nama_berkas)<small>{{ $p->nama_berkas }}</small>@endif</td>
            <td>{{ $p->ringkasan }}</td>
            <td><span class="rp-badge {{ $warnaStatus }}">{{ $labelStatus }}</span></td>
            <td>{{ $p->diajukan_oleh_nama ?: '–' }}</td>
            <td>{{ $p->created_at?->format('d/m/Y H:i') }}</td>
            <td><a class="rp-btn" href="{{ route('peta-risiko-pja.master.relevansi.pengajuan.show', $p->id) }}">{{ $p->isPending() ? 'Review' : 'Lihat' }}</a></td>
          </tr>
        @empty
          <tr><td colspan="6" class="pr-empty">Belum ada pengajuan.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if ($daftar->hasPages())
    <div class="rp-pag">{{ $daftar->links() }}</div>
  @endif
</div>
@endsection
