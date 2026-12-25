{{--
  Tab Roster di Overview: ringkasan (KPI + chart) lalu daftar perusahaan
  bertab (Cakupan / Jadwal & masa berlaku / Gabungan).

  $cakupan (boleh null): karyawan aktif vs roster, DmsRosterCakupanUpload::
  bandingkan(). $perusahaan + $ringkas: periode roster yang sudah di-upload.
  Filter cakupan bekerja di browser; bila satu site dipilih, status perusahaan
  = status site itu dan angka di atas ikut dihitung ulang (_overview-js-cakupan).
--}}
@php
  $cakupan ??= null;
  $angka = static fn (int $n) => number_format($n, 0, ',', '.');
  $persen = static fn (int $n, int $t) => $t > 0 ? number_format($n / $t * 100, 1, ',', '.') : '0';
  $label = ['sudah' => 'Sudah', 'sebagian' => 'Sudah, belum semua karyawan', 'menunggu' => 'Menunggu approval', 'belum' => 'Belum upload'];
  $ikon = ['sudah' => 'solar:check-circle-bold', 'sebagian' => 'solar:pie-chart-2-bold', 'menunggu' => 'solar:hourglass-bold', 'belum' => 'solar:minus-circle-linear'];
  $r = $cakupan['ringkas'] ?? null;
  // Belum dulu (yang perlu dikejar), lalu karyawan terbanyak.
  $urutan = ['belum' => 0, 'menunggu' => 1, 'sebagian' => 2, 'sudah' => 3];
  $daftar = $cakupan['perusahaan'] ?? [];
  usort($daftar, static fn (array $a, array $b): int => [$urutan[$a['status']], -$a['karyawan'], $a['nama']] <=> [$urutan[$b['status']], -$b['karyawan'], $b['nama']]);
  // Pilihan dropdown: perusahaan urut nama, site urut nama dengan jumlah perusahaannya.
  $opsiPt = array_column($daftar, 'nama');
  natcasesort($opsiPt);
  $opsiSite = [];
  foreach ($daftar as $p) {
      foreach ($p['site'] as $s) {
          $opsiSite[$s['nama']] = ($opsiSite[$s['nama']] ?? 0) + 1;
      }
  }
  uksort($opsiSite, 'strnatcasecmp');

  $masa = array_count_values(array_column($perusahaan, 'status')) + ['berlaku' => 0, 'segera' => 0, 'berakhir' => 0, 'belum' => 0];
  $warnaMasa = ['segera' => ['#F59E0B', 'Habis ≤ '.($ringkas['segera_hari'] - 1).' hari lagi'], 'berlaku' => ['#6366F1', 'Berlaku'], 'belum' => ['#A5B4FC', 'Belum mulai'], 'berakhir' => ['#CBD5E1', 'Sudah berakhir']];
  $tabAwal = $cakupan === null || $buka !== '' ? 'jadwal' : 'cakupan';
@endphp


