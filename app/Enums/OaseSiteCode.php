<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Daftar site OASe (Mini CA) — tetap/hardcode (bukan master tabel DB),
 * sesuai permintaan: daftar site operasional BC tidak perlu dikelola lewat DB.
 */
enum OaseSiteCode: string
{
    case Bmo1 = 'BMO 1';
    case Bmo2 = 'BMO 2';
    case Bmo3 = 'BMO 3';
    case Smo = 'SMO';
    case Gmo = 'GMO';
    case Lmo = 'LMO';
    case Eksplorasi = 'EKSPLORASI';
    case Marine = 'MARINE';
    case Ho = 'HO';

    /**
     * Daftar site untuk dropdown/filter — bentuk object {code, name} supaya
     * drop-in pengganti collection Eloquent OaseSite lama (properti sama).
     *
     * @return list<object{code: string, name: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $site) => (object) ['code' => $site->value, 'name' => $site->value],
            self::cases()
        );
    }
}
