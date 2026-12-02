<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm\Master;

use App\Models\DrmStatusRelevansiPengajuan;
use App\Services\PetaRisiko\Drm\DrmMaster;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Alur ajukan → setujui/tolak untuk /peta-risiko-pja/master/relevansi (lihat
 * docs/superpowers/plans/2026-12-02-status-relevansi-pengajuan.md). Sejak kelas ini ada, DIA SATU-SATUNYA yang
 * menulis ke tiga tabel "efektif": drm_status_relevansi_aktivitas, drm_status_relevansi_bahaya (keduanya dari
 * migration lama) dan drm_status_relevansi_jadwal (baru, pengganti drm_status_aktivitas_harian). Baris
 * "pending" disimpan dulu di drm_status_relevansi_pengajuan; tabel efektif baru berubah setelah setujui().
 *
 * Self-approval SENGAJA diperbolehkan (lihat Global Constraints di plan) — jangan tambah guard
 * diajukan_oleh !== approver.
 */
class DrmStatusRelevansiPersetujuanService
{
    public function __construct(private readonly DrmMasterDb $db)
    {
    }

    /** Kunci pencocokan (site, perusahaan, aktivitas) — sama pola dengan DrmStatusRelevansiUnggah::kunciAktivitas(). */
    public function kunciAktivitas(string $site, string $perusahaan, string $aktivitas): int
    {
        return crc32(DrmMaster::norm($site).'|'.DrmMaster::norm($perusahaan).'|'.DrmMaster::norm($aktivitas));
    }

    /**
     * Simpan satu pengajuan PENDING. Ditolak (RuntimeException) kalau salah satu baris di dalamnya sudah
     * disinggung pengajuan PENDING lain (lihat adaBentrok()).
     *
     * @param  list<array<string, mixed>>  $perubahanRelevansi  bentuk DrmStatusRelevansiUnggah::pratinjau()['ubah']
     * @param  list<array<string, mixed>>  $jadwalBaru
     */
    public function ajukan(string $sumber, ?string $namaBerkas, array $perubahanRelevansi, array $jadwalBaru, ?int $diajukanOlehId, ?string $diajukanOlehNama): DrmStatusRelevansiPengajuan
    {
        $bentrok = $this->adaBentrok($perubahanRelevansi, $jadwalBaru);
        if ($bentrok !== []) {
            throw new RuntimeException('Sudah ada pengajuan yang menunggu persetujuan untuk baris berikut: '.implode('; ', $bentrok));
        }

        $ringkasan = sprintf('%d perubahan relevansi, %d jadwal baru', count($perubahanRelevansi), count($jadwalBaru));

        return DrmStatusRelevansiPengajuan::create([
            'sumber' => $sumber,
            'nama_berkas' => $namaBerkas,
            'status' => DrmStatusRelevansiPengajuan::STATUS_PENDING,
            'ringkasan' => $ringkasan,
            'perubahan_relevansi' => $perubahanRelevansi,
            'jadwal_baru' => $jadwalBaru,
            'diajukan_oleh_id' => $diajukanOlehId,
            'diajukan_oleh_nama' => $diajukanOlehNama,
        ]);
    }

