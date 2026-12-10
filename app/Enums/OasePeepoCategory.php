<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Kategori PEEPO Master Checklist. Nilai string SAMA dengan yang sudah lama
 * dipakai sebagai free-text di oase_findings.peepo & execution/form.blade.php
 * — sengaja disamakan supaya konsisten, bukan menambah kosakata baru.
 */
enum OasePeepoCategory: string
{
    case People = 'People';
    case Equipment = 'Equipment';
    case Environment = 'Environment';
    case Procedure = 'Procedure';
    case Organization = 'Organization';

    public function letter(): string
    {
        return match ($this) {
            self::People => 'A',
            self::Equipment => 'B',
            self::Environment => 'C',
            self::Procedure => 'D',
            self::Organization => 'E',
        };
    }

    public function label(): string
    {
        return "{$this->letter()}. {$this->value}";
    }

    /** @return list<self> urutan tampil A-E. */
    public static function ordered(): array
    {
        return [self::People, self::Equipment, self::Environment, self::Procedure, self::Organization];
    }
}
