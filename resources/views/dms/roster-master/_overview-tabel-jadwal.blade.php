{{-- Tab Jadwal & masa berlaku: periode roster per perusahaan; jadwal dibuka per baris. --}}
@php
  $fmt = static fn ($t, string $f = 'd/m/Y') => \Carbon\CarbonImmutable::parse($t)->format($f);
  $angka = static fn (int $n) => number_format($n, 0, ',', '.');
  $ikonStatus = ['berlaku' => 'solar:check-circle-bold', 'segera' => 'solar:danger-triangle-bold', 'berakhir' => 'solar:history-bold', 'belum' => 'solar:calendar-bold'];
@endphp
@if ($perusahaan === [])
  <div class="p-24 text-center text-secondary-light">
    Belum ada perusahaan yang meng-upload roster.
    <a href="{{ route('dms.master-roster.upload') }}" class="text-primary-600 fw-semibold">Upload roster</a>
  </div>
@else
  <div class="rov-cak-alat">
    <div class="rov-cak-saring" role="group" aria-label="Saring masa berlaku">
      <button type="button" class="is-aktif" data-jdw-status="">Semua</button>
      <button type="button" data-jdw-status="segera">Segera habis</button>
      <button type="button" data-jdw-status="berlaku">Berlaku</button>
      <button type="button" data-jdw-status="belum">Belum mulai</button>
      <button type="button" data-jdw-status="berakhir">Berakhir</button>
    </div>
    <div class="rov-cak-filter">
      <input type="search" class="form-control form-control-sm rov-cak-cari" placeholder="Cari perusahaan / site…" data-jdw-cari aria-label="Cari perusahaan atau site">
    </div>
  </div>
    <div class="table-responsive">
      <table class="table ro-pt-tabel">
        <thead>
          <tr>
            <th class="ps-24">Perusahaan</th>
            <th>Karyawan</th>
            <th>Roster</th>
            <th style="min-width:220px">
              Periode jadwal
              <div class="rov-sumbu"><span>{{ $ringkas['rentang_awal']->format('d/m/y') }}</span><span>{{ $ringkas['rentang_akhir']->format('d/m/y') }}</span></div>
            </th>
            <th>Status</th>
            <th class="pe-24 text-end">Jadwal</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($perusahaan as $i => $p)
            @php $dibuka = $buka === $p['perusahaan']; $idPanel = 'roPt'.$i; @endphp
            <tr class="{{ $dibuka ? 'is-buka' : '' }}" data-status="{{ $p['status'] }}" data-nama="{{ $p['perusahaan'] }}" data-ro-baris="{{ $idPanel }}" data-ro-cari="{{ mb_strtolower($p['perusahaan'].' '.implode(' ', $p['ejaan'] ?? []).' '.implode(' ', $p['site'])) }}">
              <td class="ps-24">
                <div class="ro-pt-nama">{{ $p['perusahaan'] }}</div>
                <div class="ro-pt-site">{{ $p['site'] === [] ? '—' : implode(' · ', $p['site']) }}</div>
              </td>
              <td>
                <span class="rov-angka">{{ $angka($p['karyawan']) }}</span>
                <div class="rov-minibar" title="{{ $angka($p['karyawan']) }} karyawan"><span style="width: {{ $p['karyawan_persen'] }}%"></span></div>
              </td>
              <td>
                <div class="d-flex flex-column align-items-start gap-1">
                  @if ($p['disetujui'])<span class="rov-badge is-ok"><iconify-icon icon="solar:check-circle-linear"></iconify-icon>{{ $p['disetujui'] }} disetujui</span>@endif
                  @if ($p['menunggu'])<span class="rov-badge is-tunggu"><iconify-icon icon="solar:hourglass-linear"></iconify-icon>{{ $p['menunggu'] }} menunggu</span>@endif
                </div>
              </td>
              <td>
                <div class="rov-waktu" title="{{ $fmt($p['dari']) }} – {{ $fmt($p['sampai']) }}">
                  <span class="rov-waktu__bar is-{{ $p['status'] }}" style="left: {{ $p['bar_kiri'] }}%; width: {{ $p['bar_lebar'] }}%"></span>
                  @if ($ringkas['hari_ini_persen'] !== null)<span class="rov-waktu__kini" style="left: calc({{ $ringkas['hari_ini_persen'] }}% - 1px)"></span>@endif
                </div>
                <div class="rov-waktu__tgl"><span>{{ $fmt($p['dari']) }}</span><span>{{ $fmt($p['sampai']) }}</span></div>
              </td>
              <td>
                <span class="rov-status is-{{ $p['status'] }}"><iconify-icon icon="{{ $ikonStatus[$p['status']] }}"></iconify-icon>{{ $p['status_label'] }}</span>
                <div class="rov-upload">Upload terakhir {{ $p['terakhir'] ? $fmt($p['terakhir'], 'd/m/Y H:i') : '—' }}</div>
              </td>
              <td class="pe-24 text-end">
                <button class="ro-sc-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $idPanel }}"
                        aria-expanded="{{ $dibuka ? 'true' : 'false' }}" aria-controls="{{ $idPanel }}">
                  <iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon>
                  Lihat jadwal
                </button>
              </td>
            </tr>
            <tr class="ro-pt-detail">
              <td colspan="6">
                <div class="collapse {{ $dibuka ? 'show' : '' }}" id="{{ $idPanel }}"
                     data-ro-url="{{ route('dms.master-roster.overview.jadwal', ['pt' => $p['perusahaan']], absolute: false) }}">
                  <div class="ro-sc-detail" data-ro-isi>
                    <div class="ro-memuat">Memuat jadwal…</div>
                  </div>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  <div class="p-24 text-center text-secondary-light d-none" data-jdw-kosong>Tidak ada perusahaan yang cocok.</div>
  <div data-jdw-halaman></div>
@endif
