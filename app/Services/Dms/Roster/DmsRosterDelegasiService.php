<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use App\Models\DmsRosterPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Delegasi tugas roster: karyawan yang dijadwalkan menyerahkan shift + lokasi
 * penugasannya ke rekan satu perusahaan & site. Disimpan sebagai pengajuan
 * biasa (dms_roster_pengajuan) — tiap baris "perubahan" membawa kunci
 * "delegasi" berisi jadwal pengganti — jadi approval-nya lewat menu yang sama
 * dan tidak perlu tabel baru. Jadwal & penugasan baru pindah saat disetujui.
 */
final class DmsRosterDelegasiService
{
    /** Kode untuk yang digantikan (alasan tidak bertugas). */
    public const ALASAN = ['OFF', 'CT', 'S', 'I'];

    /** Pengganti dengan kode ini sedang tidak bisa menerima tugas. */
    private const BERHALANGAN = ['CT', 'S', 'I'];

    public function __construct(
        private readonly DmsRosterMasterEditService $edit,
    ) {}

    /**
     * Kenapa pengganti berkode $kodePengganti tidak bisa menerima tugas berkode
     * $kodeTugas; null = bisa. Murni.
     */
    public static function halangan(string $kodePengganti, string $kodeTugas): ?string
    {
        if (in_array($kodePengganti, self::BERHALANGAN, true)) {
            return 'sedang '.mb_strtolower(DmsRosterMasterService::KODE[$kodePengganti][0]);
        }
        // Shift siang dan malam tidak bisa dirangkap di hari yang sama.
        $jenis = static fn (string $k): ?string => preg_match('/^([DN])\d+$/', $k, $m) === 1 ? $m[1] : null;
        $a = $jenis($kodeTugas);
        $b = $jenis($kodePengganti);

        return $a !== null && $b !== null && $a !== $b ? 'sudah bertugas di shift '.$kodePengganti : null;
    }

    /**
     * Isi pengajuan delegasi — murni, tanpa DB. Pengganti yang sudah bekerja
     * tetap memakai kodenya (hanya ketambahan lokasi); selain itu ia memakai
     * kode tugas yang didelegasikan.
     *
     * @param  list<array{tanggal:string,kode:string,boleh:bool}>  $asal  hariForm() yang digantikan
     * @param  list<array{tanggal:string,kode:string,boleh:bool}>  $pengganti  hariForm() pengganti
     * @param  list<string>  $tanggal
     * @param  array<string, string>  $menungguAsal
     * @param  array<string, string>  $menungguPengganti
     * @return array{galat: list<string>, perubahan: list<array<string, mixed>>}
     */
    public static function rencana(array $asal, array $pengganti, string $sid, ?string $nama, array $tanggal, string $alasan, array $menungguAsal, array $menungguPengganti, string $hariIni): array
    {
        $a = array_column($asal, null, 'tanggal');
        $b = array_column($pengganti, null, 'tanggal');
        $galat = [];
        $perubahan = [];
        if (! in_array($alasan, self::ALASAN, true)) {
            $galat[] = 'Alasan tidak dikenal.';
        }
        foreach (array_unique($tanggal) as $tgl) {
            $ha = $a[$tgl] ?? null;
            $hb = $b[$tgl] ?? null;
            $kodeA = $ha['kode'] ?? '';
            $kodeB = $hb['kode'] ?? '';
            $pesan = match (true) {
                $ha === null || $tgl < $hariIni => 'hanya hari ini sampai seminggu ke depan yang bisa didelegasikan.',
                ! DmsRosterSodMonitor::hariKerja($kodeA) => 'tidak ada tugas terjadwal di tanggal ini.',
                isset($menungguAsal[$tgl]) => 'sudah ada pengajuan yang menunggu approval.',
                $hb === null || ! $hb['boleh'] => 'di luar periode roster pengganti.',
                isset($menungguPengganti[$tgl]) => 'pengganti punya pengajuan yang menunggu approval.',
                default => ($h = self::halangan($kodeB, $kodeA)) === null ? null : 'pengganti '.$h.'.',
            };
            if ($pesan !== null) {
                $galat[] = $tgl.': '.$pesan;

                continue;
            }
            $perubahan[$tgl] = [
                'tanggal' => $tgl,
                'lama' => $kodeA,
                'baru' => $alasan,
                'delegasi' => [
                    'sid' => $sid,
                    'nama' => $nama,
                    'lama' => $kodeB === '' ? null : $kodeB,
                    'baru' => DmsRosterSodMonitor::hariKerja($kodeB) ? $kodeB : $kodeA,
                ],
            ];
        }
        ksort($perubahan);

        return ['galat' => $galat, 'perubahan' => $galat === [] ? array_values($perubahan) : []];
    }

