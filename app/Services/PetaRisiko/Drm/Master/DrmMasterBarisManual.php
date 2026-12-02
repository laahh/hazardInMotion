<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm\Master;

use App\Models\DrmMasterBarisManualPengajuan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Baris HIRA (M01) yang sumbernya BUKAN dokumen HIRA/sync — aktivitas perusahaan yang belum tercakup di master,
 * diinput manual (keputusan user 2 Des 2026, /peta-risiko-pja/master tab "Input Manual"). Submit TIDAK langsung
 * menulis ke drm_master_baris — ajukan() cuma membuat pengajuan PENDING (drm_master_baris_manual_pengajuan);
 * setujui() baru benar-benar menulis (keputusan user 2 Des 2026, sama alur dengan status relevansi: self-approval
 * dibolehkan, approver dari config('peta_risiko_drm.master.approver')).
 *
 * Beda dengan form "Tambah baris HIRA" biasa: ri & aid TIDAK diketik manual (keduanya kunci HIRA asli, rawan
 * bentrok dengan ID yang nanti muncul dari sync), melainkan dialokasikan otomatis di rentang khusus yang tidak
 * pernah dipakai data HIRA asli (lihat AWAL_RI/AWAL_AID). Kelompok aktivitas baru selalu 'K0' (Lainnya) — editor
 * mengkategorikan ulang lewat tab Kelompok aktivitas (M02) bila perlu.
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
     */
    public function ajukan(array $data, ?int $diajukanOlehId, ?string $diajukanOlehNama): DrmMasterBarisManualPengajuan
    {
        return DrmMasterBarisManualPengajuan::create([
            'status' => DrmMasterBarisManualPengajuan::STATUS_PENDING,
            'data' => $data,
            'diajukan_oleh_id' => $diajukanOlehId,
            'diajukan_oleh_nama' => $diajukanOlehNama,
        ]);
    }

    /**
     * Setujui satu pengajuan: baru di sini baris benar-benar ditulis ke drm_master_baris (+ drm_master_aktivitas
     * bila aktivitasnya baru). Satu transaksi dengan lockForUpdate() supaya dua approver tidak memproses
     * pengajuan yang sama dua kali.
     *
     * @return int ri baris yang baru dibuat
     */
    public function setujui(DrmMasterBarisManualPengajuan $p, int $approverId, string $approverNama): int
    {
        return DB::transaction(function () use ($p, $approverId, $approverNama) {
            $locked = DrmMasterBarisManualPengajuan::whereKey($p->getKey())->lockForUpdate()->firstOrFail();
            if (! $locked->isPending()) {
                throw new RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
            }

            $data = (array) $locked->data;
            $aid = $this->resolveAtauBuatAid((string) $data['aktivitas'], $approverId);
            $ri = $this->alokasiBerikutnya('drm_master_baris', 'ri', self::AWAL_RI);
            $nilai = [...$data, 'ri' => $ri, 'aid' => $aid, 'sumber' => 'manual', 'idh' => '',
                'diubah_oleh' => $approverId, 'created_at' => now(), 'updated_at' => now()];
            DB::table('drm_master_baris')->insert($nilai);
            $this->db->catat('drm_master_baris', (string) $ri, 'setujui', null, $nilai);

            $locked->update([
                'status' => DrmMasterBarisManualPengajuan::STATUS_APPROVED,
                'ri_hasil' => $ri,
                'direview_oleh_id' => $approverId,
                'direview_oleh_nama' => $approverNama,
                'direview_pada' => now(),
            ]);

            return $ri;
        });
    }

    /** Tolak satu pengajuan. Tidak menyentuh drm_master_baris/drm_master_aktivitas sama sekali. */
    public function tolak(DrmMasterBarisManualPengajuan $p, int $approverId, string $approverNama, string $catatan): void
    {
        $p->update([
            'status' => DrmMasterBarisManualPengajuan::STATUS_REJECTED,
            'direview_oleh_id' => $approverId,
            'direview_oleh_nama' => $approverNama,
            'direview_pada' => now(),
            'catatan_review' => $catatan,
        ]);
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