<div id="roCakupan">
  <div data-cak-kpi>
    <div class="rov-kpi">
      @if ($cakupan !== null)
        @php
          $pt = $r['pt'] + ['sebagian' => 0];
          $disetujui = $pt['sudah'] + $pt['sebagian'];
          // Comply rate per karyawan: aktif yang sudah ada di roster (disetujui
          // maupun menunggu approval) ÷ seluruh karyawan aktif.
          $karTotal = (int) $r['karyawan']['total'];
          $karRoster = max(0, $karTotal - (int) ($r['kurang'] ?? 0));
        @endphp
        <button type="button" class="rov-kpi__kartu rov-cak-buka" data-cak-site-buka aria-haspopup="dialog">
          <span class="rov-kpi__kepala"><span class="rov-kpi__label">Comply rate</span><span class="rov-kpi__ikon rov-ikon-hijau"><iconify-icon icon="solar:chart-2-bold"></iconify-icon></span></span>
          <span class="rov-kpi__nilai"><span data-cak-n="rate">{{ $persen($karRoster, $karTotal) }}</span>%</span>
          <span class="rov-cak-rate"><span class="is-sudah" data-cak-seg="sudah" style="width: {{ $karTotal > 0 ? round($karRoster / $karTotal * 100, 2) : 0 }}%"></span></span>
          <span class="rov-kpi__sub"><span data-cak-n="kar_roster">{{ $angka($karRoster) }}</span> dari <span data-cak-n="kar_total">{{ $angka($karTotal) }}</span> karyawan aktif</span>
        </button>
        <button type="button" class="rov-kpi__kartu rov-cak-buka" data-cak-site-buka aria-haspopup="dialog">
          <span class="rov-kpi__kepala"><span class="rov-kpi__label">Belum upload</span><span class="rov-kpi__ikon rov-ikon-merah"><iconify-icon icon="solar:danger-circle-bold"></iconify-icon></span></span>
          <span class="rov-kpi__nilai" data-cak-n="belum">{{ $angka($pt['belum']) }}</span>
          <span class="rov-kpi__sub">perusahaan · <span data-cak-n="kurang">{{ $angka($r['kurang'] ?? 0) }}</span> karyawan belum di roster</span>
          <span class="rov-cak-buka__ajak">Lihat per site <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon></span>
        </button>
      @endif
      <button type="button" class="rov-kpi__kartu rov-cak-buka" data-masa="segera">
        <span class="rov-kpi__kepala"><span class="rov-kpi__label">Roster segera habis</span><span class="rov-kpi__ikon rov-ikon-oranye"><iconify-icon icon="solar:danger-triangle-bold"></iconify-icon></span></span>
        <span class="rov-kpi__nilai">{{ $angka($masa['segera']) }}</span>
        <span class="rov-kpi__sub">perusahaan, dalam {{ $ringkas['segera_hari'] - 1 }} hari ke depan</span>
        <span class="rov-cak-buka__ajak">Lihat daftarnya <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon></span>
      </button>
      <div class="rov-kpi__kartu">
        <span class="rov-kpi__kepala"><span class="rov-kpi__label">Menunggu approval</span><span class="rov-kpi__ikon rov-ikon-indigo"><iconify-icon icon="solar:hourglass-bold"></iconify-icon></span></span>
        <span class="rov-kpi__nilai">{{ $angka($ringkas['menunggu']) }}</span>
        <span class="rov-kpi__sub">file upload, dari {{ $angka($ringkas['disetujui'] + $ringkas['menunggu']) }} upload aktif</span>
        @if ($ringkas['menunggu'] > 0)<a class="rov-cak-buka__ajak" href="{{ route('dms.master-roster.approval') }}">Buka Approval Roster <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon></a>@endif
      </div>
    </div>

    <div class="rov-grafik">
      @if ($cakupan !== null)
        <div class="rov-kartu">
          <h6 class="rov-grafik__judul">Status upload perusahaan</h6>
          <p class="rov-grafik__sub"><span data-cak-n="upload">{{ $angka($disetujui + $pt['menunggu']) }}</span> dari <span data-cak-n="total">{{ $angka($pt['total']) }}</span> sudah upload · <span data-cak-n="disetujui">{{ $angka($disetujui) }}</span> disetujui, <span data-cak-n="menunggu">{{ $angka($pt['menunggu']) }}</span> menunggu</p>
          <div data-grafik-status></div>
        </div>
        <div class="rov-kartu">
          <h6 class="rov-grafik__judul">Cakupan karyawan per site</h6>
          <p class="rov-grafik__sub">Klik batang untuk menyaring tabel ke site itu.</p>
          <div class="rov-grafik__gulir"><div data-grafik-site></div></div>
        </div>
      @endif
      <div class="rov-kartu">
        <h6 class="rov-grafik__judul">Masa berlaku roster</h6>
        <p class="rov-grafik__sub">{{ $angka($ringkas['perusahaan']) }} nama perusahaan di file roster · {{ $angka($ringkas['karyawan']) }} karyawan terjadwal.</p>
        <div class="rov-masa">
          @foreach ($warnaMasa as $kunci => [$warna, $teks])
            @if ($masa[$kunci] > 0)<span style="flex: {{ $masa[$kunci] }}; background: {{ $warna }}" title="{{ $teks }}: {{ $masa[$kunci] }}"></span>@endif
          @endforeach
        </div>
        @foreach ($warnaMasa as $kunci => [$warna, $teks])
          <button type="button" class="rov-masa__baris" data-masa="{{ $kunci }}"><i style="background: {{ $warna }}"></i>{{ $teks }}<b>{{ $angka($masa[$kunci]) }}</b></button>
        @endforeach
      </div>
    </div>
  </div>

  <div class="rov-kartu" id="roDaftar">
    <div class="rov-daftar-tabs" role="tablist" aria-label="Daftar perusahaan">
      @foreach (($cakupan !== null ? ['cakupan' => 'Cakupan upload', 'jadwal' => 'Jadwal & masa berlaku', 'gabungan' => 'Gabungan'] : ['jadwal' => 'Jadwal & masa berlaku']) as $kunci => $teks)
        <button type="button" role="tab" class="ovt-tab {{ $tabAwal === $kunci ? 'is-aktif' : '' }}" aria-selected="{{ $tabAwal === $kunci ? 'true' : 'false' }}" data-daftar-tab="{{ $kunci }}">{{ $teks }}</button>
      @endforeach
    </div>

    @if ($cakupan !== null)
      {{-- Filter dipakai bersama tab Cakupan & Gabungan. --}}
      <div data-daftar-isi="cakupan gabungan" class="rov-daftar-isi" @if ($tabAwal === 'jadwal') hidden @endif>
  <div class="rov-cak-alat">
    <div class="rov-cak-saring" role="group" aria-label="Saring status">
      <button type="button" class="is-aktif" data-cak-status="">Semua <b data-cak-hitung="">{{ $angka($r['pt']['total']) }}</b></button>
      @foreach (['belum', 'menunggu', 'sebagian', 'sudah'] as $s)
        <button type="button" data-cak-status="{{ $s }}"><i class="is-{{ $s }}"></i>{{ $label[$s] }} <b data-cak-hitung="{{ $s }}">{{ $angka($r['pt'][$s]) }}</b></button>
      @endforeach
    </div>
    <div class="rov-cak-filter">
      <select class="form-select form-select-sm" data-cak-pt aria-label="Filter perusahaan">
        <option value="">Semua perusahaan</option>
        @foreach ($opsiPt as $nama)
          <option value="{{ $nama }}">{{ $nama }}</option>
        @endforeach
      </select>
      <select class="form-select form-select-sm" data-cak-site aria-label="Filter site">
        <option value="">Semua site</option>
        @foreach ($opsiSite as $nama => $jml)
          <option value="{{ $nama }}">{{ $nama }} ({{ $jml }} PT)</option>
        @endforeach
      </select>
      <input type="search" class="form-control form-control-sm rov-cak-cari" placeholder="Cari perusahaan / site…" data-cak-cari aria-label="Cari perusahaan atau site">
      <button type="button" class="btn btn-sm btn-outline-secondary d-none" data-cak-reset>Reset</button>
    </div>
  </div>

        <div class="px-24"><span class="rov-cak-konteks d-none mb-12" data-cak-konteks></span></div>
      </div>
      <div data-daftar-isi="cakupan" class="rov-daftar-isi" @if ($tabAwal !== 'cakupan') hidden @endif>
  <div class="table-responsive rov-cak-gulir">
    <table class="table ro-pt-tabel mb-0">
      <thead>
        <tr>
          <th class="ps-24">Perusahaan</th>
          <th class="text-end">Karyawan aktif</th>
          <th class="text-end" title="Karyawan aktif yang belum ada di roster mana pun">Kurang</th>
          <th>Status</th>
          <th>Site <span class="fw-normal text-lowercase">(sudah / total)</span></th>
          <th class="text-end">Di roster</th>
          <th class="pe-24 text-end"><span class="visually-hidden">Detail</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($daftar as $p)
          <tr data-cak-baris data-status="{{ $p['status'] }}" data-nama="{{ $p['nama'] }}" data-karyawan="{{ $p['karyawan'] }}" data-kurang="{{ $p['kurang'] ?? 0 }}" data-kurang-pasti="{{ ($p['kurang_pasti'] ?? false) ? '1' : '' }}"
              data-site="{{ json_encode(array_map(static fn (array $s): array => [$s['nama'], $s['status'], $s['karyawan'], $s['roster'] ?? 0, $s['kurang'] ?? 0], $p['site'])) }}"
              data-cari="{{ mb_strtolower($p['nama'].' '.implode(' ', $p['alias']).' '.implode(' ', array_column($p['site'], 'nama'))) }}">
            <td class="ps-24">
              <div class="ro-pt-nama">{{ $p['nama'] }}</div>
              @if ($p['alias'] !== [])
                <div class="ro-pt-site" title="Ejaan di file roster yang dicocokkan ke perusahaan ini">di roster: {{ implode(', ', $p['alias']) }}</div>
              @endif
            </td>
            <td class="text-end" data-cak-sel="karyawan"><span class="rov-angka">{{ $angka($p['karyawan']) }}</span></td>
            @php $kurang = (int) ($p['kurang'] ?? 0); @endphp
            <td class="text-end" data-cak-sel="kurang">
              @if ($kurang === 0)
                <span class="rov-cak-lengkap" title="Semua karyawan aktif sudah ada di roster"><iconify-icon icon="solar:check-circle-bold"></iconify-icon>0</span>
              @else
                <span class="rov-cak-kurang-angka" title="{{ ($p['kurang_pasti'] ?? false) ? 'Karyawan aktif yang belum ada di roster mana pun' : 'Perkiraan: karyawan aktif − karyawan di roster' }}">{{ ($p['kurang_pasti'] ?? false) ? '' : '≈ ' }}{{ $angka($kurang) }}</span>
              @endif
            </td>
            <td>
              <span class="rov-cak-status is-{{ $p['status'] }}"><iconify-icon icon="{{ $ikon[$p['status']] }}"></iconify-icon>{{ $label[$p['status']] }}</span>
            </td>
            <td>
              @if ($p['site'] === [])
                <span class="ro-pt-site">Tanpa site</span>
              @else
                <div class="rov-cak-jumlah" data-cak-jumlah>{{ $p['site_sudah'] }} / {{ count($p['site']) }}</div>
                <div class="rov-cak-situs">
                  @foreach ($p['site'] as $s)
                    <span class="rov-cak-chip is-{{ $s['status'] }}" data-cak-chip="{{ $s['nama'] }}" title="{{ $s['nama'] }} · {{ $label[$s['status']] }} · {{ $angka($s['karyawan']) }} karyawan aktif{{ ($s['otomatis'] ?? 0) > 0 ? ' · '.$angka($s['otomatis']).' jadwal otomatis' : '' }}">
                      <iconify-icon icon="{{ $ikon[$s['status']] }}"></iconify-icon>{{ $s['nama'] }}
                    </span>
                  @endforeach
                </div>
              @endif
              @if ($p['site_lain'] !== [])
                <div class="ro-pt-site mt-4" title="Site di roster yang tidak ada di data karyawan aktif perusahaan ini">+ di roster saja: {{ implode(', ', $p['site_lain']) }}</div>
              @endif
            </td>
            <td class="text-end" data-cak-sel="roster">
              @if ($p['karyawan_roster'] > 0)
                <span class="rov-angka">{{ $angka($p['karyawan_roster']) }}</span>
                @if (($p['karyawan_otomatis'] ?? 0) > 0)
                  <div class="ro-pt-site" title="Karyawan yang jadwalnya dibuat otomatis oleh sistem (Senin–Jumat D1–D5) karena belum ada di roster upload">
                    <iconify-icon icon="solar:magic-stick-3-linear"></iconify-icon> Otomatis {{ $angka($p['karyawan_otomatis']) }}
                  </div>
                @endif
              @else
                <span class="ro-pt-site">—</span>
              @endif
            </td>
            <td class="pe-24 text-end">
              <button type="button" class="ro-sc-toggle" data-cak-kurang="{{ $p['nama'] }}" data-cak-tab="{{ $kurang === 0 ? 'sudah' : 'belum' }}"
                      aria-label="Detail karyawan {{ $p['nama'] }}">
                <iconify-icon icon="solar:users-group-rounded-linear"></iconify-icon>
                Detail
              </button>
            </td>
          </tr>
        @endforeach
        <tr data-cak-kosong class="d-none"><td colspan="7" class="text-center text-secondary-light py-24">Tidak ada perusahaan yang cocok.</td></tr>
      </tbody>
    </table>
  </div>
      </div>
      <div data-daftar-isi="gabungan" class="rov-daftar-isi" hidden>
        @include('dms.roster-master._overview-tabel-gabungan')
      </div>
      <div data-daftar-isi="cakupan gabungan" class="rov-daftar-isi" @if ($tabAwal === 'jadwal') hidden @endif>
        <div data-cak-halaman></div>
        @if ($cakupan['tidak_cocok'] !== [])
          <details class="rov-cak-tidakcocok">
            <summary>{{ count($cakupan['tidak_cocok']) }} nama perusahaan di roster tidak ditemukan di data karyawan aktif (tidak ikut dihitung)</summary>
            @foreach ($cakupan['tidak_cocok'] as $nama)<span class="rov-chip">{{ $nama }}</span>@endforeach
          </details>
        @endif
      </div>
    @endif

    <div data-daftar-isi="jadwal" class="rov-daftar-isi" @if ($tabAwal !== 'jadwal') hidden @endif>
      @include('dms.roster-master._overview-tabel-jadwal')
    </div>
  </div>
</div>

@if ($cakupan !== null)
  @include('dms.roster-master._cakupan-modal')
@endif
