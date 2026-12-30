@php
    // Isi dibaca dari gambar rujukan Week 52, belum tersambung ke data asli.
    $week ??= 52;
    $headline ??= 'GMO, SMO, dan Marine perlu perhatian; laporan BMO 3, BMO 1, LMO, dan HO di bawah toleransi';

    // Urutan kolom = urutan sel pada setiap site di bawah
    $columns ??= [
        'Insiden investigasi', 'GR dan PSPP', 'SAP terhadap proyeksi', 'TBC terhadap 4 minggu',
        'Pengawas penuhi target SAP', 'Patuh BeARC Layer 2–3', 'Lokasi tanpa SAP', 'Lokasi tak terpantau tiap hari',
    ];

    $levels ??= [
        'critical' => 'Paling perlu perhatian',
        'low' => 'Di bawah batas',
        'watch' => 'Dipantau',
        'good' => 'Baik',
        'few' => 'Jumlah pengawas terlalu sedikit',
    ];

    // Sel: [nilai, tingkat (kunci $levels atau null), keterangan kecil]
    // partners: [nama mitra, jumlah parameter di bawah batas, tingkat]
    $sites ??= [
        [
            'name' => 'GMO', 'needsAttention' => true,
            'cells' => [['1', 'critical'], ['1', 'critical'], ['+4%', null, '±5%'], ['−34%', 'low'], ['90,4%', 'watch', '356 dari 394'], ['78,5%', 'low', '51 dari 65'], ['0', null], ['27', 'low']],
            'partners' => [['PAMA', 6, 'critical']],
        ],
        [
            'name' => 'SMO', 'needsAttention' => true,
            'cells' => [['1', 'critical'], ['0', null], ['+4%', null, '±5%'], ['−18%', null], ['88,6%', 'low', '280 dari 316'], ['79,5%', 'low', '97 dari 122'], ['0', null], ['18', 'watch']],
            'partners' => [['MTN', 4, 'watch']],
        ],
        [
            'name' => 'Marine', 'needsAttention' => true,
            'cells' => [['0', null], ['2', 'critical'], ['+2%', null, '±17%'], ['−40%', 'low'], ['69,6%', 'critical', '128 dari 184'], ['66,7%', 'critical', '4 dari 6'], ['1', 'low'], ['38', 'low']],
            'partners' => [['Marine', 7, 'critical']],
        ],
        [
            'name' => 'BMO 3', 'needsAttention' => false,
            'cells' => [['0', null], ['0', null], ['−70%', 'critical', '±10%'], ['−93%', 'critical'], ['57,1%', 'few', '4 dari 7'], ['0,0%', 'few', '0 dari 1'], ['2', 'low'], ['7', null]],
            'partners' => [], 'note' => 'PT BAR berhenti sejak 18 Desember',
        ],
        [
            'name' => 'BMO 1', 'needsAttention' => false,
            'cells' => [['0', null], ['0', null], ['−23%', 'critical', '±6%'], ['−32%', 'watch'], ['87,4%', 'low', '278 dari 318'], ['74,0%', 'critical', '91 dari 123'], ['3', 'critical'], ['36', 'low']],
            'partners' => [['BUMA', 2, 'watch'], ['MTL', 3, 'watch']],
        ],
        [
            'name' => 'LMO', 'needsAttention' => false,
            'cells' => [['0', null], ['0', null], ['−16%', 'low', '±7%'], ['−42%', 'critical'], ['89,8%', 'low', '230 dari 256'], ['78,3%', 'low', '54 dari 69'], ['0', null], ['74', 'critical']],
            'partners' => [['BUMA', 3, 'watch'], ['FAD', 6, 'critical'], ['MTN', 4, 'watch']],
        ],
        [
            'name' => 'HO', 'needsAttention' => false,
            'cells' => [['0', null], ['0', null], ['−16%', 'low', '±6%'], ['−10%', null], ['67,7%', 'critical', '44 dari 65'], ['51,9%', 'critical', '14 dari 27'], ['1', 'low'], ['11', 'watch']],
            'partners' => [['HO', 7, 'critical']],
        ],
        [
            'name' => 'BMO 2', 'needsAttention' => false,
            'cells' => [['0', null], ['0', null], ['0%', null, '±5%'], ['−25%', 'watch'], ['90,7%', 'watch', '470 dari 518'], ['80,8%', 'low', '118 dari 146'], ['0', null], ['33', 'low']],
            'partners' => [['PAMA', 5, 'critical']],
        ],
        [
            'name' => 'Eksplorasi', 'needsAttention' => false,
            'cells' => [['0', null], ['0', null], ['+15%', 'good', '±9%'], ['−4%', null], ['100,0%', 'good', '25 dari 25'], ['94,4%', 'good', '17 dari 18'], ['0', null], ['3', null]],
            'partners' => [['Eksplorasi', 4, 'watch']],
        ],
    ];