    /**
     * Data form delegasi: tugas yang bisa diserahkan dan calon pengganti.
     *
     * @param  array<string, mixed>  $jadwal  DmsRosterMasterEditService::jadwalSid()
     * @param  array<string, string>  $menunggu
     * @return array{tugas: list<array{tanggal:string,kode:string,lokasi:list<string>}>, rekan: list<array<string, mixed>>}
     */
    public function pilihan(array $jadwal, array $menunggu, CarbonImmutable $hariIni): array
    {
        $kini = $hariIni->toDateString();
        $tugas = array_values(array_filter($jadwal['hari'], static fn (array $h): bool => $h['tanggal'] >= $kini
            && DmsRosterSodMonitor::hariKerja($h['kode']) && ! isset($menunggu[$h['tanggal']])));
        $lokasi = $this->lokasi($jadwal['sid'], array_column($tugas, 'tanggal'));
        $tugas = array_map(static fn (array $h): array => ['tanggal' => $h['tanggal'], 'kode' => $h['kode'], 'lokasi' => $lokasi[$h['tanggal']] ?? []], $tugas);

        $rekan = [];
        foreach ($this->edit->jadwalRekan($jadwal, $hariIni) as $sid => $r) {
            $hari = [];
            foreach ($r['hari'] as $h) {
                $hari[$h['tanggal']] = ['kode' => $h['kode'], 'boleh' => $h['boleh']];
            }
            $bisa = [];
            foreach ($tugas as $t) {
                $h = $hari[$t['tanggal']] ?? null;
                $bisa[$t['tanggal']] = match (true) {
                    $h === null || ! $h['boleh'] => 'di luar periode roster',
                    default => self::halangan($h['kode'], $t['kode']),
                };
            }
            $rekan[] = [
                'sid' => (string) $sid,
                'nama' => $r['nama'],
                'jabatan' => $r['jabatan'],
                'kode' => (object) array_map(static fn (array $h): string => $h['kode'], $hari),
                'halangan' => (object) array_filter($bisa),
            ];
        }
        usort($rekan, static fn (array $x, array $y): int => strnatcasecmp((string) $x['nama'], (string) $y['nama']));

        return ['tugas' => $tugas, 'rekan' => $rekan];
    }

    /**
     * @param  array<string, mixed>  $jadwal  yang digantikan
     * @param  array<string, mixed>  $pengganti
     * @param  list<string>  $tanggal
     * @return array{galat: list<string>, pengajuan: ?DmsRosterPengajuan}
     */
    public function ajukan(DmsRosterPengajuanService $pengajuan, array $jadwal, array $pengganti, array $tanggal, string $alasan, ?string $catatan, string $oleh, CarbonImmutable $hariIni): array
    {
        if ($jadwal['sid'] === $pengganti['sid']) {
            return ['galat' => ['Pengganti tidak boleh diri sendiri.'], 'pengajuan' => null];
        }
        if (trim((string) $jadwal['perusahaan']) !== trim((string) $pengganti['perusahaan']) || trim((string) $jadwal['site']) !== trim((string) $pengganti['site'])) {
            return ['galat' => ['Pengganti harus satu perusahaan dan satu site.'], 'pengajuan' => null];
        }
        $r = self::rencana($jadwal['hari'], $pengganti['hari'], $pengganti['sid'], $pengganti['nama'], $tanggal, $alasan,
            $pengajuan->menunggu($jadwal['sid']), $pengajuan->menunggu($pengganti['sid']), $hariIni->toDateString());
        if ($r['galat'] !== [] || $r['perubahan'] === []) {
            return ['galat' => $r['galat'] ?: ['Pilih minimal satu tanggal.'], 'pengajuan' => null];
        }

        return ['galat' => [], 'pengajuan' => DmsRosterPengajuan::create([
            'kode_sid' => $jadwal['sid'],
            'nama' => $jadwal['nama'],
            'perusahaan' => $jadwal['perusahaan'],
            'jabatan' => $jadwal['jabatan'],
            'site' => $jadwal['site'],
            'perubahan' => $r['perubahan'],
            'status' => DmsRosterPengajuan::STATUS_PENDING,
            'catatan' => $catatan,
            'diajukan_oleh' => mb_substr($oleh, 0, 150),
        ])];
    }

