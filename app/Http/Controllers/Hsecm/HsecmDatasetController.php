<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hsecm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Hsecm\Concerns\ProvidesHsecmLayout;
use App\Services\Hsecm\HsecmDashboardService;
use App\Support\Audit\JejakAudit;
use App\Support\Audit\Samarkan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HsecmDatasetController extends Controller
{
    use ProvidesHsecmLayout;

    /** Data kesehatan per orang: disembunyikan sampai diminta, dan permintaannya dicatat. */
    private const KOLOM_MEDIS = [
        'Kondisi_Karyawan',
        'Penyakit_Terkonfirmasi',
        'Jumlah_Jam_Tidur',
        'hasil_sobriety_test',
        'Klasifikasi_Tekanan_Darah',
    ];

    public function __construct(
        private readonly HsecmDashboardService $dashboardService,
    ) {}

    public function show(Request $request, string $dataset): View
    {
        if (! $this->dashboardService->datasetExists($dataset)) {
            abort(404);
        }

        $filters = $this->dashboardService->resolveFilters($request);
        $kolomMedis = $this->dashboardService->kolomDataset($dataset, self::KOLOM_MEDIS);
        $medisTampil = $kolomMedis !== [] && $request->boolean('tampilkan_medis');
        if (! $medisTampil) {
            // Tanpa ini isi kolom bisa ditebak lewat pencarian atau pengurutan.
            $filters['kolom_tertutup'] = $kolomMedis;
        }
        $page = $this->dashboardService->buildDatasetPage($dataset, $filters);

        if ($medisTampil) {
            JejakAudit::catat('hsecm.data_medis_dibuka', ['dataset' => $dataset, 'filter' => $filters]);
        } elseif ($kolomMedis !== []) {
            $page['rows']->through(static function (object $row) use ($kolomMedis): object {
                $salinan = clone $row;
                foreach ($kolomMedis as $kolom) {
                    if (filled($salinan->{$kolom} ?? null)) {
                        $salinan->{$kolom} = Samarkan::TERSEMBUNYI;
                    }
                }

                return $salinan;
            });
        }

        return view('BaseRule.datasets.show', $this->hsecmViewData($dataset, [
            'filters' => $page['filters'],
            'filterOptions' => $page['filter_options'],
            'dataset' => $page['dataset'],
            'rows' => $page['rows'],
            'summary' => $page['summary'],
            'adaKolomMedis' => $kolomMedis !== [],
            'medisTampil' => $medisTampil,
        ]));
    }
}
