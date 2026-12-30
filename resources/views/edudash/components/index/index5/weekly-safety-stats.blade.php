@php
    $weeks ??= ['W45', 'W46', 'W47', 'W48', 'W49', 'W50', 'W51', 'W52'];

    // trend: down (panah turun), up (panah naik), null (tanpa panah)
    // deltaClass: hijau = membaik, merah = memburuk, abu-abu = perlu dibaca bersama konteksnya
    // isEstimate: angka W45-W51 dibaca dari grafik gambar rujukan, belum dari data asli
    $cards ??= [
        [
            'title' => 'Insiden investigasi', 'icon' => 'ri-search-eye-line', 'iconClass' => 'bg-primary-100', 'color' => '#0A51CE',
            'value' => '2', 'trend' => 'down', 'delta' => 'rata-rata 4 minggu 2,75', 'deltaClass' => 'text-success-600',
            'note' => 'GMO (PAMA) HIPO, SMO (DNX) NON HIPO', 'series' => [4, 1, 2, 5, 0, 4, 2, 2], 'isEstimate' => false,
        ],
        [
            'title' => 'Accident', 'icon' => 'ri-alarm-warning-line', 'iconClass' => 'bg-purple-100', 'color' => '#8247FF',
            'value' => '1', 'trend' => 'down', 'delta' => 'rata-rata 4 minggu 1,5', 'deltaClass' => 'text-success-600',
            'note' => 'Tahun ini 64, naik 19% dari 2025', 'series' => [1, 0, 1, 3, 0, 2, 1, 1], 'isEstimate' => false,
        ],
        [
            'title' => 'TBC valid', 'icon' => 'ri-checkbox-circle-line', 'iconClass' => 'bg-warning-100', 'color' => '#FEAC3B',
            'value' => '18.316', 'trend' => 'down', 'delta' => '32% dari rata-rata 4 minggu', 'deltaClass' => 'text-secondary-light',
            'note' => 'Jalan licin justru naik 6%, menjadi 740', 'series' => [14400, 24500, 26800, 27200, 27600, 26600, 26400, 18316], 'isEstimate' => true,
        ],
        [
            'title' => 'Golden Rules valid', 'icon' => 'ri-shield-check-line', 'iconClass' => 'bg-success-100', 'color' => '#00B252',
            'value' => '3', 'trend' => null, 'delta' => 'W51: 1', 'deltaClass' => 'text-danger-600',
            'note' => 'Marine 2 dan GMO 1, perilaku di kabin', 'series' => [1, 2, 1, 4, 3, 2, 1, 3], 'isEstimate' => false,
        ],
        [
            'title' => 'PSPP valid', 'icon' => 'ri-file-warning-line', 'iconClass' => 'bg-primary-100', 'color' => '#0A51CE',
            'value' => '0', 'trend' => null, 'delta' => 'W51: 2', 'deltaClass' => 'text-success-600',
            'note' => 'Tidak ada temuan valid', 'series' => [2, 1, 0, 1, 6, 1, 2, 0], 'isEstimate' => false,
        ],
        [
            'title' => 'Blindspot TBC', 'icon' => 'ri-eye-off-line', 'iconClass' => 'bg-purple-100', 'color' => '#8247FF',
            'value' => '6', 'trend' => 'down', 'delta' => '86% dari rata-rata 4 minggu', 'deltaClass' => 'text-secondary-light',
            'note' => 'LMO 3, Marine 2, GMO 1', 'series' => [28, 34, 73, 40, 66, 25, 41, 6], 'isEstimate' => true,
        ],
        [
            'title' => 'SAP per pengawas', 'icon' => 'ri-user-star-line', 'iconClass' => 'bg-warning-100', 'color' => '#FEAC3B',
            'value' => '31,89', 'trend' => 'down', 'delta' => 'dari 35,66', 'deltaClass' => 'text-danger-600',
            'note' => 'Terendah HO 17,42 dan BMO 3 19,86', 'series' => [26.1, 33.0, 34.0, 33.8, 37.6, 37.3, 35.66, 31.89], 'isEstimate' => true,
        ],
        [
            'title' => 'TBC per pengawas', 'icon' => 'ri-user-search-line', 'iconClass' => 'bg-success-100', 'color' => '#00B252',
            'value' => '7,19', 'trend' => 'down', 'delta' => 'dari 8,77', 'deltaClass' => 'text-danger-600',
            'note' => 'Terendah BMO 3 3,57 dan Marine 4,77', 'series' => [4.0, 6.7, 7.4, 7.3, 8.6, 8.5, 8.77, 7.19], 'isEstimate' => true,
        ],
    ];
@endphp

