<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm\Master;

use App\Services\PetaRisiko\Drm\DrmMaster;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Logika halaman /peta-risiko-pja/master/relevansi: satu baris tampilan = satu kombinasi (ri, site, perusahaan)
 * dari DrmMasterGrup::eksporBarisLazy(), digabung dengan tiga status tersimpan (drm_status_relevansi_aktivitas,
 * drm_status_relevansi_bahaya, drm_status_aktivitas_harian — lihat migration pembuatnya untuk granularitas
 * masing-masing). Alur unduh → edit → unggah → pratinjau → terapkan sama pola dengan DrmMasterBarisUnggah,
 * termasuk deteksi konflik via DrmStatusRelevansiExcel::versi().
 */
final class DrmStatusRelevansiUnggah
{
    public function __construct(private readonly DrmMasterGrup $grup, private readonly DrmMasterDb $db)
    {
    }

    /** Kunci pencocokan (site, perusahaan, aktivitas) — sama pola dengan DrmMaster::crcLokasi(). */
    public function kunciAktivitas(string $site, string $perusahaan, string $aktivitas): int
    {
        return crc32(DrmMaster::norm($site).'|'.DrmMaster::norm($perusahaan).'|'.DrmMaster::norm($aktivitas));
    }

    /**
     * Baris unik (ri, site, perusahaan), digabung dengan status saat ini (bawaan 'relevan' bila belum pernah diisi).
     * Baris tanpa Site atau Perusahaan dilewati — status di halaman ini butuh keduanya supaya tahu kombinasi mana
     * yang disimpan. "Perusahaan" di sini adalah PIC Perusahaan RESMI per detlok (drm_master_lokasi_pic, sama
     * sumber dengan /master/pic — keputusan user 1 Des 2026, lebih sempit & terkurasi dibanding personil PJA):
     * lokasi yang belum diisi PIC-nya tidak akan muncul sama sekali di halaman ini.
     *
     * Filter site/pja di-saring LAGI di sini per baris (koreksi 2 Des 2026): eksporBarisLazy() sendiri hanya
     * memakai site/pja sebagai syarat KELULUSAN satu ri (minimal satu lokasinya cocok), lalu tetap meng-yield
     * SEMUA lokasi × perusahaan milik ri itu lintas site/grup lain (by design untuk unduhan CSV penuh di
     * /master/grup). Untuk halaman relevansi ini filter site harus benar-benar MEMBATASI baris yang tampil,
     * jadi baris yang site/perusahaannya tidak cocok filter dibuang di sini, tidak diteruskan ke eksporBarisLazy.
     *
     * @param  array{kb?: string, kelompok?: string, grup?: string, site?: string, pja?: string, q?: string}  $filter
     * @return list<array{ri: int, site: string, perusahaan: string, aktivitas: string, sub: string, bahaya: string, status_aktivitas: string, status_bahaya: string, status_harian: string}>
     */
    public function ekspor(array $filter = []): array
    {
        $siteFilter = (string) ($filter['site'] ?? '');
        $pjaFilter = (string) ($filter['pja'] ?? '');
        $aktStatus = DB::table('drm_status_relevansi_aktivitas')->pluck('status', 'kunci');
        $bahayaStatus = [];
        foreach (DB::table('drm_status_relevansi_bahaya')->get(['ri', 'site', 'perusahaan', 'status']) as $b) {
            $bahayaStatus[$b->ri.'|'.$b->site.'|'.$b->perusahaan] = (string) $b->status;
        }
        $hariIni = now()->toDateString();
        $harianStatus = DB::table('drm_status_aktivitas_harian')->where('tanggal', $hariIni)->pluck('status', 'kunci');

        $rows = [];
        $dilihat = [];
        foreach ($this->grup->eksporBarisLazy($filter, pakaiPic: true) as $b) {
            if ($b['site'] === '' || $b['perusahaan'] === '') {
                continue;
            }
            if ($siteFilter !== '' && $b['site'] !== $siteFilter) {
                continue;
            }
            if ($pjaFilter !== '' && $b['perusahaan'] !== $pjaFilter) {
                continue;
            }
            $kunciRow = $b['ri'].'|'.$b['site'].'|'.$b['perusahaan'];
            if (isset($dilihat[$kunciRow])) {
                // Baris HIRA ini muncul lagi lewat detail lokasi/grup lain dengan Site+Perusahaan yang sama
                // (lihat dokblok eksporBarisLazy) — status di halaman ini per (ri, site, perusahaan) saja.
                continue;
            }
            $dilihat[$kunciRow] = true;
            $ka = $this->kunciAktivitas($b['site'], $b['perusahaan'], $b['aktivitas']);
            $rows[] = [
                'ri' => (int) $b['ri'], 'site' => $b['site'], 'perusahaan' => $b['perusahaan'],
                'aktivitas' => $b['aktivitas'], 'sub' => $b['sub'], 'bahaya' => $b['bahaya'],
                'status_aktivitas' => (string) ($aktStatus[$ka] ?? 'relevan'),
                'status_bahaya' => (string) ($bahayaStatus[$kunciRow] ?? 'relevan'),
                'status_harian' => (string) ($harianStatus[$ka] ?? 'relevan'),
            ];
        }
        usort($rows, fn ($x, $y) => strcmp($x['site'], $y['site']) ?: strcmp($x['perusahaan'], $y['perusahaan'])
            ?: strcmp($x['aktivitas'], $y['aktivitas']) ?: strcmp($x['bahaya'], $y['bahaya']));

        return $rows;
    }

