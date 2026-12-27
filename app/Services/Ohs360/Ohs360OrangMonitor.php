<?php

declare(strict_types=1);

namespace App\Services\Ohs360;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Monitoring orang OHS 360: satu baris per orang untuk satu shift, menyatukan
 * roster, tap RFID, SAP, status banned BeARC, dan true alert fatigue DMS.
 */
final class Ohs360OrangMonitor
{
    /** Status kehadiran; urutannya dipakai untuk mengurutkan daftar (yang perlu dicek dulu). */
    public const STATUS = [
        'belum_masuk' => 'Belum masuk',
        'masuk_libur' => 'Masuk saat off/cuti',
        'beda_shift' => 'Masuk beda shift',
        'tanpa_roster' => 'Masuk tanpa roster',
        'sap_tanpa_rfid' => 'Ada SAP, tanpa tap',
        'tanpa_jejak' => 'Tidak terpantau RFID',
        'hadir' => 'Hadir sesuai roster',
    ];

    /** Status orang yang terjadwal di shift ini. */
    private const TERJADWAL = ['hadir', 'sap_tanpa_rfid', 'belum_masuk', 'tanpa_jejak'];

    public const TANDA = [
        'banned' => 'Banned kemarin, tap masuk',
        'fatigue' => 'Alert fatigue',
        'pengawas_tanpa_sap' => 'Pengawas hadir, belum ada SAP',
    ];

    private const CACHE_DETIK = 300;

    public function __construct(private readonly Ohs360OrangReader $baca) {}

    /**
     * @return array{orang: list<array<string, mixed>>, libur: int, rfid_terakhir: ?string, gagal: list<string>, dibuat: string}
     *
     * @throws Throwable bila roster, RFID, atau master karyawan tidak terbaca
     */
    public function shift(Ohs360Shift $s): array
    {
        $kunci = 'ohs360:orang:v1:'.$s->kunci();
        $hasil = Cache::get($kunci);
        if (is_array($hasil)) {
            return $hasil;
        }

        // Tanpa tiga sumber ini statusnya pasti salah, jadi galat dibiarkan naik.
        $roster = $this->baca->roster($s);
        $aktivitas = $this->baca->aktivitas($s);
        $karyawan = $this->baca->karyawan($s);
        $jejak = $this->baca->jejak($s);

        $gagal = [];
        $bearc = $this->pelengkap('BeARC', fn (): array => $this->baca->bearc($s), $gagal);
        $fatigue = $this->pelengkap('Fatigue DMS', fn (): array => $this->baca->fatigue($s), $gagal);

        $hasil = self::susun($s->shift, $roster, $aktivitas, $karyawan, $jejak, $bearc, $fatigue)
            + ['gagal' => $gagal, 'dibuat' => now(Ohs360Shift::ZONA)->format('Y-m-d H:i')];
        if ($gagal === []) {
            Cache::put($kunci, $hasil, self::CACHE_DETIK);
        }

        return $hasil;
    }

