<?php

declare(strict_types=1);

namespace App\Support\PncMonitoring;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Wraps simplesoftwareio/simple-qrcode untuk label unit aset Inventory PNC Monitoring.
 * Isi QR adalah kode unit (sama dengan `inventory_id`), dipakai lewat pencarian
 * manual yang sudah ada di daftar Unit Aset — bukan URL, supaya tidak terikat ke
 * satu tujuan (Admin vs app ToolsInspeksi) selama alur scan publik belum final.
 *
 * generate() mengembalikan Illuminate\Support\HtmlString; harus di-cast ke string
 * karena class ini pakai declare(strict_types=1).
 */
final class PncMonitoringAssetQrCodeService
{
    public function svg(string $content): string
    {
        return (string) QrCode::format('svg')
            ->size(300)
            ->margin(2)
            ->errorCorrection('H')
            ->generate($content);
    }

    public function png(string $content): string
    {
        return (string) QrCode::format('png')
            ->size(300)
            ->margin(2)
            ->errorCorrection('H')
            ->generate($content);
    }
}
