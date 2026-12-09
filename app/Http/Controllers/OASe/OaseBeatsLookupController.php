<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Http\Controllers\Controller;
use App\Services\OASe\OaseBeatsLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint AJAX read-only untuk dropdown Lokasi/Detail Lokasi/Ketidaksesuaian/
 * Sub Ketidaksesuaian/Quick Action di form "Tambah Laporan Hazard/Inspeksi"
 * (lihat OaseBeatsLookupService untuk sumber ClickHouse-nya).
 */
class OaseBeatsLookupController extends Controller
{
    public function __construct(private readonly OaseBeatsLookupService $lookup) {}

    public function toolsPengamatan(): JsonResponse
    {
        return response()->json(['options' => $this->toOptions($this->lookup->toolsPengamatanOptions())]);
    }

    public function lokasi(Request $request): JsonResponse
    {
        $site = (string) $request->query('site', '');

        return response()->json(['options' => $this->toOptions($this->lookup->lokasiOptions($site))]);
    }

    public function detailLokasi(Request $request): JsonResponse
    {
        $lokasiId = (int) $request->query('lokasi_id', 0);

        return response()->json(['options' => $this->toOptions($this->lookup->detailLokasiOptions($lokasiId))]);
    }

    public function ketidaksesuaian(): JsonResponse
    {
        return response()->json(['options' => $this->toOptions($this->lookup->ketidaksesuaianOptions())]);
    }

    public function subKetidaksesuaian(Request $request): JsonResponse
    {
        $id = (int) $request->query('ketidaksesuaian_id', 0);

        return response()->json(['options' => $this->toOptions($this->lookup->subKetidaksesuaianOptions($id))]);
    }

    public function quickAction(): JsonResponse
    {
        $options = array_map(
            fn (string $value) => ['id' => null, 'value' => $value, 'label' => $value],
            $this->lookup->quickActionOptions()
        );

        return response()->json(['options' => $options]);
    }

    public function pic(Request $request): JsonResponse
    {
        $query = (string) $request->query('q', '');

        return response()->json(['options' => $this->lookup->picOptions($query)]);
    }

    /**
     * PIC BEATS (SID-based) — dipakai form Tambah Laporan Hazard/Inspeksi,
     * beda dari pic() di atas yang value-nya nama bebas (Execution Tracker).
     */
    public function picIdentity(Request $request): JsonResponse
    {
        $query = (string) $request->query('q', '');

        return response()->json(['options' => $this->lookup->picIdentityOptions($query)]);
    }

    /**
     * Pencarian pelapor BEATS by SID/nama — untuk auto-input (lihat
     * OaseBeatsLookupService::pelaporOptions). TIDAK pernah mengembalikan
     * username/password ke browser.
     */
    public function pelapor(Request $request): JsonResponse
    {
        $query = (string) $request->query('q', '');

        return response()->json(['options' => $this->lookup->pelaporOptions($query)]);
    }

    public function areaPjaBc(Request $request): JsonResponse
    {
        $site = (string) $request->query('site', '');

        return response()->json(['options' => $this->toOptions($this->lookup->areaPjaBcOptions($site))]);
    }

    public function areaPjaMitra(Request $request): JsonResponse
    {
        $site = (string) $request->query('site', '');

        return response()->json(['options' => $this->toOptions($this->lookup->areaPjaMitraOptions($site))]);
    }

    /**
     * @param  list<array{id: int, value: string}>  $rows
     * @return list<array{id: int, value: string, label: string}>
     */
    private function toOptions(array $rows): array
    {
        return array_map(
            fn (array $row) => ['id' => $row['id'], 'value' => $row['value'], 'label' => $row['value']],
            $rows
        );
    }
}