    /**
     * Daftar deskripsi baris yang bentrok dengan pengajuan PENDING lain (kosong = tidak ada bentrok). Dicocokkan
     * lewat DrmMaster::norm() supaya beda spasi/huruf besar-kecil tetap dianggap sama (lihat Global Constraints).
     *
     * @param  list<array<string, mixed>>  $perubahanRelevansi
     * @param  list<array<string, mixed>>  $jadwalBaru
     * @return list<string>
     */
    public function adaBentrok(array $perubahanRelevansi, array $jadwalBaru): array
    {
        $kunciRelevansiPending = [];
        $kunciJadwalPending = [];
        foreach (DrmStatusRelevansiPengajuan::where('status', DrmStatusRelevansiPengajuan::STATUS_PENDING)->get(['perubahan_relevansi', 'jadwal_baru']) as $pending) {
            foreach ((array) ($pending->perubahan_relevansi ?? []) as $item) {
                foreach (array_keys((array) ($item['ubah'] ?? [])) as $field) {
                    $kunciRelevansiPending[$this->kunciPerubahan((string) $field, $item)] = true;
                }
            }
            foreach ((array) ($pending->jadwal_baru ?? []) as $j) {
                $kunciJadwalPending[$this->kunciJadwal($j)] = true;
            }
        }

        $bentrok = [];
        foreach ($perubahanRelevansi as $item) {
            foreach (array_keys((array) ($item['ubah'] ?? [])) as $field) {
                if (isset($kunciRelevansiPending[$this->kunciPerubahan((string) $field, $item)])) {
                    $bentrok[] = sprintf('%s (%s / %s / %s)', $field, $item['site'], $item['perusahaan'], $item['aktivitas'] ?? ('ID '.($item['ri'] ?? '')));
                }
            }
        }
        foreach ($jadwalBaru as $j) {
            if (isset($kunciJadwalPending[$this->kunciJadwal($j)])) {
                $bentrok[] = sprintf('jadwal (%s / %s / %s)', $j['site'], $j['perusahaan'], $j['aktivitas']);
            }
        }

        return $bentrok;
    }

    /**
     * Setujui satu pengajuan: upsert tiap perubahan_relevansi ke tabel efektifnya, insert tiap jadwal_baru ke
     * drm_status_relevansi_jadwal, catat tiap perubahan ke drm_master_log, lalu tandai pengajuan APPROVED.
     * Satu transaksi dengan lockForUpdate() supaya dua approver tidak memproses pengajuan yang sama dua kali.
     */
    public function setujui(DrmStatusRelevansiPengajuan $p, int $approverId, string $approverNama): void
    {
        DB::transaction(function () use ($p, $approverId, $approverNama) {
            $locked = DrmStatusRelevansiPengajuan::whereKey($p->getKey())->lockForUpdate()->firstOrFail();
            if (! $locked->isPending()) {
                throw new RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
            }

            $sekarang = now();
            $namaBerkas = $locked->nama_berkas;
            foreach ((array) ($locked->perubahan_relevansi ?? []) as $item) {
                foreach ((array) ($item['ubah'] ?? []) as $field => $perubahan) {
                    $this->simpanPerubahan((string) $field, $item, $perubahan, $approverId, $sekarang, $namaBerkas);
                }
            }
            foreach ((array) ($locked->jadwal_baru ?? []) as $j) {
                $this->simpanJadwal($j, (int) $locked->getKey(), $approverId, $sekarang, $namaBerkas);
            }

            $locked->update([
                'status' => DrmStatusRelevansiPengajuan::STATUS_APPROVED,
                'direview_oleh_id' => $approverId,
                'direview_oleh_nama' => $approverNama,
                'direview_pada' => $sekarang,
            ]);
        });
    }

    /** Tolak satu pengajuan. Tidak menyentuh tabel efektif sama sekali. */
    public function tolak(DrmStatusRelevansiPengajuan $p, int $approverId, string $approverNama, string $catatan): void
    {
        $p->update([
            'status' => DrmStatusRelevansiPengajuan::STATUS_REJECTED,
            'direview_oleh_id' => $approverId,
            'direview_oleh_nama' => $approverNama,
            'direview_pada' => now(),
            'catatan_review' => $catatan,
        ]);
    }

    /**
     * Status jadwal untuk (site, perusahaan, aktivitas) pada satu tanggal: baris drm_status_relevansi_jadwal yang
     * kunci-nya cocok, tanggal_mulai <= tanggal, dan tanggal_selesai null/>= tanggal, diambil yang tanggal_mulai
     * TERBARU bila beberapa baris cocok (lihat Global Constraints). Bawaan 'relevan' bila tidak ada yang cocok.
     */
    public function statusJadwalPadaTanggal(string $site, string $perusahaan, string $aktivitas, string $tanggal): string
    {
        $kunci = $this->kunciAktivitas($site, $perusahaan, $aktivitas);
        $row = DB::table('drm_status_relevansi_jadwal')
            ->where('kunci', $kunci)
            ->where('tanggal_mulai', '<=', $tanggal)
            ->where(fn ($q) => $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $tanggal))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->first();

