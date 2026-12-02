<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm\Master;

use Illuminate\Support\Facades\DB;

/**
 * Tambah baris HIRA (M01) yang sumbernya BUKAN dokumen HIRA/sync — aktivitas perusahaan yang belum tercakup di
 * master, diinput manual (keputusan user 2 Des 2026, /peta-risiko-pja/master tab "Input Manual"). Beda dengan
 * form "Tambah baris HIRA" biasa: ri & aid TIDAK diketik manual (keduanya kunci HIRA asli, rawan bentrok dengan
 * ID yang nanti muncul dari sync), melainkan dialokasikan otomatis di rentang khusus yang tidak pernah dipakai
 * data HIRA asli (lihat AWAL_RI/AWAL_AID). Kelompok aktivitas baru selalu 'K0' (Lainnya) — editor mengkategorikan
 * ulang lewat tab Kelompok aktivitas (M02) bila perlu.
 */
final class DrmMasterBarisManual
{
    /** Baris HIRA asli (sync/unggah) memakai ID dari dokumen sumber — jauh di bawah ini dalam praktiknya. */
    private const AWAL_RI = 9000000;

    private const AWAL_AID = 900000;

    public function __construct(private readonly DrmMasterDb $db)
    {
    }

    /**
     * @param  array{aktivitas: string, sub: string, bahaya: string, kb: string, umum: bool, aktif: bool, catatan: string,
     *     item_sumber_observasi?: string, item_sumber_oak?: string, item_sumber_ketidaksesuaian?: string}  $data
     * @return int ri baris yang baru dibuat
     */
    public function tambah(array $data, ?int $user): int
    {
        return DB::transaction(function () use ($data, $user) {
            $aid = $this->resolveAtauBuatAid($data['aktivitas'], $user);
            $ri = $this->alokasiBerikutnya('drm_master_baris', 'ri', self::AWAL_RI);
            $nilai = [...$data, 'ri' => $ri, 'aid' => $aid, 'sumber' => 'manual', 'idh' => '',
                'diubah_oleh' => $user, 'created_at' => now(), 'updated_at' => now()];
            DB::table('drm_master_baris')->insert($nilai);
            $this->db->catat('drm_master_baris', (string) $ri, 'tambah', null, $nilai);

            return $ri;
        });
    }

    /** Cocokkan ke drm_master_aktivitas yang sudah ada (tanpa pandang besar-kecil huruf/spasi), atau buat baru. */
    private function resolveAtauBuatAid(string $aktivitas, ?int $user): int
    {
        $teks = trim($aktivitas);
        $ada = DB::table('drm_master_aktivitas')->whereRaw('LOWER(TRIM(aktivitas)) = ?', [mb_strtolower($teks)])->first();
        if ($ada !== null) {
            return (int) $ada->aid;
        }
        $aid = $this->alokasiBerikutnya('drm_master_aktivitas', 'aid', self::AWAL_AID);
        $nilai = ['aid' => $aid, 'aktivitas' => $teks, 'kelompok' => 'K0', 'diubah_oleh' => $user, 'created_at' => now(), 'updated_at' => now()];
        DB::table('drm_master_aktivitas')->insert($nilai);
        $this->db->catat('drm_master_aktivitas', (string) $aid, 'tambah', null, $nilai);

        return $aid;
    }

    private function alokasiBerikutnya(string $tabel, string $kolom, int $awal): int
    {
        $terbesar = DB::table($tabel)->where($kolom, '>=', $awal)->max($kolom);

        return $terbesar !== null ? ((int) $terbesar) + 1 : $awal;
    }
}
