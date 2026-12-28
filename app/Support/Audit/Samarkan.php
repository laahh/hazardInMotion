<?php

declare(strict_types=1);

namespace App\Support\Audit;

/** Menyamarkan data pribadi sebelum dikirim ke browser. */
final class Samarkan
{
    public const TERSEMBUNYI = '••••';

    public static function email(?string $email): string
    {
        $email = trim((string) $email);
        $posisi = strrpos($email, '@');
        if ($posisi === false) {
            return $email === '' ? '' : self::TERSEMBUNYI;
        }

        return mb_substr($email, 0, 1).self::TERSEMBUNYI.substr($email, $posisi);
    }

    public static function telepon(?string $nomor): string
    {
        $angka = preg_replace('/\D/', '', (string) $nomor) ?? '';
        if ($angka === '') {
            return '';
        }

        return strlen($angka) < 8 ? self::TERSEMBUNYI : self::TERSEMBUNYI.substr($angka, -3);
    }
}