    /**
     * Gabungkan semua sumber per SID (tanpa I/O).
     *
     * @return array{orang: list<array<string, mixed>>, libur: int, rfid_terakhir: ?string}
     */
    public static function susun(string $shift, array $roster, array $aktivitas, array $karyawan, array $jejak, array $bearc, array $fatigue): array
    {
        $roster = self::perSid($roster);
        $aktivitas = self::perSid($aktivitas);
        $karyawan = self::perSid($karyawan);
        $jejak = self::perSid($jejak);
        $bearc = self::perSid($bearc);
        $fatigue = self::perSid($fatigue);

        $orang = [];
        $libur = 0;
        $terakhir = null;
        // Kunci array yang seluruhnya angka menjadi int, jadi SID selalu dikembalikan ke string.
        foreach (array_keys($roster + $aktivitas) as $kunci) {
            $sid = (string) $kunci;
            $r = $roster[$kunci] ?? null;
            $a = $aktivitas[$kunci] ?? [];
            $masukAkhir = self::jam($a['masuk_akhir'] ?? null);
            $keluar = self::jam($a['keluar'] ?? null);
            $terakhir = max($terakhir, $masukAkhir, $keluar);

            $status = self::status($shift, $r, $a, isset($jejak[$kunci]));
            if ($status === null) {
                $libur += $r !== null && (int) $r['kerja'] === 0 ? 1 : 0;

                continue;
            }

            $k = $karyawan[$kunci] ?? [];
            $b = $bearc[$kunci] ?? [];
            $masuk = self::jam($a['masuk'] ?? null);
            $layer = (string) ($b['layer'] ?? '');
            $sap = (int) ($a['sap'] ?? 0);
            $nFatigue = (int) ($fatigue[$kunci]['n'] ?? 0);
            $banned = (int) ($b['banned'] ?? 0) === 1;
            $orang[] = [
                'sid' => $sid,
                'nama' => ($k['nm'] ?? '') !== '' ? $k['nm'] : $sid,
                'perusahaan' => ($k['pt'] ?? '') !== '' ? $k['pt'] : 'Tidak diketahui',
                'jabatan' => (string) ($k['jabatan'] ?? ''),
                'site' => self::site((string) ($k['site'] ?? ''), (string) ($a['site_rfid'] ?? '')),
                'site_rfid' => self::namaSite((string) ($a['site_rfid'] ?? '')),
                'gate' => (string) ($a['gate'] ?? ''),
                'permit' => (string) ($k['permit'] ?? ''),
                'roster' => (string) ($r['kode'] ?? ''),
                'status' => $status,
                'masuk' => $masuk,
                // Tap keluar hanya berarti bila sesudah tap masuk terakhir.
                'keluar' => $masuk !== null && $keluar !== null && $keluar > $masukAkhir ? $keluar : null,
                'layer' => $layer,
                'sap' => $sap,
                'fatigue' => $nFatigue,
                'banned' => $banned ? (string) ($b['alasan'] ?? 'BANNED') : '',
                'tanda' => array_values(array_filter([
                    $banned && $masuk !== null ? 'banned' : null,
                    $nFatigue > 0 ? 'fatigue' : null,
                    $status === 'hadir' && $layer !== '' && $sap === 0 ? 'pengawas_tanpa_sap' : null,
                ])),
            ];
        }

        $urut = array_flip(array_keys(self::STATUS));
        usort($orang, static fn (array $x, array $y): int => [$urut[$x['status']], $x['nama'], $x['sid']] <=> [$urut[$y['status']], $y['nama'], $y['sid']]);

        return ['orang' => $orang, 'libur' => $libur, 'rfid_terakhir' => $terakhir];
    }

    /**
     * Status satu orang di shift ini; null = tidak terkait shift ini
     * (libur dan tidak tap, atau bekerja di shift satunya).
     *
     * @param  array<string, mixed>|null  $r
     * @param  array<string, mixed>  $a
     */
    public static function status(string $shift, ?array $r, array $a, bool $adaJejak): ?string
    {
        $tapIni = (int) ($a["n_{$shift}"] ?? 0) > 0;
        $shiftRoster = self::shiftRoster($r);

        if ($shiftRoster === $shift) {
            return match (true) {
                $tapIni => 'hadir',
                (int) ($a['sap'] ?? 0) > 0 => 'sap_tanpa_rfid',
                $adaJejak => 'belum_masuk',
                default => 'tanpa_jejak',
            };
        }
        if (! $tapIni) {
            return null;
        }
        if ($r === null) {
            return 'tanpa_roster';
        }
        if ($shiftRoster === null) {
            return 'masuk_libur';
        }

        // Sudah tap di shift rosternya sendiri = keluar-masuk gate biasa, bukan salah shift.
        return (int) ($a["n_{$shiftRoster}"] ?? 0) > 0 ? null : 'beda_shift';
    }