<div class="row g-3">
  @foreach ($cards as $card)
    <div class="col-sm-6 col-xxl-3">
      <div class="border rounded-3 h-100 d-flex flex-column">
        <div class="px-16 py-12 d-flex gap-8 align-items-center">
          <span
            class="d-flex align-items-center justify-content-center w-32-px h-32-px rounded-circle flex-shrink-0 {{ $card['iconClass'] }}">
            <i class="{{ $card['icon'] }} text-lg line-height-1" style="color: {{ $card['color'] }}"></i>
          </span>
          <span class="text-primary-light fw-medium">{{ $card['title'] }}</span>
        </div>
        <div class="flex-grow-1">
          <div class="h-100 d-flex flex-column">
            <div class="px-16 d-flex align-items-center flex-wrap column-gap-3 mb-6">
              <h6 class="mb-0">{{ $card['value'] }}</h6>
              <span class="fw-medium {{ $card['deltaClass'] }} text-md d-flex gap-6 align-items-center">
                @if ($card['trend'])
                  <i class="text-lg line-height-1 fw-medium ri-arrow-left-{{ $card['trend'] }}-line"></i>
                @endif
                {{ $card['delta'] }}
              </span>
            </div>
            <span class="px-16 text-secondary-light fw-medium d-block mb-12">{{ $card['note'] }}</span>
            <div class="px-16 pb-12 mt-auto">
              <div class="weekly-safety-chart" data-title="{{ $card['title'] }}" data-color="{{ $card['color'] }}"
                data-series='@json($card['series'])' data-weeks='@json($weeks)' @if ($card['isEstimate']) data-estimate @endif></div>
              <div class="weekly-safety-weeks d-flex pt-6">
                @foreach ($weeks as $week)
                  <span class="{{ $loop->last ? 'text-primary-light fw-semibold' : 'text-secondary-light' }}">{{ $week }}</span>
                @endforeach
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endforeach
</div>
<div class="d-flex align-items-center gap-8 mt-12 text-sm text-secondary-light">
  <span class="weekly-safety-average-key"></span> Rata-rata 4 minggu sebelumnya
</div>

@push('styles')
    <style>
        /* satu kolom label per batang, supaya label tepat di bawah batangnya */
        .weekly-safety-weeks { border-top: 1px solid #94A3B860; }
        .weekly-safety-weeks span { flex: 1 1 0; min-width: 0; text-align: center; font-size: 11px; line-height: 1.4; }
        .weekly-safety-average-key { width: 20px; border-top: 1px dashed #98A2B3; }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            const PAST_WEEK_COLOR = '#94A3B845'; // abu-abu tembus pandang, cocok di mode terang dan gelap
            const AVERAGE_LINE_COLOR = '#98A2B3';
            const AVERAGE_WEEKS = 4;

            document.querySelectorAll('.weekly-safety-chart').forEach(function (element) {
                const { title, color } = element.dataset;
                const series = JSON.parse(element.dataset.series);
                const weeks = JSON.parse(element.dataset.weeks);
                const lastIndex = series.length - 1;
                const isEstimate = 'estimate' in element.dataset;
                const average = series.slice(lastIndex - AVERAGE_WEEKS, lastIndex)
                    .reduce((total, value) => total + value, 0) / AVERAGE_WEEKS;

                new ApexCharts(element, {
                    series: [{ name: title, data: series }],
                    colors: series.map((_, index) => index === lastIndex ? color : PAST_WEEK_COLOR),
                    chart: {
                        type: 'bar',
                        height: 112,
                        sparkline: { enabled: true },
                        toolbar: { show: false }
                    },
                    plotOptions: {
                        bar: { columnWidth: '76%', borderRadius: 6, borderRadiusApplication: 'end', distributed: true }
                    },
                    annotations: {
                        yaxis: [{ y: average, borderColor: AVERAGE_LINE_COLOR, strokeDashArray: 4 }]
                    },
                    legend: { show: false },
                    dataLabels: { enabled: false },
                    fill: { opacity: 1 },
                    grid: { padding: { top: 4, right: 0, bottom: 0, left: 0 } },
                    xaxis: { categories: weeks },
                    yaxis: { min: 0, max: Math.max(...series) },
                    tooltip: {
                        custom({ dataPointIndex }) {
                            // tanda ± = angka perkiraan dari gambar rujukan; minggu terakhir selalu angka asli
                            const sign = isEstimate && dataPointIndex < lastIndex ? '±' : '';
                            const value = series[dataPointIndex].toLocaleString('id-ID');
                            return `<div class="px-12 py-6 text-sm">${weeks[dataPointIndex]}: <strong>${sign}${value}</strong></div>`;
                        }
                    }
                }).render();
            });
        })();
    </script>
@endpush
