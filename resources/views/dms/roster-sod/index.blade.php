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
  .sod-kartu { border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px 16px; background: #fff; height: 100%; }
  .sod-kartu .sod-angka { font-size: 22px; font-weight: 700; line-height: 1.2; color: #111827; }
  .sod-kartu .sod-label { font-size: 12px; color: #6b7280; }
  .sod-kartu .sod-sub { font-size: 11px; color: #9ca3af; }
  .sod-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; }
  .sod-head { font-size: 12px; font-weight: 600; color: #6b7280; text-align: center; padding: 4px 0; }
  .sod-sel { min-height: 112px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 6px 8px; background: #fff; font-size: 11px; position: relative; }
  .sod-sel.sod-klik { cursor: pointer; }
  .sod-sel.sod-klik:hover { border-color: #487fff; box-shadow: 0 0 0 2px rgba(72,127,255,.15); }
  .sod-sel.sod-pilih { border-color: #487fff; box-shadow: 0 0 0 2px rgba(72,127,255,.3); }
  .sod-sel.sod-luar { background: transparent; border-style: dashed; }
  .sod-sel.sod-depan { background: #f9fafb; }
  .sod-sel.sod-kini { border-color: #111827; }
  .sod-tgl { font-weight: 700; font-size: 13px; color: #111827; }
  .sod-minggu .sod-tgl { color: #c00000; }
  .sod-baris { display: flex; justify-content: space-between; gap: 4px; color: #374151; line-height: 1.5; }
  .sod-baris span:last-child { font-weight: 600; }
  .sod-lencana { position: absolute; top: 6px; right: 8px; font-size: 11px; font-weight: 700; padding: 1px 6px; border-radius: 6px; }
  .sod-c-baik { background: #dcfce7; color: #166534; }
  .sod-c-sedang { background: #fef9c3; color: #854d0e; }
  .sod-c-buruk { background: #fee2e2; color: #991b1b; }
  .sod-c-kosong { background: #f3f4f6; color: #6b7280; }
  .sod-s-sesuai, .sod-s-sesuai_off { background: #f0fdf4; }
  .sod-s-tidak_hadir { background: #fef2f2; }
  .sod-s-masuk_off { background: #fffbeb; }
  .sod-s-tanpa_plan { background: #f9fafb; }
  .sod-kode { display: inline-block; font-weight: 700; padding: 0 6px; border-radius: 4px; font-size: 11px; }
  .sod-chip { display: inline-block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 10px; border-radius: 4px; padding: 0 5px; margin: 1px 0; }
  .sod-chip.ya { background: #dcfce7; color: #166534; }
  .sod-chip.tidak { background: #fee2e2; color: #991b1b; }
  .sod-chip.depan { background: #e0e7ff; color: #3730a3; }
  .sod-legenda span { display: inline-flex; align-items: center; gap: 4px; margin-right: 12px; font-size: 12px; color: #4b5563; }
  .sod-legenda i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; }
  .sod-detail td, .sod-detail th { font-size: 12px; vertical-align: top; }
  @media (max-width: 991px) { .sod-sel { min-height: 90px; font-size: 10px; } }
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
<div class="card radius-8 border-0 shadow-sm mb-20">
  <div class="card-body py-16 px-24">
    <form method="GET" action="{{ route('dms.roster-sod', absolute: false) }}" class="d-flex flex-wrap align-items-end gap-3">
      <div>
        <label class="form-label text-sm mb-4">Bulan</label>
        <div class="d-flex align-items-center gap-1">
          <a href="{{ $query(['bulan' => $bulan->subMonthNoOverflow()->format('Y-m')]) }}" class="btn btn-sm btn-outline-secondary" title="Bulan sebelumnya">&lsaquo;</a>
          <input type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" class="form-control form-control-sm" style="width: 150px" onchange="this.form.submit()">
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
      @if ($data !== null)
        <div class="ms-auto text-xs text-secondary-light">Diperbarui {{ $data['dibuat'] }} · disimpan 10 menit</div>
      @endif
    </form>
  </div>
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
      $r = $orang === null ? $ring : null;
      $t = $orang['total'] ?? null;
  @endphp
  <div class="row g-3 mb-20">
    @if ($orang === null)
      @foreach ([
          ['Personil SOD', number_format($r['personil']), $site !== '' ? 'Site '.$site : 'Semua site'],
          ['Kesesuaian roster', $persen($r['persen_sesuai']), number_format($r['sesuai']).' / '.number_format($r['dinilai']).' hari-orang sesuai plan'],
          ['Kehadiran hari kerja', $persen($r['persen_hadir']), number_format($r['hadir']).' / '.number_format($r['kerja']).' hari kerja terjadwal'],
          ['Coverage SAP lokasi', $persen($r['persen_cover']), number_format($r['cover']).' / '.number_format($r['tugas']).' lokasi penugasan ter-SAP'],
          ['Total SAP', number_format($r['sap']), number_format($r['sap_tugas']).' di lokasi penugasan'],
          ['Perlu perhatian', number_format($r['tidak_hadir'] + $r['masuk_off']), number_format($r['tidak_hadir']).' tidak hadir · '.number_format($r['masuk_off']).' hadir saat off · '.number_format($r['tanpa_plan']).' tanpa plan'],
      ] as [$label, $angka, $sub])
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sod-kartu">
            <div class="sod-label">{{ $label }}</div>
            <div class="sod-angka">{{ $angka }}</div>
            <div class="sod-sub">{{ $sub }}</div>
          </div>
        </div>
      @endforeach
    @else
      @php
          $statusN = collect($orang['hari'])->countBy('status');
          $dinilai = $statusN->except(['rencana', 'tanpa_plan'])->sum();
          $sesuai = ($statusN['sesuai'] ?? 0) + ($statusN['sesuai_off'] ?? 0);
      @endphp
      @foreach ([
          ['Personil', $orang['nama'], $orang['sid'].' · '.$orang['site'].' · '.$orang['jabatan']],
          ['Kesesuaian roster', $persen($dinilai ? round($sesuai * 100 / $dinilai, 1) : null), $sesuai.' / '.$dinilai.' hari sesuai plan'],
          ['Kehadiran hari kerja', $persen($t['kerja'] ? round($t['hadir'] * 100 / $t['kerja'], 1) : null), $t['hadir'].' / '.$t['kerja'].' hari kerja terjadwal'],
          ['Coverage SAP lokasi', $persen($t['tugas'] ? round($t['cover'] * 100 / $t['tugas'], 1) : null), $t['cover'].' / '.$t['tugas'].' lokasi penugasan ter-SAP'],
          ['Total SAP', number_format($t['sap']), 'bulan ini s/d hari ini'],
          ['Perlu perhatian', ($statusN['tidak_hadir'] ?? 0) + ($statusN['masuk_off'] ?? 0), ($statusN['tidak_hadir'] ?? 0).' tidak hadir · '.($statusN['masuk_off'] ?? 0).' hadir saat off · '.($statusN['tanpa_plan'] ?? 0).' tanpa plan'],
      ] as [$label, $angka, $sub])
        <div class="col-6 col-md-4 col-xl-2">
          <div class="sod-kartu">
            <div class="sod-label">{{ $label }}</div>
            <div class="sod-angka text-truncate" title="{{ $angka }}">{{ $angka }}</div>
            <div class="sod-sub">{{ $sub }}</div>
          </div>
        </div>
      @endforeach
    @endif
  </div>

  {{-- Kalender --}}
  <div class="card radius-8 border-0 shadow-sm mb-20">
    <div class="card-header border-bottom bg-base py-16 px-24 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h6 class="text-lg fw-semibold mb-4">Kalender {{ $bulan->locale('id')->translatedFormat('F Y') }}{{ $orang ? ' · '.$orang['nama'] : '' }}</h6>
        <p class="text-sm text-secondary-light mb-0">
          @if ($orang)
            Shift dari roster disetujui; hijau/merah = lokasi penugasan sudah/belum ada SAP dari personil ini di hari itu.
          @else
            Lencana = coverage SAP lokasi penugasan hari itu. Klik tanggal untuk rincian per personil.
          @endif
        </p>
      </div>
      <div class="sod-legenda">
        @if ($orang)
          <span><i style="background:#f0fdf4;border:1px solid #bbf7d0"></i>Sesuai</span>
          <span><i style="background:#fef2f2;border:1px solid #fecaca"></i>Tidak hadir</span>
          <span><i style="background:#fffbeb;border:1px solid #fde68a"></i>Hadir saat off</span>
          <span><i style="background:#f9fafb;border:1px solid #e5e7eb"></i>Tanpa plan / rencana</span>
        @else
          <span><i class="sod-c-baik"></i>&ge; 80%</span>
          <span><i class="sod-c-sedang"></i>50–79%</span>
          <span><i class="sod-c-buruk"></i>&lt; 50%</span>
          <span><i class="sod-c-kosong"></i>Tanpa penugasan</span>
        @endif
      </div>
    </div>
    <div class="card-body p-16">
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
            @php $h = $data['harian'][$tgl]; @endphp
            <div class="sod-sel sod-klik{{ $depan ? ' sod-depan' : '' }}{{ $kelas }}" data-tgl="{{ $tgl }}" tabindex="0" role="button" aria-label="Rincian {{ $c->format('d/m/Y') }}">
              <span class="sod-tgl">{{ $c->day }}</span>
              @if (! $depan)
                <span class="sod-lencana {{ $kelasCover($h['cover'], $h['tugas']) }}">{{ $h['tugas'] ? round($h['cover'] * 100 / $h['tugas']).'%' : '–' }}</span>
                <div class="mt-4">
                  <div class="sod-baris"><span>Hadir</span><span>{{ $h['hadir'] }}/{{ $h['kerja'] }}</span></div>
                  <div class="sod-baris"><span>Lokasi ter-SAP</span><span>{{ $h['cover'] }}/{{ $h['tugas'] }}</span></div>
                  <div class="sod-baris"><span>SAP</span><span>{{ number_format($h['sap']) }}</span></div>
                  @if ($h['tidak_hadir'] + $h['masuk_off'] > 0)
                    <div class="sod-baris text-danger-600"><span>Tdk sesuai</span><span>{{ $h['tidak_hadir'] + $h['masuk_off'] }}</span></div>
                  @endif
                </div>
              @else
                @php
                    $rencana = collect($data['personil'])->filter(fn ($p) => $p['hari'][$tgl]['kerja']);
                @endphp
                <div class="mt-4 text-secondary-light">
                  <div class="sod-baris"><span>Terjadwal</span><span>{{ $rencana->count() }}</span></div>
                  <div class="sod-baris"><span>Lokasi</span><span>{{ $rencana->sum(fn ($p) => count($p['hari'][$tgl]['tugas'])) }}</span></div>
                </div>
              @endif
            </div>
          @endif
        @endforeach
      </div>
    </div>
  </div>

  {{-- Rincian per tanggal (mode tim) --}}
  @if (! $orang)
    <div class="card radius-8 border-0 shadow-sm" id="sod-detail-kartu">
      <div class="card-header border-bottom bg-base py-16 px-24">
        <h6 class="text-lg fw-semibold mb-0" id="sod-detail-judul">Rincian harian</h6>
        <p class="text-sm text-secondary-light mb-0" id="sod-detail-sub">Klik salah satu tanggal di kalender.</p>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table sod-detail mb-0">
            <thead>
              <tr><th>Personil</th><th>Site</th><th>Shift</th><th>Status</th><th>RFID</th><th>SAP</th><th>Lokasi penugasan (jumlah SAP)</th></tr>
            </thead>
            <tbody id="sod-detail-isi"><tr><td colspan="7" class="text-center text-secondary-light py-24">Belum ada tanggal dipilih.</td></tr></tbody>
          </table>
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

    function tampil(tgl) {
        var depan = tgl > hariIni;
        var baris = personil
            .map(function (p) { return { p: p, s: p.hari[tgl] }; })
            .filter(function (x) { return x.s && (x.s.kode !== null || x.s.rfid > 0 || x.s.sap > 0); })
            .sort(function (a, b) { return (urut[a.s.status] - urut[b.s.status]) || a.p.nama.localeCompare(b.p.nama); });
        var d = new Date(tgl + 'T00:00:00');
        judul.textContent = 'Rincian ' + d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        sub.textContent = baris.length + ' personil punya plan atau aktivitas hari ini.' + (depan ? ' (rencana)' : '');
        if (!baris.length) {
            isi.innerHTML = '<tr><td colspan="7" class="text-center text-secondary-light py-24">Tidak ada plan maupun aktivitas.</td></tr>';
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
                + '<td><a href="' + urlOrang.replace('__SID__', encodeURIComponent(x.p.sid)) + '" class="fw-semibold">' + esc(x.p.nama) + '</a><div class="text-xs text-secondary-light">' + esc(x.p.sid) + '</div></td>'
                + '<td>' + esc(x.p.site) + '</td>'
                + '<td>' + (s.kode ? esc(s.kode) : '–') + '</td>'
                + '<td class="' + warna + '">' + esc(label[s.status] || s.status) + '</td>'
                + '<td>' + (depan ? '–' : (s.rfid > 0 ? '✓' : '–')) + '</td>'
                + '<td>' + (depan ? '–' : s.sap) + '</td>'
                + '<td>' + lok + '</td>'
                + '</tr>';
        }).join('');
    }

    var sel = document.querySelectorAll('.sod-sel[data-tgl]');
    function pilih(el) {
        sel.forEach(function (x) { x.classList.remove('sod-pilih'); });
        el.classList.add('sod-pilih');
        tampil(el.dataset.tgl);
    }
    sel.forEach(function (el) {
        el.addEventListener('click', function () {
            pilih(el);
            document.getElementById('sod-detail-kartu').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); el.click(); }
        });
    });
    // Tanpa klik: tampilkan hari ini (bila di bulan ini) atau tanggal terakhir.
    var awal = document.querySelector('.sod-sel[data-tgl="' + hariIni + '"]') || sel[sel.length - 1];
    if (awal) { pilih(awal); }
})();
</script>
@endif
@endsection
