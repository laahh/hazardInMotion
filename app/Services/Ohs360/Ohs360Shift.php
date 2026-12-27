<?php

declare(strict_types=1);

namespace App\Services\Ohs360;

use Carbon\CarbonImmutable;

/**
 * Satu shift pada satu tanggal kerja, beserta jendela waktunya (WITA).
 *
 *   check-in  siang 04:00–15:00, malam 15:00–04:00 hari berikutnya
 *   SAP       siang 06:00–18:00, malam 18:00–06:00 hari berikutnya
 * Batasnya mengikuti spesifikasi Weekly OHS Divisi KPI §6.10.
 */
final class Ohs360Shift
{
    public const ZONA = 'Asia/Makassar';

    public const SIANG = 'siang';

    public const MALAM = 'malam';

    /** Check-out masih dianggap milik shift ini sampai sekian jam sejak check-in dibuka. */
    private const JAM_CARI_KELUAR = 20;

    public function __construct(
        public readonly CarbonImmutable $tanggal,
        public readonly string $shift,
    ) {}

    public static function sekarang(?CarbonImmutable $kini = null): self
    {
        $kini = ($kini ?? CarbonImmutable::now(self::ZONA))->setTimezone(self::ZONA);
        $hari = $kini->startOfDay();

        return match (true) {
            $kini->hour < 4 => new self($hari->subDay(), self::MALAM),
            $kini->hour < 15 => new self($hari, self::SIANG),
            default => new self($hari, self::MALAM),
        };
    }

    /** Input kosong / tidak valid / di masa depan kembali ke shift yang sedang berjalan. */
    public static function dari(string $tanggal, string $shift, ?CarbonImmutable $kini = null): self
    {
        $kini = ($kini ?? CarbonImmutable::now(self::ZONA))->setTimezone(self::ZONA);
        $bawaan = self::sekarang($kini);
        $shift = in_array($shift, [self::SIANG, self::MALAM], true) ? $shift : $bawaan->shift;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return new self($bawaan->tanggal, $shift);
        }
        $t = CarbonImmutable::createFromFormat('!Y-m-d', $tanggal, self::ZONA);

        return new self($t->gt($kini) ? $bawaan->tanggal : $t, $shift);
    }

    public function kunci(): string
    {
        return $this->tanggal->toDateString().':'.$this->shift;
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function jendelaMasuk(?string $shift = null): array
    {
        return ($shift ?? $this->shift) === self::SIANG
            ? [$this->tanggal->setTime(4, 0), $this->tanggal->setTime(15, 0)]
            : [$this->tanggal->setTime(15, 0), $this->tanggal->addDay()->setTime(4, 0)];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function jendelaKerja(): array
    {
        return $this->shift === self::SIANG
            ? [$this->tanggal->setTime(6, 0), $this->tanggal->setTime(18, 0)]
            : [$this->tanggal->setTime(18, 0), $this->tanggal->addDay()->setTime(6, 0)];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function jendelaKeluar(): array
    {
        $mulai = $this->jendelaMasuk()[0];

        return [$mulai, $mulai->addHours(self::JAM_CARI_KELUAR)];
    }

    /** Check-in shift ini masih bisa bertambah. */
    public function berjalan(?CarbonImmutable $kini = null): bool
    {
        return ($kini ?? CarbonImmutable::now(self::ZONA))->lt($this->jendelaMasuk()[1]);
    }

    public function belumMulai(?CarbonImmutable $kini = null): bool
    {
        return ($kini ?? CarbonImmutable::now(self::ZONA))->lt($this->jendelaMasuk()[0]);
    }
}