@endphp

<div class="card radius-12 border-0">
  <div class="d-flex align-items-center gap-12 py-16 px-20 border-bottom border-neutral-200">
    <span class="d-flex align-items-center justify-content-center w-40-px h-40-px rounded-circle flex-shrink-0 bg-primary-100">
      <i class="ri-map-pin-line text-xl line-height-1 text-primary-600"></i>
    </span>
    <div>
      <span class="text-sm text-secondary-light d-block">Ringkasan Week {{ $week }}: site spotlight</span>
      <h6 class="mb-0 fw-bold text-lg">{{ $headline }}</h6>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive scroll-sm">
      <table class="site-spotlight-table table bordered-table mb-0 rounded-0 border-0">
        <colgroup>
          <col style="width: 11%">
          <col span="{{ count($columns) }}" style="width: {{ 68 / count($columns) }}%">
          <col style="width: 21%">
        </colgroup>
        <thead>
          <tr>
            <th scope="col" class="rounded-0">Site</th>
            @foreach ($columns as $column)
              <th scope="col" class="text-center">{{ $column }}</th>
            @endforeach
            <th scope="col" class="rounded-0">Mitra dan jumlah parameter di bawah batas</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($sites as $site)
            <tr>
              <th scope="row">
                <span class="d-block text-primary-light fw-semibold text-md">{{ $site['name'] }}</span>
                <span class="site-spotlight-status {{ $site['needsAttention'] ? 'is-critical' : '' }}">
                  {{ $site['needsAttention'] ? 'Perlu perhatian' : 'Pantau' }}
                </span>
              </th>
              @foreach ($site['cells'] as $cell)
                @php([$value, $level, $detail] = array_pad($cell, 3, null))
                <td class="{{ $level ? 'is-' . $level : ($value === '0' ? 'is-zero' : '') }}" @if ($level) title="{{ $levels[$level] }}" @endif>
                  <div class="site-spotlight-cell">
                    <span class="site-spotlight-value">
                      @if ($level && $level !== 'critical')
                        <span class="site-spotlight-key is-{{ $level }}"></span>
                      @endif
                      {{ $value }}
                    </span>
                    @if ($detail)
                      <span class="site-spotlight-detail">{{ $detail }}</span>
                    @endif
                    @if ($level)
                      <span class="visually-hidden">({{ $levels[$level] }})</span>
                    @endif
                  </div>
                </td>
              @endforeach
              <td>
                <div class="d-flex flex-wrap column-gap-3 row-gap-1 px-12">
                  @forelse ($site['partners'] as [$partner, $count, $level])
                    <span class="site-spotlight-partner" title="{{ $levels[$level] }}">
                      <span class="site-spotlight-key is-{{ $level }}"></span>{{ $partner }} <span class="fw-semibold">{{ $count }}</span>
                    </span>
                  @empty
                    <span class="text-sm text-secondary-light">{{ $site['note'] ?? '-' }}</span>
                  @endforelse
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="px-20 py-16 border-top border-neutral-200 text-sm text-secondary-light">
      <div class="d-flex flex-wrap column-gap-4 row-gap-2 mb-8">
        @foreach ($levels as $level => $label)
          <span class="d-inline-flex align-items-center gap-8">
            <span class="site-spotlight-key is-{{ $level }}"></span>{{ $label }}
          </span>
        @endforeach
      </div>
      <p class="mb-0 text-sm">
        SAP terhadap proyeksi memakai 11 shift operasi, dengan toleransi tiap site.
        Lokasi dihitung dari 6 hari, tanpa 25 Desember, lokasi PT BAR, dan hari libur Coal Hauling dan Marko di LMO.
      </p>
    </div>
  </div>
