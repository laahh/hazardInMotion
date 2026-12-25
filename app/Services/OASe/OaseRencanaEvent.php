<?php

declare(strict_types=1);

namespace App\Services\OASe;

use App\Models\OASe\OaseEvent;
use Illuminate\Support\Facades\Schema;

/**
 * Isian "Rencana" sebuah event OASe: Reference / Standard, Potensi Kejadian
 * Utama (Major Event), Critical Control Preventive & Mitigative. Dipakai
 * bersama form Event Planner (opsional) dan modal Rencana di Execution
 * Tracker (wajib sebelum checklist).
 *
 * Kolom lama critical_controls selalu diisi gabungan Preventive + Mitigative,
 * karena itulah yang diverifikasi di checklist & dibaca laporan Excel.
 * Sebelum migrasi 2026_12_21_110000 jalan, hanya bentuk lama (Reference +
 * Critical Control) yang dipakai supaya halaman tidak error.
 */
class OaseRencanaEvent
{
    /**
     * nama field => [judul, keterangan, placeholder].
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function kolom(?bool $skemaBaru = null): array
    {
        $skemaBaru ??= self::skemaBaru();
        $reference = ['references' => ['Reference / Standard', 'Acuan yang dipakai saat assessment.', 'mis. Standar internal / SOP']];

        if (!$skemaBaru) {
            return $reference + [
                'critical_controls' => ['Critical Control', 'Diverifikasi satu per satu di checklist.', 'mis. Verifikasi LOTO'],
            ];
        }

        return $reference + [
            'major_events' => ['Potensi Kejadian Utama (Major Event)', 'Kejadian besar yang berpotensi terjadi dari aktivitas ini.', 'mis. Unit terguling di ramp'],
            'critical_controls_preventive' => ['Critical Control - Preventive', 'Pengendalian untuk mencegah Major Event.', 'mis. Pemeriksaan tanggul pengaman'],
            'critical_controls_mitigative' => ['Critical Control - Mitigative', 'Pengendalian untuk menurunkan keparahan jika Major Event terjadi.', 'mis. ROPS & seat belt'],
        ];
    }

    public static function skemaBaru(): bool
    {
        static $ada = null;

        return $ada ??= Schema::hasColumn('oase_events', 'critical_controls_mitigative');
    }

    /**
     * Isi awal tiap daftar. Event lama tanpa pemisahan Preventive/Mitigative:
     * critical_controls lamanya ditaruh di Preventive supaya tidak hilang.
     *
     * @return array<string, list<string>>
     */
    public static function isi(OaseEvent $event, ?bool $skemaBaru = null): array
    {
        $skemaBaru ??= self::skemaBaru();
        $isi = [];
        foreach (array_keys(self::kolom($skemaBaru)) as $nama) {
            $isi[$nama] = self::bersihkan($event->{$nama});
        }

        if ($skemaBaru && $isi['critical_controls_preventive'] === [] && $isi['critical_controls_mitigative'] === []) {
            $isi['critical_controls_preventive'] = self::bersihkan($event->critical_controls);
        }

        return $isi;
    }

    /** Semua daftar terisi minimal 1 (syarat masuk checklist). */
    public static function lengkap(OaseEvent $event, ?bool $skemaBaru = null): bool
    {
        foreach (array_keys(self::kolom($skemaBaru)) as $nama) {
            if (self::bersihkan($event->{$nama}) === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * Aturan validasi untuk semua daftar.
     *
     * @return array{0: array<string, list<string>>, 1: array<string, string>}
     */
    public static function aturan(bool $wajib, ?bool $skemaBaru = null): array
    {
        $aturan = [];
        $pesan = [];
        foreach (self::kolom($skemaBaru) as $nama => [$judul]) {
            $aturan[$nama] = $wajib ? ['required', 'array', 'min:1', 'max:30'] : ['nullable', 'array', 'max:30'];
            $aturan[$nama.'.*'] = ['nullable', 'string', 'max:255'];
            $pesan[$nama.'.required'] = "{$judul} wajib diisi minimal 1.";
            $pesan[$nama.'.*.max'] = "Isian {$judul} maksimal 255 karakter.";
        }

        return [$aturan, $pesan];
    }

    /**
     * Ambil & bersihkan semua daftar dari input, plus critical_controls gabungan.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, list<string>>
     */
    public static function dariInput(array $input, ?bool $skemaBaru = null): array
    {
        $data = [];
        foreach (array_keys(self::kolom($skemaBaru)) as $nama) {
            $data[$nama] = self::bersihkan($input[$nama] ?? []);
        }

        if (array_key_exists('critical_controls_preventive', $data)) {
            $data['critical_controls'] = array_values(array_unique(array_merge(
                $data['critical_controls_preventive'],
                $data['critical_controls_mitigative']
            )));
        }

        return $data;
    }

    /**
     * @param  mixed  $daftar
     * @return list<string>
     */
    public static function bersihkan($daftar): array
    {
        return collect(is_array($daftar) ? $daftar : [])
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn (string $v) => $v !== '')
            ->unique()
            ->values()
            ->all();
    }
}
