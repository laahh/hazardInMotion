{{-- Tab Time off: hari cuti / sakit / izin dari kode roster CT, S, I (roster disetujui). Dimuat lewat AJAX.
     Tanpa perusahaan terpilih: jumlah per perusahaan saja (ringan); detail per orang setelah memilih perusahaan. --}}
@php
  $angka = static fn (int $n): string => number_format($n, 0, ',', '.');
  $label = \App\Services\Dms\Roster\DmsRosterPeopleService::LABEL_KODE;
  $hariIni = now()->toDateString();
@endphp
<div class="rov-kartu">
  <div class="ovp-kepala">
    <div>
      <div class="rov-kartu__judul">Time off</div>
      <p class="rov-kartu__sub">Cuti, sakit, dan izin dari roster yang disetujui, {{ $bulan->locale('id')->translatedFormat('F Y') }}.
        {{ $pt === '' ? 'Pilih satu perusahaan untuk melihat kalender per orang.' : '' }}
        {{ $pt === '' && ($dept ?? '') !== '' ? 'Filter departemen berlaku setelah satu perusahaan dipilih.' : '' }}</p>
    </div>
    <div class="ovp-unduh">
      <label for="tofBulan">Bulan</label>
      <input type="month" id="tofBulan" name="bulan" form="tofFilter" value="{{ $bulan->format('Y-m') }}" class="form-control form-control-sm" data-ovt-auto>
    </div>
  </div>

  <form class="ovp-filter tof-filter ovt-filter" id="tofFilter" data-ovt-form="time-off">
    @include('dms.roster-master._ovt-filter')
  </form>

  @if (! $tersedia)
    <div class="p-24 text-center text-secondary-light">Data karyawan aktif tidak bisa dibaca: ClickHouse OBDS tidak terjangkau dari server ini.</div>
  @elseif ($data === null)
    {{-- Semua perusahaan: peringkat jumlah hari tidak masuk per perusahaan (nama sesuai file roster). --}}
    @if ($perPt === [])
      <div class="p-24 text-center text-secondary-light">Tidak ada hari cuti, sakit, atau izin di roster disetujui pada bulan ini.</div>
    @else
      <div class="table-responsive">
        <table class="table mb-0 ovt-tabel ovp-tabel">
          <thead>
            <tr>
              <th class="ps-24">Perusahaan (di roster)</th>
              <th class="text-end">Orang</th>
              @foreach ($label as $k => $l)<th class="text-end">{{ $l }} ({{ $k }})</th>@endforeach
              <th class="text-end pe-24">Total hari</th>
            </tr>
          </thead>
          <tbody>
            @foreach (array_slice($perPt, 0, 50) as $r)
              <tr>
                <td class="ps-24 text-sm">{{ $r['perusahaan'] }}</td>
                <td class="text-end">{{ $angka($r['orang']) }}</td>
                @foreach ($label as $k => $l)<td class="text-end">{{ $angka($r[$k]) }}</td>@endforeach
                <td class="text-end fw-semibold pe-24">{{ $angka($r['total']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @if (count($perPt) > 50)
        <p class="text-xs text-secondary-light px-24 py-12 mb-0">Menampilkan 50 perusahaan teratas dari {{ $angka(count($perPt)) }}.</p>
      @endif
    @endif
  @else
    @php $orang = $data['orang']; @endphp
    <div class="tof-ringkas">
      <div class="tof-angka"><span>Orang tidak masuk</span><b>{{ $angka(count($orang)) }}</b><small>dari {{ $angka($populasi) }} karyawan</small></div>
      @foreach ($label as $k => $l)
        <div class="tof-angka"><span><i class="tof-titik is-{{ strtolower($k) }}"></i>Hari {{ strtolower($l) }}</span><b>{{ $angka($data['total'][$k] ?? 0) }}</b><small>kode {{ $k }}</small></div>
      @endforeach
    </div>

    @if ($orang === [])
      <div class="p-24 text-center text-secondary-light">Tidak ada hari cuti, sakit, atau izin di roster disetujui pada bulan ini untuk filter ini.</div>
    @else
      @php
        $perHari = [];
        foreach ($orang as $o) {
            foreach ($o['hari'] as $tgl => $kode) {
                $perHari[$tgl] = ($perHari[$tgl] ?? 0) + 1;
            }
        }
        $puncak = max([1, ...array_values($perHari)]);
        $tampilAwal = 20;
      @endphp
      <div class="table-responsive tof-gulir">
        <table class="ovt-kal tof-kal">
          <thead>
            <tr class="tof-grafik">
              <th class="ovt-kal__nama">Orang tidak masuk per hari</th>
              @foreach ($tanggal as $t)
                @php $n = $perHari[$t->toDateString()] ?? 0; @endphp
                <th title="{{ $t->format('d/m') }}: {{ $n }} orang"><div class="tof-batang"><em>{{ $n ?: '' }}</em><span style="height: {{ round($n / $puncak * 40) }}px"></span></div></th>
              @endforeach
              <th></th>
            </tr>
            <tr>
              <th class="ovt-kal__nama">Karyawan</th>
              @foreach ($tanggal as $t)
                <th class="{{ $t->isWeekend() ? 'is-libur' : '' }} {{ $t->toDateString() === $hariIni ? 'is-kini' : '' }}" title="{{ $t->locale('id')->translatedFormat('l, d F Y') }}">{{ $t->day }}</th>
              @endforeach
              <th class="ovt-kal__jml">Hari</th>
            </tr>
          </thead>
          <tbody>
            @foreach (array_slice($orang, 0, 200) as $i => $o)
              @php $asal = $o['departemen'] !== '' ? $o['departemen'] : $o['perusahaan']; @endphp
              <tr @class(['d-none' => $i >= $tampilAwal])>
                <td class="ovt-kal__nama">
                  <div class="ovp-utama">{{ $o['nama'] ?: $o['sid'] }}</div>
                  <div class="ovp-kedua tof-asal" title="{{ $asal }}">{{ $o['sid'] }} · {{ $asal }}</div>
                </td>
                @foreach ($tanggal as $t)
                  @php $kode = $o['hari'][$t->toDateString()] ?? null; @endphp
                  <td class="{{ $kode ? 'is-'.strtolower($kode) : '' }} {{ $t->isWeekend() ? 'is-libur' : '' }}" @if ($kode) title="{{ $label[$kode] }} · {{ $t->format('d/m') }}" @endif>{{ $kode ?? '' }}</td>
                @endforeach
                <td class="ovt-kal__jml">{{ array_sum($o['jumlah']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="rov-halaman">
        <span>Urut dari hari tidak masuk terbanyak · {{ $angka(count($orang)) }} orang{{ count($orang) > 200 ? ' (maks. 200 ditampilkan, persempit dengan filter)' : '' }}</span>
        @if (count($orang) > $tampilAwal)<button type="button" data-tof-semua>Tampilkan semua</button>@endif
      </div>

      <div class="tof-dept">
        <div class="rov-kartu__judul px-24 py-16">Per departemen</div>
        <div class="table-responsive">
          <table class="table mb-0 ovt-tabel ovp-tabel">
            <thead><tr><th class="ps-24">Departemen</th><th class="text-end">Orang tidak masuk</th><th class="text-end">Karyawan</th><th class="text-end pe-24">Total hari</th></tr></thead>
            <tbody>
              @foreach (array_slice($data['per_departemen'], 0, 30) as $d)
                <tr>
                  <td class="ps-24">{{ $d['nama'] }}</td>
                  <td class="text-end">{{ $angka($d['tidak_masuk']) }}</td>
                  <td class="text-end text-secondary-light">{{ $angka($d['karyawan']) }}</td>
                  <td class="text-end fw-semibold pe-24">{{ $angka($d['hari']) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif
  @endif
</div>