    /**
     * Kelompokkan baris flat ekspor() untuk tampilan halaman (koreksi 1 Des 2026, keputusan user): satu kelompok
     * = (site, perusahaan, aktivitas), dengan status_aktivitas & status_harian SEKALI per kelompok — bukan
     * diulang di tiap baris bahaya-risiko, yang sebelumnya bikin tabel membengkak untuk aktivitas dengan banyak
     * bahaya-risiko (status_aktivitas/status_harian memang berlaku per aktivitas, bukan per bahaya, jadi
     * mengulangnya di tiap baris cuma duplikasi tampilan). Excel & pratinjau/terapkan tetap pakai ekspor() flat —
     * ini murni untuk HTML di index().
     *
     * @param  list<array<string, mixed>>  $rows  hasil ekspor()
     * @return list<array{site: string, perusahaan: string, aktivitas: string, status_aktivitas: string, status_harian: string, bahaya: list<array{ri: int, sub: string, bahaya: string, status_bahaya: string}>}>
     */
    public function kelompokkan(array $rows): array
    {
        $grup = [];
        foreach ($rows as $r) {
            $kunci = $r['site'].'|'.$r['perusahaan'].'|'.$r['aktivitas'];
            $grup[$kunci] ??= [
                'site' => $r['site'], 'perusahaan' => $r['perusahaan'], 'aktivitas' => $r['aktivitas'],
                'status_aktivitas' => $r['status_aktivitas'], 'status_harian' => $r['status_harian'], 'bahaya' => [],
            ];
            $grup[$kunci]['bahaya'][] = ['ri' => $r['ri'], 'sub' => $r['sub'], 'bahaya' => $r['bahaya'], 'status_bahaya' => $r['status_bahaya']];
        }

        return array_values($grup);
    }

    /** Label kolom untuk pesan pratinjau/riwayat. */
    private const LABEL = [
        'status_aktivitas' => 'Status relevansi Aktivitas',
        'status_bahaya' => 'Status relevansi Bahaya Resiko per Aktivitas',
        'status_harian' => 'Status aktivitas (daily)',
    ];

