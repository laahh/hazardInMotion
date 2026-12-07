<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\OASe\OaseCompany;
use App\Models\OASe\OaseSite;
use Illuminate\Database\Seeder;

/** Site & company contoh, sama dengan data dummy prototype HTML OASe. */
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
        'Mitra Demo 1',
        'Mitra Demo 2',
        'Mitra Demo 3',
        'Mitra Demo 4',
        'Mitra Demo 5',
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
