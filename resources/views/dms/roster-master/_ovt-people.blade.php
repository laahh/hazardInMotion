{{-- Tab People: direktori karyawan aktif + status roster. Dimuat lewat AJAX (dms.master-roster.overview.people). --}}
@php $angka = static fn (int $n): string => number_format($n, 0, ',', '.'); @endphp
<div class="rov-kartu">
  <div class="ovp-kepala">
    <div>
      <div class="rov-kartu__judul">People</div>
      <p class="rov-kartu__sub">{{ $tersedia ? $angka($total).' karyawan aktif cocok dengan filter' : 'Direktori karyawan aktif' }}</p>
    </div>
    @if ($tersedia)
      {{-- Bulan hanya untuk isi Excel; ganti bulan langsung memuat ulang supaya tautannya ikut. --}}
      <div class="ovp-unduh">
        <label for="ovpBulan">Jadwal bulan</label>
        <input type="month" id="ovpBulan" name="bulan" form="ovpFilter" value="{{ $bulan->format('Y-m') }}" class="form-control form-control-sm" data-ovt-auto>
        <a href="{{ route('dms.master-roster.overview.people.unduh', array_filter(['pt' => $pt, 'site' => $site, 'dept' => $dept, 'q' => $cari, 'bulan' => $bulan->format('Y-m')])) }}"
           class="btn btn-sm btn-outline-primary-600 radius-8 d-inline-flex align-items-center gap-1"
           title="Download {{ $angka($total) }} karyawan beserta jadwal roster {{ $bulan->locale('id')->translatedFormat('F Y') }}">
          <iconify-icon icon="solar:file-download-bold"></iconify-icon>Excel
        </a>
      </div>
    @endif
  </div>

  <form class="ovp-filter ovt-filter" id="ovpFilter" data-ovt-form="people">
    @include('dms.roster-master._ovt-filter')
    <div>
      <label class="form-label text-sm fw-medium mb-4">Cari</label>
      <div class="d-flex gap-8">
        <input type="search" name="q" value="{{ $cari }}" class="form-control form-control-sm" placeholder="SID, nama, departemen…">
        <button type="submit" class="btn btn-sm btn-primary-600 px-16">Cari</button>
      </div>
    </div>
  </form>

  @if (! $tersedia)
    <div class="p-24 text-center text-secondary-light">Data karyawan aktif tidak bisa dibaca: ClickHouse OBDS (koneksi <code>clickhouse_obds</code>) tidak terjangkau dari server ini.</div>
  @else
    <div class="table-responsive">
      <table class="table mb-0 ovt-tabel ovp-tabel">
        <thead>
          <tr>
            <th class="ps-24">Karyawan</th>
            <th>{{ $pt === '' ? 'Perusahaan · Site' : 'Site' }}</th>
            <th>Departemen</th>
            <th>Jabatan</th>
            <th>Permit</th>
            <th class="pe-24">Roster</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($baris as $k)
            @php
              $st = $statusSid[$k['sid']] ?? null;
              [$kelas, $teks] = match (true) {
                  $st === null => ['is-belum', 'Belum ada'],
                  $st['otomatis'] => ['is-oto', 'Otomatis'],
                  $st['disetujui'] => ['is-sudah', 'Disetujui'],
                  default => ['is-menunggu', 'Menunggu approval'],
              };
              $inisial = mb_strtoupper(implode('', array_map(static fn (string $w): string => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim((string) $k['nama']), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 2))));
              $site_ = $k['site'] !== '' && $k['site'] !== '-' ? $k['site'] : 'Tanpa site';
              $lolos = strtoupper($k['permit']) === 'PASSED';
            @endphp
            <tr>
              <td class="ps-24">
                <div class="ovp-orang">
                  <span class="ovp-avatar" aria-hidden="true">{{ $inisial ?: '—' }}</span>
                  <div>
                    <div class="ovp-utama">{{ $k['nama'] ?: '—' }}</div>
                    <div class="ovp-kedua">{{ $k['sid'] }}@if ($k['mulai']) · mulai {{ \Carbon\CarbonImmutable::parse($k['mulai'])->format('d/m/Y') }}@endif</div>
                  </div>
                </div>
              </td>
              <td>
                @if ($pt === '')
                  <div>{{ $k['perusahaan'] }}</div>
                  <div class="ovp-kedua">{{ $site_ }}</div>
                @else
                  <span class="text-nowrap">{{ $site_ }}</span>
                @endif
              </td>
              <td>
                <div>{{ $k['departemen'] !== '' ? $k['departemen'] : '—' }}</div>
                @if ($k['divisi'] !== '')<div class="ovp-kedua">{{ $k['divisi'] }}</div>@endif
              </td>
              <td>
                <div>{{ $k['fungsional'] !== '' ? $k['fungsional'] : ($k['jabatan'] ?: '—') }}</div>
                @if ($k['fungsional'] !== '' && $k['jabatan'] !== '')<div class="ovp-kedua">{{ $k['jabatan'] }}</div>@endif
              </td>
              <td>
                @if ($k['permit'] !== '')
                  <span class="ovp-permit {{ $lolos ? 'is-lolos' : 'is-gagal' }}"><iconify-icon icon="{{ $lolos ? 'solar:check-circle-bold' : 'solar:danger-circle-bold' }}"></iconify-icon>{{ ucfirst(mb_strtolower($k['permit'])) }}</span>
                @else
                  <span class="ovp-kedua">—</span>
                @endif
              </td>
              <td class="pe-24"><span class="ovt-pil {{ $kelas }}">{{ $teks }}</span></td>
            </tr>
          @empty
            <tr><td colspan="6" class="p-24 text-center text-secondary-light">Tidak ada karyawan yang cocok dengan filter ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @php $jumlahHal = max(1, (int) ceil($total / $perHalaman)); @endphp
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-12 px-24 py-16 ovt-kaki">
      <span class="text-sm text-secondary-light">{{ $angka($total === 0 ? 0 : ($halaman - 1) * $perHalaman + 1) }}–{{ $angka(min($total, $halaman * $perHalaman)) }} dari {{ $angka($total) }} karyawan</span>
      @if ($jumlahHal > 1)
        <div class="d-flex gap-8">
          @if ($halaman > 1)
            <button type="button" class="btn btn-sm btn-outline-neutral" data-ovt-hal="{{ $halaman - 1 }}">‹ Sebelumnya</button>
          @endif
          <span class="text-sm align-self-center">Halaman {{ $halaman }} / {{ $jumlahHal }}</span>
          @if ($halaman < $jumlahHal)
            <button type="button" class="btn btn-sm btn-outline-neutral" data-ovt-hal="{{ $halaman + 1 }}">Berikutnya ›</button>
          @endif
        </div>
      @endif
    </div>
  @endif
</div>