    /**
     * @param  list<array<string, mixed>>  $berkasRows  hasil DrmStatusRelevansiExcel::baca()
     * @return array{ubah: list<array<string, mixed>>, galat: list<array<string, mixed>>, konflik: list<array<string, mixed>>, tetap: int, total: int}
     */
    public function pratinjau(array $berkasRows): array
    {
        $current = [];
        foreach ($this->ekspor() as $c) {
            $current[$c['ri'].'|'.$c['site'].'|'.$c['perusahaan']] = $c;
        }

        $hasil = ['ubah' => [], 'galat' => [], 'konflik' => [], 'tetap' => 0, 'total' => count($berkasRows)];
        $sudah = [];
        foreach ($berkasRows as $r) {
            $label = ['baris' => $r['baris'], 'ri' => $r['ri'], 'site' => $r['site'], 'perusahaan' => $r['perusahaan']];
            if ($r['ri'] === 0 || $r['site'] === '' || $r['perusahaan'] === '') {
                $hasil['galat'][] = [...$label, 'pesan' => 'Baris Excel '.$r['baris'].': ID baris / Site / Perusahaan kosong atau ID bukan angka.'];

                continue;
            }
            $kunciRow = $r['ri'].'|'.$r['site'].'|'.$r['perusahaan'];
            if (isset($sudah[$kunciRow])) {
                $hasil['galat'][] = [...$label, 'pesan' => 'Baris ini (ID '.$r['ri'].' / '.$r['site'].' / '.$r['perusahaan'].') muncul lebih dari sekali di berkas.'];

                continue;
            }
            $sudah[$kunciRow] = true;

            if (! isset($current[$kunciRow])) {
                $hasil['galat'][] = [...$label, 'pesan' => 'Baris ID '.$r['ri'].' / '.$r['site'].' / '.$r['perusahaan'].' tidak ditemukan (sudah berubah grup lokasi/PJA-nya, atau berkas bukan hasil Unduh Excel).'];

                continue;
            }
            $lama = $current[$kunciRow];

            $tidakDikenal = [];
            foreach (['status_aktivitas', 'status_bahaya', 'status_harian'] as $k) {
                if ($r[$k] === '__invalid__') {
                    $tidakDikenal[] = self::LABEL[$k].' ("'.$r[$k.'_raw'].'")';
                }
            }
            if ($tidakDikenal !== []) {
                $hasil['galat'][] = [...$label, 'pesan' => 'Nilai tidak dikenal (pilih Relevan atau Tidak Relevan): '.implode('; ', $tidakDikenal).'.'];

                continue;
            }

            if ($r['versi'] !== '' && $r['versi'] !== DrmStatusRelevansiExcel::versi($lama)) {
                $hasil['konflik'][] = [...$label, 'pesan' => 'Baris sudah diubah orang lain setelah berkas diunduh. Unduh ulang lalu edit lagi.'];

                continue;
            }

            $ubah = [];
            foreach (self::LABEL as $k => $teksLabel) {
                if ($r[$k] !== $lama[$k]) {
                    $ubah[$k] = ['label' => $teksLabel, 'dari' => $lama[$k], 'ke' => $r[$k]];
                }
            }
            if ($ubah === []) {
                $hasil['tetap']++;

                continue;
            }
            $hasil['ubah'][] = [...$label, 'aktivitas' => $lama['aktivitas'], 'sub' => $lama['sub'], 'bahaya' => $lama['bahaya'],
                'ubah' => $ubah, 'versiDb' => DrmStatusRelevansiExcel::versi($lama)];
        }

        return $hasil;
    }

    /**
     * Terapkan hasil pratinjau dalam satu transaksi. Baris yang berubah di database sejak pratinjau (versi beda)
     * dilewati. Tiap kolom yang berubah dicatat terpisah ke drm_master_log (tabelnya beda per kolom).
     *
     * @return array{diubah: int, dilewati: list<string>}
     */
    public function terapkan(array $pratinjau, string $namaBerkas): array
    {
        if ($pratinjau['ubah'] === []) {
            return ['diubah' => 0, 'dilewati' => []];
        }
        $user = Auth::id();
        $hariIni = now()->toDateString();

        return DB::transaction(function () use ($pratinjau, $namaBerkas, $user, $hariIni) {
            $current = [];
            foreach ($this->ekspor() as $c) {
                $current[$c['ri'].'|'.$c['site'].'|'.$c['perusahaan']] = $c;
            }
            $diubah = 0;
            $dilewati = [];
            foreach ($pratinjau['ubah'] as $u) {
                $kunciRow = $u['ri'].'|'.$u['site'].'|'.$u['perusahaan'];
                $lama = $current[$kunciRow] ?? null;
                if ($lama === null || DrmStatusRelevansiExcel::versi($lama) !== $u['versiDb']) {
                    $dilewati[] = $u['ri'].'/'.$u['site'].'/'.$u['perusahaan'];

                    continue;
                }
                foreach ($u['ubah'] as $k => $perubahan) {
                    $this->simpanSatu($k, $u, $perubahan, $user, $hariIni, $namaBerkas);
                }
                $diubah++;
            }

            return ['diubah' => $diubah, 'dilewati' => $dilewati];
        });
    }

