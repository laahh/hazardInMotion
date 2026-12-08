<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\OASe\OaseCompany;
use App\Models\OASe\OaseSite;
use Illuminate\Database\Seeder;

/** Master site & perusahaan untuk dropdown Event Planner — bisa diedit lagi lewat DB. */
class OaseReferenceDataSeeder extends Seeder
{
    private const SITES = [
        'LMO' => 'Lati Mining Operation',
        'SMO' => 'Suaran Mining Operation',
        'BMO1' => 'Binungan Mining Operation 1',
        'BMO2' => 'Binungan Mining Operation 2',
        'GMO' => 'Gurimbang Mining Operation',
    ];

    private const COMPANIES = [
        'PT Berau Coal',
        'PT Pamapersada Nusantara',
        'PT Bukit Makmur Mandiri Utama',
        'PT Darma Henwa',
        'PT Fajar Anugerah Dinamika',
        'PT Madhani Talatah Nusantara',
    ];

    public function run(): void
    {
        foreach (self::SITES as $code => $name) {
            OaseSite::query()->updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }

        foreach (self::COMPANIES as $name) {
            OaseCompany::query()->updateOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
