{{--
  /dms/roster-sod — Monitoring Daily Roster SOD.
  Kalender bulanan: plan roster Tim Safety (roster disetujui + lokasi penugasan)
  dibanding RFID & SAP aktual. Data: DmsRosterSodMonitor.
  Mode tim (tanpa sid): sel = ringkasan hari itu, klik untuk rincian per orang.
  Mode orang (?sid=): sel = shift, status, dan lokasi penugasan orang itu.
--}}
@extends('dms.layouts.app')

@section('title', 'Monitoring Daily Roster SOD')

@php
    $statusLabel = [
        'sesuai' => 'Sesuai (kerja & hadir)',
        'sesuai_off' => 'Sesuai (off)',
        'tidak_hadir' => 'Terjadwal, tidak hadir',
        'masuk_off' => 'Hadir saat off',
        'tanpa_plan' => 'Tanpa plan',
        'rencana' => 'Rencana',
    ];
    $persen = static fn ($v): string => $v === null ? '–' : rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',').'%';
    $kelasCover = static function (int $cover, int $tugas): string {
        if ($tugas === 0) {
            return 'sod-c-kosong';
        }
        $p = $cover * 100 / $tugas;

        return $p >= 80 ? 'sod-c-baik' : ($p >= 50 ? 'sod-c-sedang' : 'sod-c-buruk');
    };
    $ring = $data['ringkasan'] ?? null;
    $hariIni = now()->toDateString();
    $awalGrid = $bulan->startOfMonth();
    $offset = ($awalGrid->dayOfWeekIso + 6) % 7;   // Senin = kolom pertama
    $query = static fn (array $ubah): string => route('dms.roster-sod', array_filter(array_merge(
        ['bulan' => $bulan->format('Y-m'), 'site' => $site, 'sid' => $sid], $ubah
    ), static fn ($v) => $v !== '' && $v !== null), false);
@endphp

