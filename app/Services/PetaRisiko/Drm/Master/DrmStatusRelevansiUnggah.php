<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm\Master;

use App\Services\PetaRisiko\Drm\DrmMaster;
use Illuminate\Support\Facades\DB;

/**
 * Logika halaman /peta-risiko-pja/master/relevansi: satu baris tampilan = satu kombinasi (ri, site, perusahaan)
 * dari DrmMasterGrup::eksporBarisLazy(), digabung dengan tiga status tersimpan: drm_status_relevansi_aktivitas,
 * drm_status_relevansi_bahaya (dibaca langsung di sini), dan status harian yang sekarang berasal dari
 * drm_status_relevansi_jadwal lewat DrmStatusRelevansiPersetujuanService::statusJadwalMassal() (satu query untuk
 * semua baris, aturan resolusi sama dengan statusJadwalPadaTanggal()) — bukan lagi
 * drm_status_aktivitas_harian (lihat docs/superpowers/plans/2026-12-02-status-relevansi-pengajuan.md). Kelas ini
 * hanya MEMBACA status efektif (ekspor/pratinjau); menerapkan perubahan (unggah/edit) kini SELALU lewat alur
 * ajukan → setujui di DrmStatusRelevansiPersetujuanService, bukan lewat metode di kelas ini.
 */
