<?php

declare(strict_types=1);

namespace App\Services\PncMonitoring;

use App\Models\PncMonitoring\PncMonitoringInventoryToolAsset;

/**
 * Generator kode unit aset (inventory_id + rfid_code) dan pembuat otomatis unit
 * aset baru ketika jumlah alat per perusahaan bertambah di template "Alat yang
 * Dimiliki & PIC Wajib Inspeksi".
 */
final class PncMonitoringInventoryAssetProvisioningService
{
    /**
     * Isi inventory_id/rfid_code yang masih kosong, berbasis asset_id supaya
     * selalu unik tanpa perlu cek tabrakan.
     */
    public function ensureCodes(PncMonitoringInventoryToolAsset $asset): void
    {
        $dirty = false;

        if (blank($asset->inventory_id)) {
            $asset->inventory_id = 'PNC-'.str_pad((string) $asset->asset_id, 6, '0', STR_PAD_LEFT);
            $dirty = true;
        }

        if (blank($asset->rfid_code)) {
            $asset->rfid_code = 'RFID-'.str_pad((string) $asset->asset_id, 8, '0', STR_PAD_LEFT);
            $dirty = true;
        }

        if ($dirty) {
            $asset->save();
        }
    }

    /**
     * Pastikan jumlah unit aset terdaftar untuk pasangan perusahaan+jenis alat ini
     * mencapai $targetQuantity — hanya menambah unit baru (tidak pernah menghapus
     * unit yang sudah terdaftar/berlabel fisik).
     *
     * @return int jumlah unit baru yang dibuat
     */
    public function provisionForCompanyTool(int $companyId, int $toolMasterId, int $targetQuantity, ?string $ownerType): int
    {
        $existing = PncMonitoringInventoryToolAsset::query()
            ->where('owner_company_id', $companyId)
            ->where('tool_master_id', $toolMasterId)
            ->count();

        $toCreate = max(0, $targetQuantity - $existing);

        for ($i = 0; $i < $toCreate; $i++) {
            $asset = PncMonitoringInventoryToolAsset::query()->create([
                'tool_master_id' => $toolMasterId,
                'owner_company_id' => $companyId,
                'owner_type' => $ownerType,
                'status_availability' => 'Available',
            ]);
            $this->ensureCodes($asset);
        }

        return $toCreate;
    }
}