    /**
     * @param  list<array<string, mixed>>  $orang
     * @param  array{site?: string, perusahaan?: string, status?: string, tanda?: string, q?: string}  $f
     * @return list<array<string, mixed>>
     */
    public static function saring(array $orang, array $f): array
    {
        $q = mb_strtolower(trim($f['q'] ?? ''));

        return array_values(array_filter($orang, static fn (array $o): bool => (($f['site'] ?? '') === '' || $o['site'] === $f['site'])
            && (($f['perusahaan'] ?? '') === '' || $o['perusahaan'] === $f['perusahaan'])
            && (($f['status'] ?? '') === '' || $o['status'] === $f['status'])
            && (($f['tanda'] ?? '') === '' || in_array($f['tanda'], $o['tanda'], true))
            && ($q === '' || str_contains(mb_strtolower($o['nama'].' '.$o['sid'].' '.$o['jabatan']), $q))));
    }

    /**
     * @param  list<array<string, mixed>>  $orang
     * @return array<string, mixed>
     */
    public static function ringkas(array $orang): array
    {
        $n = ['total' => count($orang), 'terjadwal' => 0, 'tap' => 0]
            + array_fill_keys(array_keys(self::STATUS), 0)
            + array_fill_keys(array_keys(self::TANDA), 0);
        foreach ($orang as $o) {
            $n[$o['status']]++;
            $n['terjadwal'] += in_array($o['status'], self::TERJADWAL, true) ? 1 : 0;
            $n['tap'] += $o['masuk'] !== null ? 1 : 0;
            foreach ($o['tanda'] as $t) {
                $n[$t]++;
            }
        }
        $n['persen_hadir'] = $n['terjadwal'] > 0 ? round($n['hadir'] * 100 / $n['terjadwal'], 1) : null;

        return $n;
    }

    /**
     * @param  list<array<string, mixed>>  $orang
     * @return list<array<string, mixed>> ringkasan per nilai kolom, terjadwal terbanyak dulu
     */
    public static function per(array $orang, string $kolom): array
    {
        $grup = [];
        foreach ($orang as $o) {
            $grup[$o[$kolom]][] = $o;
        }
        $hasil = [];
        foreach ($grup as $nama => $isi) {
            $hasil[] = ['nama' => (string) $nama] + self::ringkas($isi);
        }
        usort($hasil, static fn (array $x, array $y): int => [$y['terjadwal'], $x['nama']] <=> [$x['terjadwal'], $y['nama']]);

        return $hasil;
    }

    /** @param array<string, mixed>|null $r */
    private static function shiftRoster(?array $r): ?string
    {
        if ($r === null || (int) $r['kerja'] !== 1) {
            return null;
        }

        return str_starts_with((string) $r['kode'], 'N') ? Ohs360Shift::MALAM : Ohs360Shift::SIANG;
    }

    private static function site(string $dedicated, string $rfid): string
    {
        return self::namaSite($dedicated) ?: (self::namaSite($rfid) ?: 'Tidak diketahui');
    }

    private static function namaSite(string $site): string
    {
        $site = trim($site);

        return $site === 'PMO' ? 'BMO 1' : $site;
    }

    /** minIf/maxIf tanpa baris menghasilkan 1970; itu berarti tidak ada tap. */
    private static function jam(mixed $nilai): ?string
    {
        $t = substr((string) $nilai, 0, 16);

        return $t === '' || str_starts_with($t, '1970') ? null : $t;
    }

    /** @return array<array-key, array<string, mixed>> */
    private static function perSid(array $baris): array
    {
        return array_column($baris, null, 'kunci');
    }

    /** @param list<string> $gagal */
    private function pelengkap(string $nama, callable $ambil, array &$gagal): array
    {
        try {
            return $ambil();
        } catch (Throwable $e) {
            Log::warning("Ohs360OrangMonitor: {$nama} gagal dibaca: ".$e->getMessage());
            $gagal[] = $nama;

            return [];
        }
    }
}