final class DrmStatusRelevansiUnggah
{
    public function __construct(
        private readonly DrmMasterGrup $grup,
        private readonly DrmMasterDb $db,
        private readonly DrmStatusRelevansiPersetujuanService $persetujuan,
        private readonly DrmStatusRelevansiLuar $luar,
    ) {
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
        $jadwalMassal = $this->persetujuan->statusJadwalMassal($hariIni);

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
                'status_harian' => $jadwalMassal[$ka] ?? 'relevan',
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
     * mengulangnya di tiap baris cuma duplikasi tampilan). Excel & pratinjau tetap pakai ekspor() flat —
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
    ];

    /**
     * @param  list<array<string, mixed>>  $berkasRows  hasil DrmStatusRelevansiExcel::baca()
     * @param  list<array<string, mixed>>  $jadwalRows  hasil DrmStatusRelevansiExcel::bacaJadwal()
     * @return array{ubah: list<array<string, mixed>>, galat: list<array<string, mixed>>, konflik: list<array<string, mixed>>, tetap: int, total: int, jadwal: list<array<string, mixed>>, luar: list<array<string, mixed>>}
     */
    public function pratinjau(array $berkasRows, array $jadwalRows = []): array
    {
        $current = [];
        $aktivitasValid = [];
        foreach ($this->ekspor() as $c) {
            $current[$c['ri'].'|'.$c['site'].'|'.$c['perusahaan']] = $c;
            $aktivitasValid[$this->kunciAktivitas($c['site'], $c['perusahaan'], $c['aktivitas'])] = true;
        }

        $hasil = ['ubah' => [], 'galat' => [], 'konflik' => [], 'tetap' => 0, 'total' => count($berkasRows), 'jadwal' => []];
        [$berkasRows, $diLuar] = $this->pisahDiLuar($berkasRows);
        $saringLuar = $this->luar->saring($diLuar, $current);
        $hasil['luar'] = $saringLuar['luar'];
        $hasil['galat'] = $saringLuar['galat'];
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
                $hasil['galat'][] = [...$label, 'pesan' => 'Baris ID '.$r['ri'].' / '.$r['site'].' / '.$r['perusahaan'].' tidak ditemukan (sudah berubah grup lokasi/PJA-nya, atau berkas bukan hasil Unduh Excel). Kalau ini aktivitas tambahan, kosongkan ID barisnya.'];

                continue;
            }
            $lama = $current[$kunciRow];

            $tidakDikenal = [];
            foreach (['status_aktivitas', 'status_bahaya'] as $k) {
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

        usort($hasil['galat'], fn ($x, $y) => $x['baris'] <=> $y['baris']);
        $saringJadwal = $this->pratinjauJadwal($jadwalRows, $aktivitasValid);
        $hasil['jadwal'] = $saringJadwal['jadwal'];
        $hasil['galat'] = [...$hasil['galat'], ...$saringJadwal['galat']];

        return $hasil;
    }

    /**
     * Pisahkan baris yang ditambahkan sendiri di luar daftar: ID kosong, atau baris salinan (ID masih menempel tetapi
     * aktivitasnya diganti; atau ID kembar yang sub/bahayanya beda dari master). Baris tunggal yang hanya beda
     * sub/bahaya tetap dianggap baris asli, karena teks master bisa saja diubah setelah berkas diunduh.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>} [baris daftar, baris di luar daftar]
     */
    private function pisahDiLuar(array $rows): array
    {
        $kunciRow = fn (array $r) => $r['ri'].'|'.$r['site'].'|'.$r['perusahaan'];
        $jumlah = array_count_values(array_map($kunciRow, $rows));
        $ri = array_values(array_unique(array_filter(array_column($rows, 'ri'))));
        $master = [];
        foreach (array_chunk($ri, 1000) as $potong) {
            foreach (DB::table('drm_master_baris')->whereIn('ri', $potong)->get(['ri', 'aktivitas', 'sub', 'bahaya']) as $m) {
                $master[(int) $m->ri] = (array) $m;
            }
        }

        $asli = [];
        $luar = [];
        foreach ($rows as $r) {
            $lengkap = $r['site'] !== '' && $r['perusahaan'] !== '' && ($r['aktivitas'] ?? '') !== '';
            $m = $master[$r['ri']] ?? null;
            $kolom = $jumlah[$kunciRow($r)] > 1 ? ['aktivitas', 'sub', 'bahaya'] : ['aktivitas'];
            $beda = $m === null || DrmStatusRelevansiLuar::kunci($r, ...$kolom) !== DrmStatusRelevansiLuar::kunci($m, ...$kolom);
            if ($lengkap && $beda) {
                $luar[] = $r;
            } else {
                $asli[] = $r;
            }
        }

        return [$asli, $luar];
    }

    /**
     * Saring baris mentah sheet "Jadwal Aktivitas": galat dari bacaJadwal(), kombinasi Site/Perusahaan/Aktivitas
     * yang tidak ada di data master (salah ketik → setelah disetujui tak berefek di mana pun), dan kombinasi yang
     * muncul lebih dari sekali di berkas yang sama (dicocokkan via DrmMaster::norm(), sama seperti deteksi bentrok
     * pengajuan). Beberapa rentang untuk satu aktivitas tetap boleh — lewat pengajuan TERPISAH, bukan satu berkas.
     *
     * @param  list<array<string, mixed>>  $jadwalRows
     * @param  array<int, true>  $aktivitasValid  kunciAktivitas() => true untuk semua aktivitas di ekspor()
     * @return array{jadwal: list<array<string, mixed>>, galat: list<array<string, mixed>>}
     */
    private function pratinjauJadwal(array $jadwalRows, array $aktivitasValid): array
    {
        $jadwal = [];
        $galat = [];
        $jadwalTerlihat = [];
        foreach ($jadwalRows as $row) {
            $pesan = $row['galat'];
            if ($pesan === null && ! isset($aktivitasValid[$this->kunciAktivitas($row['site'], $row['perusahaan'], $row['aktivitas'])])) {
                $pesan = 'Kombinasi Site/Perusahaan/Aktivitas tidak ditemukan di data master (periksa penulisannya, atau ambil dari baris yang ada di Unduh Excel).';
            }
            $kunciDup = DrmMaster::norm($row['site']).'|'.DrmMaster::norm($row['perusahaan']).'|'.DrmMaster::norm($row['aktivitas']);
            if ($pesan === null && isset($jadwalTerlihat[$kunciDup])) {
                $pesan = 'Site/Perusahaan/Aktivitas ini muncul lebih dari sekali di sheet Jadwal Aktivitas pada berkas ini.';
            }
            if ($pesan !== null) {
                $galat[] = ['baris' => $row['baris'], 'ri' => 0, 'site' => $row['site'], 'perusahaan' => $row['perusahaan'], 'pesan' => $pesan];

                continue;
            }
            $jadwalTerlihat[$kunciDup] = true;
            $jadwal[] = [
                'site' => $row['site'], 'perusahaan' => $row['perusahaan'], 'aktivitas' => $row['aktivitas'],
                'tanggal_mulai' => $row['tanggal_mulai'],
                'tanggal_selesai' => ($row['tanggal_selesai'] ?? '') !== '' ? $row['tanggal_selesai'] : null,
                'status' => $row['status'],
            ];
        }

        return ['jadwal' => $jadwal, 'galat' => $galat];
    }
}