</div>

@push('styles')
    <style>
        /* sel "critical" berwarna penuh sampai ke tepi supaya yang berdekatan menyambung; tingkat lain cukup titik */
        .site-spotlight-table { min-width: 1100px; table-layout: fixed; }
        .site-spotlight-table thead tr th { padding: 14px 8px !important; background-color: var(--white) !important; color: var(--text-secondary-light) !important; font-size: 0.8125rem; font-weight: 500; line-height: 1.35; vertical-align: bottom; white-space: normal; }
        .site-spotlight-table thead tr th:first-child,
        .site-spotlight-table thead tr th:last-child { padding-inline: 20px !important; }
        .site-spotlight-table tbody tr td { padding: 8px !important; }
        .site-spotlight-table tbody tr:last-child td,
        .site-spotlight-table tbody tr:last-child th { border-bottom: 0; }
        .site-spotlight-table tbody tr th { padding: 8px 20px !important; background-color: var(--white); border-bottom: 1px solid var(--neutral-200); white-space: nowrap; vertical-align: middle; }
        /* nama site tetap terlihat saat tabel digeser */
        .site-spotlight-table tr > :first-child { position: sticky; inset-inline-start: 0; z-index: 1; }

        .site-spotlight-cell { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 48px; color: var(--text-primary-light); font-variant-numeric: tabular-nums; }
        .site-spotlight-value { display: inline-flex; align-items: center; gap: 6px; font-size: 1rem; font-weight: 500; line-height: 1.3; }
        .site-spotlight-detail { font-size: 0.75rem; line-height: 1.3; white-space: nowrap; color: var(--text-secondary-light); }
        .site-spotlight-table .is-zero .site-spotlight-cell,
        .site-spotlight-table .is-few .site-spotlight-cell { color: var(--text-secondary-light); }
        .site-spotlight-table tbody tr td.is-critical { background-color: var(--danger-200); border-bottom-color: var(--danger-100); }
        .site-spotlight-table .is-critical .site-spotlight-cell,
        .site-spotlight-table .is-critical .site-spotlight-detail { color: var(--danger-900); }
        .site-spotlight-table .is-critical .site-spotlight-value { font-weight: 600; }
        [data-theme="dark"] .site-spotlight-table tbody tr td.is-critical { background-color: rgba(239, 68, 68, 0.36); border-bottom-color: rgba(239, 68, 68, 0.2); }
        [data-theme="dark"] .site-spotlight-table .is-critical .site-spotlight-cell,
        [data-theme="dark"] .site-spotlight-table .is-critical .site-spotlight-detail { color: #fff; }

        .site-spotlight-key { flex-shrink: 0; width: 8px; height: 8px; border-radius: 50%; }
        .site-spotlight-key.is-critical { background-color: var(--danger-600); }
        .site-spotlight-key.is-low { background-color: var(--warning-600); }
        .site-spotlight-key.is-watch { background-color: var(--warning-400); }
        .site-spotlight-key.is-good { background-color: var(--success-500); }
        .site-spotlight-key.is-few { background-color: var(--neutral-300); }

        .site-spotlight-status { font-size: 0.75rem; line-height: 1.3; color: var(--text-secondary-light); }
        .site-spotlight-status.is-critical { color: var(--danger-600); }
        [data-theme="dark"] .site-spotlight-status.is-critical { color: var(--danger-300); }
        .site-spotlight-partner { display: inline-flex; align-items: center; gap: 6px; font-size: 0.875rem; white-space: nowrap; color: var(--text-primary-light); }
    </style>
@endpush