    /**
     * Ubah satu kolom status langsung dari halaman (chip edit per baris, tanpa lewat Excel). Tidak melakukan apa
     * pun bila nilainya sudah sama (idempotent, aman diklik ulang). Mengembalikan nilai sebelumnya.
     */
    public function ubahSatu(string $field, int $ri, string $site, string $perusahaan, string $aktivitas, string $statusBaru, ?int $user): string
    {
        $lama = $this->nilaiSekarang($field, $ri, $site, $perusahaan, $aktivitas);
        if ($lama === $statusBaru) {
            return $lama;
        }
        $this->simpanSatu($field, ['ri' => $ri, 'site' => $site, 'perusahaan' => $perusahaan, 'aktivitas' => $aktivitas],
            ['dari' => $lama, 'ke' => $statusBaru], $user, now()->toDateString(), 'edit langsung di halaman');

        return $lama;
    }

    /** Nilai status saat ini untuk satu kolom + kombinasi, bawaan 'relevan' bila belum pernah diisi. */
    private function nilaiSekarang(string $field, int $ri, string $site, string $perusahaan, string $aktivitas): string
    {
        if ($field === 'status_bahaya') {
            return (string) (DB::table('drm_status_relevansi_bahaya')->where(['ri' => $ri, 'site' => $site, 'perusahaan' => $perusahaan])->value('status') ?? 'relevan');
        }
        $kunci = $this->kunciAktivitas($site, $perusahaan, $aktivitas);
        if ($field === 'status_aktivitas') {
            return (string) (DB::table('drm_status_relevansi_aktivitas')->where('kunci', $kunci)->value('status') ?? 'relevan');
        }

        return (string) (DB::table('drm_status_aktivitas_harian')->where(['kunci' => $kunci, 'tanggal' => now()->toDateString()])->value('status') ?? 'relevan');
    }

    /** Simpan satu kolom status yang berubah ke tabelnya masing-masing + catat di drm_master_log. */
    private function simpanSatu(string $k, array $u, array $perubahan, ?int $user, string $hariIni, string $namaBerkas): void
    {
        $sekarang = now();
        if ($k === 'status_bahaya') {
            $tabel = 'drm_status_relevansi_bahaya';
            $cocok = ['ri' => $u['ri'], 'site' => $u['site'], 'perusahaan' => $u['perusahaan']];
            $tambahan = [];
            $kunciLog = $u['ri'].'|'.$u['site'].'|'.$u['perusahaan'];
        } elseif ($k === 'status_aktivitas') {
            $tabel = 'drm_status_relevansi_aktivitas';
            $cocok = ['kunci' => $this->kunciAktivitas($u['site'], $u['perusahaan'], $u['aktivitas'])];
            $tambahan = ['site' => $u['site'], 'perusahaan' => $u['perusahaan'], 'aktivitas' => mb_substr($u['aktivitas'], 0, 500)];
            $kunciLog = $u['site'].'|'.$u['perusahaan'].'|'.$u['aktivitas'];
        } else { // status_harian
            $tabel = 'drm_status_aktivitas_harian';
            $cocok = ['kunci' => $this->kunciAktivitas($u['site'], $u['perusahaan'], $u['aktivitas']), 'tanggal' => $hariIni];
            $tambahan = ['site' => $u['site'], 'perusahaan' => $u['perusahaan'], 'aktivitas' => mb_substr($u['aktivitas'], 0, 500)];
            $kunciLog = $u['site'].'|'.$u['perusahaan'].'|'.$u['aktivitas'].'|'.$hariIni;
        }

        $ada = DB::table($tabel)->where($cocok)->first();
        if ($ada !== null) {
            DB::table($tabel)->where($cocok)->update(['status' => $perubahan['ke'], 'diubah_oleh' => $user, 'updated_at' => $sekarang]);
        } else {
            DB::table($tabel)->insert($cocok + $tambahan + ['status' => $perubahan['ke'], 'diubah_oleh' => $user, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }
        $this->db->catat($tabel, mb_substr($kunciLog, 0, 100), 'unggah', ['status' => $perubahan['dari']], ['status' => $perubahan['ke'], 'berkas' => $namaBerkas]);
    }
}