@section('css')
<style>
  .sod-kotak { background: #fff; border: 1px solid #EEF2F7; border-radius: 12px; }
  .sod-filter { padding: 14px 20px; margin-bottom: 16px; }
  .sod-filter .form-label { font-size: 12px; font-weight: 600; color: #475569; }
  .sod-nav { display: flex; align-items: center; gap: 4px; }

  /* Ringkasan: tiga persentase utama + tiga hitungan. */
  .sod-ringkas { display: grid; grid-template-columns: repeat(3, minmax(0, 1.4fr)) repeat(3, minmax(0, 1fr)); margin-bottom: 16px; }
  .sod-ring { padding: 16px 20px; border-left: 1px solid #EEF2F7; min-width: 0; }
  .sod-ring:first-child { border-left: 0; }
  .sod-ring__label { font-size: 12px; font-weight: 600; color: #64748B; }
  .sod-ring__angka { font-size: 28px; line-height: 1.25; font-weight: 700; color: #0F172A; font-variant-numeric: tabular-nums; }
  .sod-ring__sub { font-size: 11.5px; color: #94A3B8; }
  .sod-bar { height: 6px; border-radius: 3px; background: #F1F5F9; overflow: hidden; margin: 4px 0 6px; }
  .sod-bar > span { display: block; height: 100%; border-radius: 3px; }
  .sod-bar .baik { background: #10B981; } .sod-bar .sedang { background: #F59E0B; } .sod-bar .buruk { background: #EF4444; }

  .sod-dua { display: grid; grid-template-columns: minmax(0, 2.2fr) minmax(0, 1fr); gap: 16px; margin-bottom: 16px; }
  .sod-dua > div { padding: 16px 20px; min-width: 0; }
  .sod-judul { font-size: 14px; font-weight: 600; color: #0F172A; margin: 0; }
  .sod-sub-judul { font-size: 12px; color: #64748B; margin: 2px 0 0; }
  .sod-orang { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-bottom: 1px solid #F1F5F9; color: inherit; }
  .sod-orang:last-child { border-bottom: 0; }
  .sod-orang:hover .sod-orang__nama { color: #4F46E5; }
  .sod-orang__nama { font-size: 13px; font-weight: 600; color: #0F172A; }
  .sod-orang small { display: block; font-size: 11.5px; color: #94A3B8; }
  .sod-pil { display: inline-block; font-size: 11.5px; font-weight: 700; padding: 2px 9px; border-radius: 999px; white-space: nowrap; background: #FEF2F2; color: #B91C1C; }

  .sod-kepala { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; border-bottom: 1px solid #EEF2F7; }
  .sod-legenda { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: #475569; }
  .sod-legenda span { display: inline-flex; align-items: center; gap: 6px; }
  .sod-legenda i { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }
  .sod-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px; padding: 16px 20px 20px; }
  .sod-head { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #94A3B8; text-align: center; }
  .sod-sel { min-height: 108px; border: 1px solid #EEF2F7; border-radius: 10px; padding: 8px 10px; background: #fff; font-size: 11.5px; min-width: 0; text-align: left; }
  .sod-sel.sod-klik { cursor: pointer; transition: border-color .15s, box-shadow .15s; }
  .sod-sel.sod-klik:hover { border-color: #A5B4FC; box-shadow: 0 6px 16px rgba(79, 70, 229, .10); }
  .sod-sel.sod-klik:focus-visible { outline: 2px solid #6366F1; outline-offset: 2px; }
  .sod-sel.sod-luar { border: 0; background: transparent; }
  .sod-sel.sod-depan { background: #FAFBFC; color: #94A3B8; }
  .sod-sel.sod-kini { border: 2px solid #4F46E5; }
  .sod-tgl { font-weight: 700; font-size: 13px; color: #0F172A; }
  .sod-depan .sod-tgl { color: #94A3B8; }
  .sod-minggu .sod-tgl { color: #DC2626; }
  .sod-persen { font-size: 12px; font-weight: 700; font-variant-numeric: tabular-nums; }
  .sod-persen.baik { color: #047857; } .sod-persen.sedang { color: #B45309; } .sod-persen.buruk { color: #B91C1C; } .sod-persen.kosong { color: #CBD5E1; }
  .sod-baris { display: flex; justify-content: space-between; gap: 4px; color: #64748B; line-height: 1.6; }
  .sod-baris span:last-child { font-weight: 600; color: #334155; font-variant-numeric: tabular-nums; }
  .sod-s-sesuai, .sod-s-sesuai_off { background: #F0FDF4; border-color: #DCFCE7; }
  .sod-s-tidak_hadir { background: #FEF2F2; border-color: #FEE2E2; }
  .sod-s-masuk_off { background: #FFFBEB; border-color: #FEF3C7; }
  .sod-s-tanpa_plan { background: #F8FAFC; }
  .sod-kode { display: inline-block; font-weight: 700; padding: 0 6px; border-radius: 4px; font-size: 11px; }
  .sod-chip { display: inline-block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 10.5px; border-radius: 6px; padding: 1px 7px; margin: 1px 0; vertical-align: top; }
  .sod-chip.ya { background: #DCFCE7; color: #166534; }
  .sod-chip.tidak { background: #FEE2E2; color: #991B1B; }
  .sod-chip.depan { background: #EEF2FF; color: #3730A3; }
  .sod-saring { display: inline-flex; gap: 6px; }
  .sod-saring button { border: 1px solid #E2E8F0; background: #fff; border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 600; color: #475569; }
  .sod-saring button.is-aktif { border-color: #6366F1; background: #EEF2FF; color: #4338CA; }
  .sod-detail th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #64748B; background: #F8FAFC; white-space: nowrap; }
  .sod-detail td { font-size: 12.5px; vertical-align: middle; border-bottom: 1px solid #F1F5F9; }

  @media (max-width: 1199.98px) {
    .sod-ringkas { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .sod-ring:nth-child(4) { border-left: 0; }
    .sod-ring:nth-child(n+4) { border-top: 1px solid #EEF2F7; }
    .sod-dua { grid-template-columns: 1fr; }
  }
  @media (max-width: 767.98px) {
    .sod-ringkas { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .sod-ring:nth-child(odd) { border-left: 0; }
    .sod-ring:nth-child(4) { border-left: 1px solid #EEF2F7; }
    .sod-ring:nth-child(n+3) { border-top: 1px solid #EEF2F7; }
    .sod-grid { gap: 4px; padding: 10px; }
    .sod-sel { min-height: 76px; padding: 4px; font-size: 9.5px; }
  }
</style>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Monitoring Daily Roster SOD</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{{ route('dms.index') }}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>DMS
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Kesesuaian Roster</li>
    <li>-</li>
    <li class="fw-medium">Monitoring Daily Roster SOD</li>
  </ul>
</div>

{{-- Filter --}}
<div class="sod-kotak sod-filter">
    <form method="GET" action="{{ route('dms.roster-sod', absolute: false) }}" class="d-flex flex-wrap align-items-end gap-3">
      <div>
        <label class="form-label text-sm mb-4">Bulan</label>
        <div class="d-flex align-items-center gap-1">
          <a href="{{ $query(['bulan' => $bulan->subMonthNoOverflow()->format('Y-m')]) }}" class="btn btn-sm btn-outline-secondary" title="Bulan sebelumnya">&lsaquo;</a>
          <input type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" class="form-control form-control-sm" style="width: 190px" onchange="this.form.submit()">
          <a href="{{ $query(['bulan' => $bulan->addMonthNoOverflow()->format('Y-m')]) }}" class="btn btn-sm btn-outline-secondary" title="Bulan berikutnya">&rsaquo;</a>
        </div>
      </div>
      <div>
        <label class="form-label text-sm mb-4">Site</label>
        <select name="site" class="form-select form-select-sm" style="min-width: 150px" onchange="this.form.sid.value=''; this.form.submit()">
          <option value="">Semua site</option>
          @foreach ($sites as $s => $n)
            <option value="{{ $s }}" @selected($site === $s)>{{ $s }} ({{ $n }})</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label text-sm mb-4">Personil</label>
        <select name="sid" class="form-select form-select-sm" style="min-width: 240px" onchange="this.form.submit()">
          <option value="">Semua personil (kalender tim)</option>
          @foreach (($data['personil'] ?? []) as $p)
            <option value="{{ $p['sid'] }}" @selected($sid === $p['sid'])>{{ $p['nama'] }} · {{ $p['sid'] }}</option>
          @endforeach
        </select>
      </div>
    </form>
</div>

@if ($data === null)
  <div class="alert alert-danger radius-8">{{ $galat ?? 'Data personil Tim Safety tidak bisa dibaca.' }}</div>
@else
  @if ($data['ch_gagal'])
    <div class="alert alert-warning bg-warning-100 text-warning-600 border-warning-100 radius-8 text-sm">
      {{ $galat ?? 'Data RFID/SAP gagal dibaca.' }} Kehadiran dan coverage SAP sementara dianggap kosong.
    </div>
  @endif
  @if (! $data['tabel_penugasan'])
    <div class="alert alert-info bg-info-50 text-info-600 border-info-100 radius-8 text-sm">
      Tabel penugasan lokasi belum tersedia (migrasi <code>dms_roster_master_penugasan</code> belum dijalankan), jadi coverage lokasi masih kosong.
    </div>
  @endif

  {{-- Ringkasan --}}
  @php
      $kelasPersen = static fn (?float $p): string => $p === null ? '' : ($p >= 80 ? 'baik' : ($p >= 50 ? 'sedang' : 'buruk'));
      if ($orang === null) {
          $utama = [
              ['Kesesuaian roster', $ring['persen_sesuai'], number_format($ring['sesuai']).' dari '.number_format($ring['dinilai']).' hari-orang sesuai plan'],
              ['Kehadiran hari kerja', $ring['persen_hadir'], number_format($ring['hadir']).' dari '.number_format($ring['kerja']).' hari kerja terjadwal'],
              ['Coverage SAP lokasi', $ring['persen_cover'], number_format($ring['cover']).' dari '.number_format($ring['tugas']).' lokasi penugasan ter-SAP'],
          ];
          $hitung = [
              ['Perlu perhatian', number_format($ring['tidak_hadir'] + $ring['masuk_off']), number_format($ring['tidak_hadir']).' tidak hadir · '.number_format($ring['masuk_off']).' hadir saat off'],
              ['Total SAP', number_format($ring['sap']), number_format($ring['sap_tugas']).' di lokasi penugasan'],
              ['Personil SOD', number_format($ring['personil']), ($site !== '' ? 'Site '.$site : 'Semua site').($ring['tanpa_plan'] ? ' · '.number_format($ring['tanpa_plan']).' hari tanpa plan' : '')],
          ];
      } else {
          $t = $orang['total'];
          $statusN = collect($orang['hari'])->countBy('status');
          $dinilai = $statusN->except(['rencana', 'tanpa_plan'])->sum();
          $sesuai = ($statusN['sesuai'] ?? 0) + ($statusN['sesuai_off'] ?? 0);
          $utama = [
              ['Kesesuaian roster', $dinilai ? round($sesuai * 100 / $dinilai, 1) : null, $sesuai.' dari '.$dinilai.' hari sesuai plan'],
              ['Kehadiran hari kerja', $t['kerja'] ? round($t['hadir'] * 100 / $t['kerja'], 1) : null, $t['hadir'].' dari '.$t['kerja'].' hari kerja terjadwal'],
              ['Coverage SAP lokasi', $t['tugas'] ? round($t['cover'] * 100 / $t['tugas'], 1) : null, $t['cover'].' dari '.$t['tugas'].' lokasi penugasan ter-SAP'],
          ];
          $hitung = [
              ['Perlu perhatian', ($statusN['tidak_hadir'] ?? 0) + ($statusN['masuk_off'] ?? 0), ($statusN['tidak_hadir'] ?? 0).' tidak hadir · '.($statusN['masuk_off'] ?? 0).' hadir saat off'],
              ['Total SAP', number_format($t['sap']), 'bulan ini s/d hari ini'],
              ['Site', $orang['site'], $orang['sid'].' · '.$orang['jabatan']],
          ];
      }
  @endphp
  <div class="sod-kotak sod-ringkas">
    @foreach ($utama as [$label, $p, $sub])
      <div class="sod-ring">
        <div class="sod-ring__label">{{ $label }}</div>
        <div class="sod-ring__angka">{{ $persen($p) }}</div>
        <div class="sod-bar"><span class="{{ $kelasPersen($p) }}" style="width: {{ min(100, (float) $p) }}%"></span></div>
        <div class="sod-ring__sub">{{ $sub }}</div>
      </div>
    @endforeach
    @foreach ($hitung as [$label, $angka, $sub])
      <div class="sod-ring">
        <div class="sod-ring__label">{{ $label }}</div>
        <div class="sod-ring__angka text-truncate">{{ $angka }}</div>
        <div class="sod-ring__sub">{{ $sub }}</div>
      </div>
    @endforeach
  </div>

  @if (! $orang)
    @php
        $perhatian = collect($data['personil'])->map(function (array $p): array {
            $n = collect($p['hari'])->countBy('status');

            return ['sid' => $p['sid'], 'nama' => $p['nama'], 'site' => $p['site'], 'absen' => $n['tidak_hadir'] ?? 0, 'off' => $n['masuk_off'] ?? 0];
        })->filter(fn (array $p): bool => $p['absen'] + $p['off'] > 0)
          ->sortByDesc(fn (array $p): int => $p['absen'] * 1000 + $p['off'])->take(5);
    @endphp
    <div class="sod-dua">
      <div class="sod-kotak">
        <div class="sod-judul">Tren harian</div>
        <p class="sod-sub-judul">Persentase kehadiran dan coverage SAP sampai hari ini.</p>
        <div id="sod-tren"></div>
      </div>
      <div class="sod-kotak">
        <div class="sod-judul">Paling perlu perhatian</div>
        <p class="sod-sub-judul mb-8">Klik nama untuk kalender orangnya.</p>
        @forelse ($perhatian as $p)
          <a href="{{ $query(['sid' => $p['sid']]) }}" class="sod-orang">
            <span><span class="sod-orang__nama">{{ $p['nama'] }}</span><small>{{ $p['site'] }} · {{ $p['off'] }} hari hadir saat off</small></span>
            <span class="sod-pil">{{ $p['absen'] }} tidak hadir</span>
          </a>
        @empty
          <p class="text-sm text-secondary-light mt-16 mb-0">Belum ada ketidaksesuaian bulan ini.</p>
        @endforelse
      </div>
    </div>
  @endif

  {{-- Kalender --}}
  <div class="sod-kotak">
    <div class="sod-kepala">
      <div>
        <div class="sod-judul">Kalender {{ $bulan->locale('id')->translatedFormat('F Y') }}{{ $orang ? ' · '.$orang['nama'] : '' }}</div>
        <p class="sod-sub-judul">{{ $orang ? 'Lokasi hijau/merah = sudah/belum ada SAP dari personil ini di hari itu.' : 'Persentase = coverage SAP lokasi penugasan. Klik tanggal untuk rincian per personil.' }}</p>
      </div>
      <div class="sod-legenda">
        @if ($orang)
          <span><i style="background:#BBF7D0"></i>Sesuai</span>
          <span><i style="background:#FECACA"></i>Tidak hadir</span>
          <span><i style="background:#FDE68A"></i>Hadir saat off</span>
          <span><i style="background:#E2E8F0"></i>Tanpa plan / rencana</span>
        @else
          <span><i style="background:#10B981"></i>&ge; 80%</span>
          <span><i style="background:#F59E0B"></i>50–79%</span>
          <span><i style="background:#EF4444"></i>&lt; 50%</span>
        @endif
      </div>
    </div>
    <div class="sod-grid">
      @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $nama)
        <div class="sod-head">{{ $nama }}</div>
      @endforeach
      @for ($i = 0; $i < $offset; $i++)
        <div class="sod-sel sod-luar"></div>
      @endfor
      @foreach ($data['hari'] as $tgl)
        @php
            $c = \Carbon\CarbonImmutable::parse($tgl);
            $depan = $tgl > $hariIni;
            $kelas = ($c->isSunday() ? ' sod-minggu' : '').($tgl === $hariIni ? ' sod-kini' : '');
        @endphp
          @if ($orang)
            @php $s = $orang['hari'][$tgl]; @endphp
            <div class="sod-sel sod-s-{{ $s['status'] }}{{ $kelas }}" title="{{ $statusLabel[$s['status']] }}">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="sod-tgl">{{ $c->day }}</span>
                @if ($s['kode'] !== null)
                  @php $warna = \App\Services\Dms\Roster\DmsRosterMasterService::KODE[$s['kode']][1] ?? 'E5E7EB'; @endphp
                  <span class="sod-kode" style="background:#{{ $warna }}">{{ $s['kode'] }}</span>
                @endif
              </div>
              @if (! $depan)
                <div class="sod-baris"><span>{{ $statusLabel[$s['status']] }}</span></div>
                <div class="sod-baris"><span>RFID · SAP</span><span>{{ $s['rfid'] > 0 ? '✓' : '–' }} · {{ $s['sap'] }}</span></div>
              @endif
              @foreach ($s['tugas'] as $tg)
                <div><span class="sod-chip {{ $depan ? 'depan' : ($tg['sap'] > 0 ? 'ya' : 'tidak') }}" title="{{ $tg['lokasi'] }}{{ $depan ? '' : ' · '.$tg['sap'].' SAP' }}">{{ $tg['lokasi'] }}{{ $depan || $tg['sap'] === 0 ? '' : ' ('.$tg['sap'].')' }}</span></div>
              @endforeach
            </div>
          @else
            @php
                $h = $data['harian'][$tgl];
                $p = $h['tugas'] ? $h['cover'] * 100 / $h['tugas'] : null;
                $warnaP = $p === null ? 'kosong' : $kelasPersen((float) $p);
            @endphp
            <div class="sod-sel sod-klik{{ $depan ? ' sod-depan' : '' }}{{ $kelas }}" data-tgl="{{ $tgl }}" tabindex="0" role="button" aria-label="Rincian {{ $c->format('d/m/Y') }}">
              <div class="d-flex justify-content-between align-items-center">
                <span class="sod-tgl">{{ $c->day }}</span>
                @if (! $depan)<span class="sod-persen {{ $warnaP }}">{{ $p === null ? '–' : round($p).'%' }}</span>@endif
              </div>
              @if (! $depan)
                <div class="sod-bar"><span class="{{ $warnaP }}" style="width: {{ (float) $p }}%"></span></div>
                <div class="sod-baris"><span>Hadir</span><span>{{ $h['hadir'] }}/{{ $h['kerja'] }}</span></div>
                <div class="sod-baris"><span>Lokasi</span><span>{{ $h['cover'] }}/{{ $h['tugas'] }}</span></div>
                <div class="sod-baris"><span>SAP</span><span>{{ number_format($h['sap']) }}</span></div>
                @if ($h['tidak_hadir'] + $h['masuk_off'] > 0)
                  <span class="sod-pil mt-4">{{ $h['tidak_hadir'] + $h['masuk_off'] }} tidak sesuai</span>
                @endif
              @else
                @php $rencana = collect($data['personil'])->filter(fn ($x) => $x['hari'][$tgl]['kerja']); @endphp
                <div class="mt-8">
                  <div class="sod-baris"><span>Terjadwal</span><span>{{ $rencana->count() }}</span></div>
                  <div class="sod-baris"><span>Lokasi</span><span>{{ $rencana->sum(fn ($x) => count($x['hari'][$tgl]['tugas'])) }}</span></div>
                </div>
              @endif
            </div>
          @endif
        @endforeach
    </div>
    <div class="text-xs text-secondary-light px-20 pb-12">Diperbarui {{ $data['dibuat'] }} · disimpan 10 menit</div>
  </div>

  {{-- Rincian per tanggal (mode tim) --}}
  @if (! $orang)
    <div class="modal fade" id="sod-modal" tabindex="-1" aria-labelledby="sod-detail-judul" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: min(1200px, 96vw)">
        <div class="modal-content radius-12">
          <div class="modal-header py-16 px-24">
            <div>
              <div class="sod-judul" id="sod-detail-judul">Rincian harian</div>
              <p class="sod-sub-judul" id="sod-detail-sub"></p>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body p-0">
            <div class="sod-saring px-24 py-12" role="group" aria-label="Saring personil">
              <button type="button" class="is-aktif" data-sod-saring="">Semua</button>
              <button type="button" data-sod-saring="beda">Hanya tidak sesuai</button>
            </div>
            <div class="table-responsive">
              <table class="table sod-detail mb-0">
                <thead>
                  <tr><th class="ps-24">Personil</th><th>Site</th><th>Shift</th><th>Status</th><th>RFID</th><th>SAP</th><th class="pe-24">Lokasi penugasan (jumlah SAP)</th></tr>
                </thead>
                <tbody id="sod-detail-isi"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endif
@endif
@endsection

@section('scripts')
@if ($data !== null && ! $orang)
@php
    $jsPersonil = array_map(static fn (array $p): array => ['sid' => $p['sid'], 'nama' => $p['nama'], 'site' => $p['site'], 'hari' => $p['hari']], $data['personil']);
    $jsUrlOrang = $query(['sid' => '__SID__']);
    $jsTren = [];
    foreach ($data['harian'] as $tgl => $h) {
        if ($tgl <= $hariIni) {
            $jsTren[] = [(int) substr($tgl, 8, 2), $h['kerja'] ? round($h['hadir'] * 100 / $h['kerja'], 1) : null, $h['tugas'] ? round($h['cover'] * 100 / $h['tugas'], 1) : null];
        }
    }
@endphp
<script>
(function () {
    'use strict';
    var personil = @json($jsPersonil);
    var label = @json($statusLabel);
    var hariIni = @json($hariIni);
    var urlOrang = @json($jsUrlOrang);
    var isi = document.getElementById('sod-detail-isi');
    var judul = document.getElementById('sod-detail-judul');
    var sub = document.getElementById('sod-detail-sub');
    var urut = { tidak_hadir: 0, masuk_off: 1, sesuai: 2, tanpa_plan: 3, rencana: 4, sesuai_off: 5 };

    function esc(t) {
        return String(t).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    var hanyaBeda = false, tglKini = '';

    function tampil(tgl) {
        tglKini = tgl;
        var depan = tgl > hariIni;
        var baris = personil
            .map(function (p) { return { p: p, s: p.hari[tgl] }; })
            .filter(function (x) { return x.s && (x.s.kode !== null || x.s.rfid > 0 || x.s.sap > 0); })
            .filter(function (x) { return !hanyaBeda || x.s.status === 'tidak_hadir' || x.s.status === 'masuk_off'; })
            .sort(function (a, b) { return (urut[a.s.status] - urut[b.s.status]) || a.p.nama.localeCompare(b.p.nama); });
        var d = new Date(tgl + 'T00:00:00');
        judul.textContent = 'Rincian ' + d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        sub.textContent = baris.length + (hanyaBeda ? ' personil tidak sesuai.' : ' personil punya plan atau aktivitas.') + (depan ? ' (rencana)' : '');
        if (!baris.length) {
            isi.innerHTML = '<tr><td colspan="7" class="text-center text-secondary-light py-24">' + (hanyaBeda ? 'Semua sesuai di tanggal ini.' : 'Tidak ada plan maupun aktivitas.') + '</td></tr>';
            return;
        }
        isi.innerHTML = baris.map(function (x) {
            var s = x.s;
            var lok = s.tugas.length ? s.tugas.map(function (t) {
                var k = depan ? 'depan' : (t.sap > 0 ? 'ya' : 'tidak');
                return '<span class="sod-chip ' + k + ' me-1">' + esc(t.lokasi) + (depan ? '' : ' (' + t.sap + ')') + '</span>';
            }).join('') : '<span class="text-secondary-light">–</span>';
            var warna = { sesuai: 'text-success-600', sesuai_off: 'text-success-600', tidak_hadir: 'text-danger-600', masuk_off: 'text-warning-600' }[s.status] || 'text-secondary-light';
            return '<tr>'
                + '<td class="ps-24"><a href="' + urlOrang.replace('__SID__', encodeURIComponent(x.p.sid)) + '" class="fw-semibold">' + esc(x.p.nama) + '</a><div class="text-xs text-secondary-light">' + esc(x.p.sid) + '</div></td>'
                + '<td>' + esc(x.p.site) + '</td>'
                + '<td>' + (s.kode ? esc(s.kode) : '–') + '</td>'
                + '<td class="' + warna + '">' + esc(label[s.status] || s.status) + '</td>'
                + '<td>' + (depan ? '–' : (s.rfid > 0 ? '✓' : '–')) + '</td>'
                + '<td>' + (depan ? '–' : s.sap) + '</td>'
                + '<td class="pe-24">' + lok + '</td>'
                + '</tr>';
        }).join('');
    }

    var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('sod-modal'));
    var saring = document.querySelectorAll('[data-sod-saring]');
    saring.forEach(function (b) {
        b.addEventListener('click', function () {
            hanyaBeda = b.dataset.sodSaring === 'beda';
            saring.forEach(function (x) { x.classList.toggle('is-aktif', x === b); });
            tampil(tglKini);
        });
    });
    document.querySelectorAll('.sod-sel[data-tgl]').forEach(function (el) {
        el.addEventListener('click', function () { tampil(el.dataset.tgl); modal.show(); });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); el.click(); }
        });
    });

    var tren = @json($jsTren);
    var wadah = document.getElementById('sod-tren');
    if (!tren.length) {
        wadah.innerHTML = '<p class="text-sm text-secondary-light mt-16 mb-0">Bulan ini belum berjalan.</p>';
    } else if (typeof ApexCharts !== 'undefined') {
        new ApexCharts(wadah, {
            chart: { type: 'area', height: 250, toolbar: { show: false }, zoom: { enabled: false } },
            series: [
                { name: 'Kehadiran', data: tren.map(function (t) { return t[1]; }) },
                { name: 'Coverage SAP', data: tren.map(function (t) { return t[2]; }) },
            ],
            xaxis: { categories: tren.map(function (t) { return t[0]; }), tooltip: { enabled: false } },
            yaxis: { min: 0, max: 100, tickAmount: 4, labels: { formatter: function (v) { return Math.round(v) + '%'; } } },
            colors: ['#6366F1', '#10B981'],
            stroke: { width: 2, curve: 'smooth' },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.18, opacityTo: 0.02 } },
            dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left' },
            grid: { borderColor: '#EEF2F7' },
            tooltip: { x: { formatter: function (v) { return 'Tanggal ' + v; } } },
        }).render();
    }
})();
</script>
@endif
@endsection
