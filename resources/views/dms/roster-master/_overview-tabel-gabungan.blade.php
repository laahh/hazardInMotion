{{-- Tab Gabungan: satu baris per perusahaan aktif = cakupan + masa berlaku rosternya. --}}
@php $periode = array_column($perusahaan, null, 'perusahaan'); @endphp
<div class="table-responsive">
  <table class="table ro-pt-tabel">
    <thead>
      <tr>
        <th class="ps-24">Perusahaan</th>
        <th>Status upload</th>
        <th class="text-end">Aktif</th>
        <th>Sudah di roster</th>
        <th class="text-end">Kurang</th>
        <th>Masa berlaku</th>
        <th class="pe-24 text-end"><span class="visually-hidden">Aksi</span></th>
      </tr>
    </thead>
    <tbody>
      @foreach ($daftar as $p)
        @php
          $j = $periode[$p['nama']] ?? null;
          $kurang = (int) ($p['kurang'] ?? 0);
          $terisi = $p['karyawan'] > 0 ? max(0, $p['karyawan'] - $kurang) / $p['karyawan'] * 100 : 0;
        @endphp
        <tr data-gab-baris="{{ $p['nama'] }}">
          <td class="ps-24"><div class="ro-pt-nama">{{ $p['nama'] }}</div></td>
          <td><span class="rov-cak-status is-{{ $p['status'] }}"><iconify-icon icon="{{ $ikon[$p['status']] }}"></iconify-icon>{{ $label[$p['status']] }}</span></td>
          <td class="text-end"><span class="rov-angka" data-gab="aktif">{{ $angka($p['karyawan']) }}</span></td>
          <td>
            <div class="rov-gab-bar">
              <span class="rov-cak-rate"><span class="is-sudah" data-gab="bar" style="width: {{ round($terisi, 2) }}%"></span></span>
              <span class="ro-pt-site m-0" data-gab="persen">{{ round($terisi) }}%</span>
            </div>
          </td>
          <td class="text-end"><span class="{{ $kurang > 0 ? 'rov-cak-kurang-angka' : 'rov-cak-lengkap' }}" data-gab="kurang">{{ $angka($kurang) }}</span></td>
          <td>
            @if ($j)
              <span class="rov-status is-{{ $j['status'] }}">{{ $j['status_label'] }}</span>
              <div class="rov-upload">s.d. {{ \Carbon\CarbonImmutable::parse($j['sampai'])->format('d/m/Y') }}{{ $j['menunggu'] ? ' · '.$j['menunggu'].' upload menunggu' : '' }}</div>
            @else
              <span class="ro-pt-site">—</span>
            @endif
          </td>
          <td class="pe-24 text-end text-nowrap">
            <button type="button" class="ro-sc-toggle" data-cak-kurang="{{ $p['nama'] }}" data-cak-tab="{{ $kurang === 0 ? 'sudah' : 'belum' }}">Karyawan</button>
            @if ($j)<button type="button" class="ro-sc-toggle" data-buka-jadwal="{{ $p['nama'] }}">Jadwal</button>@endif
          </td>
        </tr>
      @endforeach
      <tr data-gab-kosong class="d-none"><td colspan="7" class="text-center text-secondary-light py-24">Tidak ada perusahaan yang cocok.</td></tr>
    </tbody>
  </table>
</div>
