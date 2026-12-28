<?php

declare(strict_types=1);

namespace App\Support\Akses;

use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** Satu-satunya tempat menjawab "boleh masuk modul ini?" dan "record siapa yang boleh dilihat?". */
final class AksesModul
{
    /** Modul yang menjaga URI rute ini, atau null bila tidak diatur di config/akses_modul.php. */
    public static function modulUntuk(string $uri, string $metode): ?string
    {
        $menulis = ! in_array(strtoupper($metode), ['GET', 'HEAD', 'OPTIONS'], true);

        foreach (config('akses_modul.aturan', []) as $aturan) {
            if (($aturan['tulis'] ?? false) && ! $menulis) {
                continue;
            }
            if (Str::is($aturan['uri'], $uri)) {
                return $aturan['modul'];
            }
        }

        return null;
    }

    public static function boleh(?User $user, string $modul): bool
    {
        if ($user === null) {
            return false;
        }

        $daftar = config('akses_modul.modul', []);
        if (! array_key_exists($modul, $daftar)) {
            return false;
        }

        return $daftar[$modul] === null
            || $user->isAdmin()
            || array_intersect(self::slugRole($user), $daftar[$modul]) !== [];
    }

    /**
     * Perusahaan + site yang boleh dilihat. null = semua; [] = tidak ada.
     *
     * Role terbatas menang atas role penuh, sama seperti perilaku lama peta & CCTV.
     *
     * @return list<array{perusahaan: string, site: string}>|null
     */
    public static function lingkup(?User $user): ?array
    {
        if ($user === null) {
            return [];
        }
        if ($user->isAdmin()) {
            return null;
        }

        $slug = self::slugRole($user);
        $terbatas = array_intersect_key(config('akses_modul.lingkup', []), array_flip($slug));
        if ($terbatas !== []) {
            return array_values(array_unique($terbatas, SORT_REGULAR));
        }

        return array_intersect($slug, config('akses_modul.lingkup_penuh', [])) !== [] ? null : [];
    }

    /** @param list<string|null> $site */
    public static function dalamLingkup(?User $user, ?string $perusahaan, array $site): bool
    {
        $lingkup = self::lingkup($user);
        if ($lingkup === null) {
            return true;
        }

        $site = array_map(self::rapikan(...), $site);
        foreach ($lingkup as $izin) {
            if (self::rapikan($perusahaan) === self::rapikan($izin['perusahaan'])
                && in_array(self::rapikan($izin['site']), $site, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Saring query ke lingkup user.
     *
     * @param  list<string>  $kolomSite
     */
    public static function saring(Builder $query, ?User $user, string $kolomPerusahaan, array $kolomSite): void
    {
        $lingkup = self::lingkup($user);
        if ($lingkup === null) {
            return;
        }

        $query->where(function ($q) use ($lingkup, $kolomPerusahaan, $kolomSite): void {
            $q->whereRaw('1 = 0');
            foreach ($lingkup as $izin) {
                $q->orWhere(function ($per) use ($izin, $kolomPerusahaan, $kolomSite): void {
                    $per->whereRaw("UPPER(TRIM({$kolomPerusahaan})) = ?", [self::rapikan($izin['perusahaan'])])
                        ->where(function ($s) use ($izin, $kolomSite): void {
                            foreach ($kolomSite as $kolom) {
                                $s->orWhereRaw("UPPER(TRIM({$kolom})) = ?", [self::rapikan($izin['site'])]);
                            }
                        });
                });
            }
        });
    }

    /** @return list<string> */
    private static function slugRole(User $user): array
    {
        return $user->roles->pluck('slug')->all();
    }

    private static function rapikan(?string $nilai): string
    {
        return mb_strtoupper(trim((string) $nilai));
    }
}