        return $row !== null ? (string) $row->status : 'relevan';
    }

    /**
     * Status jadwal untuk SEMUA (site, perusahaan, aktivitas) pada satu tanggal, dalam satu query (hindari N+1
     * saat ekspor() dipanggil untuk ribuan baris). Sama aturan resolusi dengan statusJadwalPadaTanggal(): bila
     * beberapa baris cocok untuk kunci yang sama, yang tanggal_mulai TERBARU menang (seri: id terbesar).
     *
     * @return array<int, string> kunci => status ('relevan'/'tidak_relevan')
     */
    public function statusJadwalMassal(string $tanggal): array
    {
        $hasil = [];
        $rows = DB::table('drm_status_relevansi_jadwal')
            ->where('tanggal_mulai', '<=', $tanggal)
            ->where(fn ($q) => $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $tanggal))
            ->orderBy('kunci')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get(['kunci', 'status']);
        foreach ($rows as $r) {
            $hasil[(int) $r->kunci] ??= (string) $r->status;
        }

        return $hasil;
    }

    /**
     * Pengecualian baseline PER PERUSAHAAN (keputusan user 2 Des 2026): baris yang harus dikeluarkan dari
     * hitungan Overview/Per Group Lokasi/Per Kelompok Aktivitas untuk satu perusahaan tertentu, karena
     * perusahaan itu sendiri sudah menandai aktivitas/bahaya-risikonya tidak relevan atau sedang tidak aktif
     * (jadwal hari ini). Dipakai DrmSnapshotBuilder::ringkasUnik() saat peta-risiko:sync, HANYA untuk pecahan
     * satu perusahaan — gabungan "Semua perusahaan" tidak disaring (bisa saja tetap relevan buat perusahaan
     * lain di lokasi yang sama). Beda sumber & granularitas dari DrmBaselinePengecualian (kel+hid, lintas
     * perusahaan, dipakai di Overview via JS tanpa sync) — dua mekanisme ini sengaja terpisah.
     *
     * @return array{aktivitas: array<int, true>, bahaya: array<string, true>}
     */
    public function pengecualianBaseline(): array
    {
        $aktivitas = [];
        foreach (DB::table('drm_status_relevansi_aktivitas')->where('status', 'tidak_relevan')->pluck('kunci') as $kunci) {
            $aktivitas[(int) $kunci] = true;
        }
        foreach ($this->statusJadwalMassal(now()->toDateString()) as $kunci => $status) {
            if ($status === 'tidak_relevan') {
                $aktivitas[(int) $kunci] = true;
            }
        }

        $bahaya = [];
        foreach (DB::table('drm_status_relevansi_bahaya')->where('status', 'tidak_relevan')->get(['ri', 'site', 'perusahaan']) as $b) {
            $bahaya[$b->ri.'|'.DrmMaster::norm((string) $b->site).'|'.DrmMaster::norm((string) $b->perusahaan)] = true;
        }

        return ['aktivitas' => $aktivitas, 'bahaya' => $bahaya];
    }

    /**
     * Versi teks (bukan crc32) dari pengecualianBaseline(), untuk disisipkan ke rincian.json dan dicocokkan di
     * JS modal kartu KPI Overview (keputusan user 2 Des 2026: daftar baris modal "Baseline" dkk juga harus
     * ikut menghilangkan baris yang tidak relevan untuk perusahaan yang sedang dipilih, bukan cuma angka
     * kartu/treemap). JS tidak punya crc32, jadi kunci di sini murni teks ternormalisasi (site|perusahaan|
     * aktivitas, atau ri|site|perusahaan) — DrmSnapshotBuilder menulisnya apa adanya ke rincian.json per sync.
     *
     * @return array{aktivitas: array<string, true>, bahaya: array<string, true>}
     */
    public function pengecualianRincian(): array
    {
        $norm = fn (string $s): string => DrmMaster::norm($s);
        $kunciAktivitasTeks = fn (string $site, string $perusahaan, string $aktivitas): string => $norm($site).'|'.$norm($perusahaan).'|'.$norm($aktivitas);

        $aktivitas = [];
        foreach (DB::table('drm_status_relevansi_aktivitas')->where('status', 'tidak_relevan')->get(['site', 'perusahaan', 'aktivitas']) as $a) {
            $aktivitas[$kunciAktivitasTeks((string) $a->site, (string) $a->perusahaan, (string) $a->aktivitas)] = true;
        }

        $tanggal = now()->toDateString();
        $jadwalTerbaru = [];
        foreach (DB::table('drm_status_relevansi_jadwal')
            ->where('tanggal_mulai', '<=', $tanggal)
            ->where(fn ($q) => $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $tanggal))
            ->orderBy('kunci')->orderByDesc('tanggal_mulai')->orderByDesc('id')
            ->get(['kunci', 'site', 'perusahaan', 'aktivitas', 'status']) as $j) {
            $jadwalTerbaru[$j->kunci] ??= $j; // baris pertama per kunci = tanggal_mulai TERBARU (lihat urutan query).
        }
        foreach ($jadwalTerbaru as $j) {
            if ($j->status === 'tidak_relevan') {
                $aktivitas[$kunciAktivitasTeks((string) $j->site, (string) $j->perusahaan, (string) $j->aktivitas)] = true;
            }
        }

        $bahaya = [];
        foreach (DB::table('drm_status_relevansi_bahaya')->where('status', 'tidak_relevan')->get(['ri', 'site', 'perusahaan']) as $b) {
            $bahaya[$b->ri.'|'.$norm((string) $b->site).'|'.$norm((string) $b->perusahaan)] = true;
        }

        return ['aktivitas' => $aktivitas, 'bahaya' => $bahaya];
    }

    /**
     * Daftar perusahaan yang sudah menandai TIDAK RELEVAN, dikelompokkan per ri dan per aktivitas (teks
     * ternormalisasi) — TANPA memandang site, dipakai untuk badge informasi di /peta-risiko-pja/master/baris
     * dan /peta-risiko-pja/master/grup (keputusan user 2 Des 2026). Baris di dua halaman itu company-agnostic
     * (satu ri bisa dipakai banyak perusahaan sekaligus), jadi TIDAK bisa dikeluarkan dari daftar seperti di
     * Overview/Alur Baseline — ini murni informasi "siapa saja yang sudah menandai", bukan pengurang hitungan.
     * Longgar sengaja: tidak memeriksa site, jadi perusahaan yang cuma menandai di SATU lokasi tertentu tetap
     * muncul di sini walau ri itu juga dipakai di lokasi lain milik perusahaan yang sama.
     *
     * @return array{bahaya: array<int, list<string>>, aktivitas: array<string, list<string>>}
     */
    public function perusahaanMenandaiTidakRelevan(): array
    {
        $bahaya = [];
        foreach (DB::table('drm_status_relevansi_bahaya')->where('status', 'tidak_relevan')->get(['ri', 'perusahaan']) as $b) {
            $bahaya[(int) $b->ri][] = (string) $b->perusahaan;
        }

        $aktivitas = [];
        foreach (DB::table('drm_status_relevansi_aktivitas')->where('status', 'tidak_relevan')->get(['aktivitas', 'perusahaan']) as $a) {
            $aktivitas[DrmMaster::norm((string) $a->aktivitas)][] = (string) $a->perusahaan;
        }

        return [
            'bahaya' => array_map(fn (array $p) => array_values(array_unique($p)), $bahaya),
            'aktivitas' => array_map(fn (array $p) => array_values(array_unique($p)), $aktivitas),
        ];
    }

    /** Kunci pencocokan bentrok untuk satu entri perubahan_relevansi (field + lokasi + aktivitas-atau-ri). */
    private function kunciPerubahan(string $field, array $item): string
    {
        $site = DrmMaster::norm((string) ($item['site'] ?? ''));
        $perusahaan = DrmMaster::norm((string) ($item['perusahaan'] ?? ''));
        if ($field === 'status_bahaya') {
            return $field.'|'.$site.'|'.$perusahaan.'|'.(string) ($item['ri'] ?? '');
        }

        return $field.'|'.$site.'|'.$perusahaan.'|'.DrmMaster::norm((string) ($item['aktivitas'] ?? ''));
    }

    /** Kunci pencocokan bentrok untuk satu entri jadwal_baru (lokasi + aktivitas, tanpa rentang tanggal). */
    private function kunciJadwal(array $j): string
    {
        return DrmMaster::norm((string) ($j['site'] ?? '')).'|'.DrmMaster::norm((string) ($j['perusahaan'] ?? '')).'|'.DrmMaster::norm((string) ($j['aktivitas'] ?? ''));
    }

    /** Upsert satu kolom status berubah (status_aktivitas/status_bahaya) ke tabel efektifnya + catat log. */
    private function simpanPerubahan(string $field, array $item, array $perubahan, int $user, Carbon $sekarang, ?string $namaBerkas): void
    {
        if ($field === 'status_bahaya') {
            $tabel = 'drm_status_relevansi_bahaya';
            $cocok = ['ri' => $item['ri'], 'site' => $item['site'], 'perusahaan' => $item['perusahaan']];
            $tambahan = [];
            $kunciLog = $item['ri'].'|'.$item['site'].'|'.$item['perusahaan'];
        } elseif ($field === 'status_aktivitas') {
            $tabel = 'drm_status_relevansi_aktivitas';
            $cocok = ['kunci' => $this->kunciAktivitas($item['site'], $item['perusahaan'], $item['aktivitas'])];
            $tambahan = ['site' => $item['site'], 'perusahaan' => $item['perusahaan'], 'aktivitas' => mb_substr($item['aktivitas'], 0, 500)];
            $kunciLog = $item['site'].'|'.$item['perusahaan'].'|'.$item['aktivitas'];
        } else {
            // Field tidak dikenal (seharusnya tidak pernah terjadi — pratinjau() hanya mengisi status_aktivitas/
            // status_bahaya di sejak status_harian diganti jadwal_baru) — tidak menulis apa pun.
            return;
        }

        $ada = DB::table($tabel)->where($cocok)->first();
        if ($ada !== null) {
            DB::table($tabel)->where($cocok)->update(['status' => $perubahan['ke'], 'diubah_oleh' => $user, 'updated_at' => $sekarang]);
        } else {
            DB::table($tabel)->insert($cocok + $tambahan + ['status' => $perubahan['ke'], 'diubah_oleh' => $user, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }
        $this->db->catat($tabel, mb_substr($kunciLog, 0, 100), 'setujui', ['status' => $perubahan['dari']], ['status' => $perubahan['ke'], 'berkas' => $namaBerkas]);
    }

    /** Insert satu baris jadwal_baru ke drm_status_relevansi_jadwal (selalu insert, bukan upsert) + catat log. */
    private function simpanJadwal(array $j, int $pengajuanId, int $user, Carbon $sekarang, ?string $namaBerkas): void
    {
        DB::table('drm_status_relevansi_jadwal')->insert([
            'kunci' => $this->kunciAktivitas($j['site'], $j['perusahaan'], $j['aktivitas']),
            'site' => $j['site'],
            'perusahaan' => $j['perusahaan'],
            'aktivitas' => mb_substr($j['aktivitas'], 0, 500),
            'tanggal_mulai' => $j['tanggal_mulai'],
            // '' (sel Excel kosong) harus jadi NULL: MySQL strict menolak '' di kolom DATE, dan di SQLite '' membuat
            // statusJadwalPadaTanggal() mengabaikan baris ini ('' >= tanggal selalu salah).
            'tanggal_selesai' => (($j['tanggal_selesai'] ?? '') !== '') ? $j['tanggal_selesai'] : null,
            'status' => $j['status'],
            'pengajuan_id' => $pengajuanId,
            'diubah_oleh' => $user,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        $kunciLog = $j['site'].'|'.$j['perusahaan'].'|'.$j['aktivitas'].'|'.$j['tanggal_mulai'];
        $this->db->catat('drm_status_relevansi_jadwal', mb_substr($kunciLog, 0, 100), 'setujui', null, ['status' => $j['status'], 'berkas' => $namaBerkas]);
    }
}