    /**
     * Dipanggil di dalam transaksi approval SEBELUM jadwal diubah: menolak bila
     * jadwal salah satu pihak sudah berbeda dari saat diajukan.
     *
     * @param  list<array<string, mixed>>  $perubahan
     */
    public function pastikanBelumBerubah(string $sidAsal, array $perubahan): void
    {
        $delegasi = array_filter($perubahan, static fn (array $u): bool => isset($u['delegasi']));
        if ($delegasi === []) {
            return;
        }
        $tanggal = array_column($delegasi, 'tanggal');
        $asal = $this->edit->kodeTanggal($sidAsal, $tanggal);
        $lain = [];
        foreach ($delegasi as $u) {
            $sid = (string) $u['delegasi']['sid'];
            $lain[$sid] ??= $this->edit->kodeTanggal($sid, $tanggal);
            if (($asal[$u['tanggal']] ?? null) !== $u['lama'] || (($lain[$sid][$u['tanggal']] ?? '') ?: null) !== $u['delegasi']['lama']) {
                throw new RuntimeException('Jadwal '.$u['tanggal'].' sudah berubah sejak delegasi diajukan. Tolak pengajuan ini lalu minta diajukan ulang.');
            }
        }
    }

    /**
     * Pindahkan lokasi penugasan ke pengganti (dipanggil di dalam transaksi
     * approval, SESUDAH jadwal diubah supaya roster pengganti sudah ada).
     *
     * @param  list<array<string, mixed>>  $perubahan
     */
    public function pindahkanPenugasan(string $sidAsal, array $perubahan): void
    {
        if (! DmsRosterPenugasan::tabelAda()) {
            return;
        }
        foreach ($perubahan as $u) {
            if (! isset($u['delegasi'])) {
                continue;
            }
            $tgl = (string) $u['tanggal'];
            $sidBaru = (string) $u['delegasi']['sid'];
            $asal = $this->edit->uploadPemenang($sidAsal, $tgl);
            $tujuan = $this->edit->uploadPemenang($sidBaru, $tgl);
            if ($asal === null || $tujuan === null) {
                continue;
            }
            $lama = DB::table(DmsRosterPenugasan::TABEL)->where(['upload_id' => $asal, 'kode_sid' => $sidAsal, 'tanggal' => $tgl]);
            $pindah = (clone $lama)->orderBy('urutan')->get(['lokasi', 'yang_dicek']);
            if ($pindah->isEmpty()) {
                continue;
            }
            $punya = DB::table(DmsRosterPenugasan::TABEL)->where(['upload_id' => $tujuan, 'kode_sid' => $sidBaru, 'tanggal' => $tgl])->get(['urutan', 'lokasi']);
            $sudah = $punya->map(static fn (object $r): string => mb_strtolower(trim((string) $r->lokasi)))->all();
            $urutan = (int) $punya->max('urutan');
            $baris = [];
            foreach ($pindah as $p) {
                if (in_array(mb_strtolower(trim((string) $p->lokasi)), $sudah, true)) {
                    continue;
                }
                if (++$urutan > DmsRosterPenugasan::MAKS_PER_HARI) {
                    throw new RuntimeException('Lokasi pengganti tanggal '.$tgl.' melebihi '.DmsRosterPenugasan::MAKS_PER_HARI.'.');
                }
                $baris[] = ['kode_sid' => $sidBaru, 'tanggal' => $tgl, 'urutan' => $urutan, 'lokasi' => $p->lokasi, 'yang_dicek' => $p->yang_dicek];
            }
            $lama->delete();
            DmsRosterPenugasan::simpan($tujuan, $baris);
        }
    }

    /**
     * @param  list<string>  $tanggal
     * @return array<string, list<string>> tanggal => lokasi penugasan dari roster yang berlaku
     */
    private function lokasi(string $sid, array $tanggal): array
    {
        if ($tanggal === [] || ! DmsRosterPenugasan::tabelAda()) {
            return [];
        }
        $out = [];
        foreach ($tanggal as $tgl) {
            $upload = $this->edit->uploadPemenang($sid, $tgl);
            if ($upload !== null) {
                $out[$tgl] = DB::table(DmsRosterPenugasan::TABEL)->where(['upload_id' => $upload, 'kode_sid' => $sid, 'tanggal' => $tgl])
                    ->orderBy('urutan')->pluck('lokasi')->filter()->values()->all();
            }
        }

        return $out;
    }
}
