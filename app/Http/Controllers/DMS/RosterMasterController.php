<?php

declare(strict_types=1);

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Models\DmsRosterMasterUpload;
use App\Models\User;
use App\Services\Dms\Roster\DmsRosterAksesPerusahaan;
use App\Services\Dms\Roster\DmsRosterApproverDepartemen;
use App\Services\Dms\Roster\DmsRosterCakupanReader;
use App\Services\Dms\Roster\DmsRosterKaryawanAktif;
use App\Services\Dms\Roster\DmsRosterMasterEditService;
use App\Services\Dms\Roster\DmsRosterMasterCache;
use App\Services\Dms\Roster\DmsRosterMasterService;
use App\Services\Dms\Roster\DmsRosterPeopleService;
use App\Services\Dms\Roster\DmsRosterReviewDepartemen;
use App\Services\Dms\Roster\DmsRosterTimSafety;
use App\Services\Dms\Roster\DmsRosterLokasiSite;
use App\Services\Dms\Roster\DmsRosterTimSafetyTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * /dms/master-roster — Master Roster: upload jadwal kerja per karyawan
 * (Excel) dan approval-nya oleh admin. Logika baca & simpan file di
 * DmsRosterMasterService.
 */
final class RosterMasterController extends Controller
{
    private const PER_HALAMAN = 20;

    public function __construct(
        private readonly DmsRosterMasterService $service,
        private readonly DmsRosterKaryawanAktif $karyawanAktif,
        private readonly DmsRosterAksesPerusahaan $akses,
        private readonly DmsRosterCakupanReader $cakupan,
        private readonly DmsRosterApproverDepartemen $approverDepartemen,
        private readonly DmsRosterReviewDepartemen $reviewDepartemen,
    ) {}

    /**
     * Halaman Upload Roster: form upload + riwayat upload.
     */
    public function upload(Request $request, DmsRosterTimSafety $timSafety): View
    {
        // Halaman Upload hanya menampilkan upload milik user ini; seluruh upload ada di Approval.
        $pemilik = $this->pengguna();
        $status = (string) $request->query('status', '');

        return view('dms.roster-master.upload', [
            'daftar' => $this->daftar($request, $status, pemilik: $pemilik),
            'ringkas' => $this->ringkas(pemilik: $pemilik),
            'status' => $status,
            'pemilik' => $pemilik,
            'bulanTemplate' => CarbonImmutable::now()->addMonthNoOverflow()->format('Y-m'),
            'tahunTemplate' => CarbonImmutable::now()->addMonthsNoOverflow(1)->year,
            // Daftar perusahaan langsung dari bep_vw_safety_karyawan_aktif (cache 1 jam);
            // ?segarkan_pt=1 memaksa ambil ulang. null = view tidak terjangkau & belum ada salinan.
            'perusahaan' => $this->karyawanAktif->perusahaan($request->boolean('segarkan_pt')),
            'perusahaanGalat' => $this->karyawanAktif->galatTerakhir(),
            // Tab Tim Safety: jumlah personil Safety Operations per site (null = file tak terbaca).
            'timSafetySite' => $timSafety->perSite(),
            'timSafetyGalat' => $timSafety->galatTerakhir(),
            'tab' => $request->query('tab') === 'safety' ? 'safety' : 'perusahaan',
        ]);
    }

    /**
     * Template Roster & Penugasan Tim Safety: personil Safety Operations dari
     * file JSON personil OHS. Sheet Roster = 3 baris per orang (Shift / Lokasi /
     * Yang dicek); beberapa lokasi sehari dipisah koma. Dengan makro multi-pilih
     * (resources/excel/tim-safety-vbaProject.bin) file diunduh sebagai .xlsm.
     */
    public function templateSafety(Request $request, DmsRosterTimSafety $tim, DmsRosterTimSafetyTemplate $template, DmsRosterLokasiSite $lokasiSite): StreamedResponse|RedirectResponse
    {
        $bulan = static fn (string $v): ?CarbonImmutable => preg_match('/^\d{4}-\d{2}$/', $v) === 1
            ? CarbonImmutable::createFromFormat('!Y-m', $v)
            : null;
        $dari = $bulan((string) $request->query('dari', '')) ?? CarbonImmutable::now()->addMonthNoOverflow()->startOfMonth();
        $sampai = $bulan((string) $request->query('sampai', '')) ?? $dari;
        $site = mb_substr(trim((string) $request->query('site', '')), 0, 60);
        $kembali = redirect()->route('dms.master-roster.upload', ['tab' => 'safety']);

        $karyawan = $tim->karyawan($site);
        if ($karyawan === null) {
            return $kembali->with('error', 'Personil Tim Safety tidak bisa dibaca: '.$tim->galatTerakhir());
        }
        if ($karyawan === []) {
            return $kembali->with('error', 'Tidak ada personil Safety Operations aktif'.($site !== '' ? ' di site "'.$site.'"' : '').'.');
        }

        try {
            // Template setahun: ratusan ribu sel di sheet Roster.
            @ini_set('memory_limit', '1024M');
            @set_time_limit(300);
            $writer = new Xlsx($template->buat(
                $dari,
                $sampai,
                $karyawan,
                array_values((array) config('dms_roster.tim_safety.lokasi', [])),
                array_values((array) config('dms_roster.tim_safety.cek', [])),
                // Detail lokasi aktif per site dari DB; null (DB gagal) = pakai daftar config.
                $lokasiSite->perSite() ?? [],
            ));
        } catch (\InvalidArgumentException $e) {
            return $kembali->with('error', 'Template tidak dibuat: '.$e->getMessage());
        }

        $makro = DmsRosterTimSafetyTemplate::adaMakro();
        $nama = 'roster_penugasan_tim_safety_'
            .($site !== '' ? Str::slug($site).'_' : '')
            .$dari->format('Y-m').($sampai->format('Y-m') !== $dari->format('Y-m') ? '_sd_'.$sampai->format('Y-m') : '')
            .($makro ? '.xlsm' : '.xlsx');

        return response()->streamDownload(static function () use ($writer): void {
            $writer->save('php://output');
        }, $nama, [
            'Content-Type' => $makro
                ? 'application/vnd.ms-excel.sheet.macroEnabled.12'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Halaman Approval Roster: daftar upload, bawaan yang menunggu approval.
     */
    /**
     * Overview Roster: daftar semua perusahaan yang sudah meng-upload roster.
     * Jadwal tiap perusahaan dibuka per baris (collapse, seperti tabel
     * Scorecard Ringkasan Roster) dan dimuat dari overviewJadwal() saat dibuka.
     * ?pt= membuka perusahaan itu sejak awal.
     */
    public function overview(Request $request): View
    {
        // Perusahaan/site di config dms_roster.master.overview_dikecualikan tidak dihitung.
        $perusahaan = $this->service->perusahaanTerupload($this->cakupan->peta(), true);

        return view('dms.roster-master.overview', [
            'perusahaan' => $this->statusPeriode($perusahaan),
            'ringkas' => $this->ringkasOverview($perusahaan),
            'buka' => (string) $request->query('pt', ''),
            'cakupan' => $this->cakupan->cakupan(),
        ]);
    }

    /** Batas "segera habis" di Overview Roster: periode roster tinggal sekian hari. */
    private const SEGERA_HABIS_HARI = 7;

    /**
     * Tambahkan status periode terhadap hari ini + posisi bar garis waktu
     * (persen dari rentang gabungan semua perusahaan).
     *
     * @param  list<array<string, mixed>>  $perusahaan
     * @return list<array<string, mixed>>
     */
    private function statusPeriode(array $perusahaan): array
    {
        if ($perusahaan === []) {
            return [];
        }
        $hariIni = CarbonImmutable::today();
        $awal = CarbonImmutable::parse(min(array_column($perusahaan, 'dari')));
        $akhir = CarbonImmutable::parse(max(array_column($perusahaan, 'sampai')));
        $total = max(1, $awal->diffInDays($akhir) + 1);
        $maksKaryawan = max(1, ...array_column($perusahaan, 'karyawan'));

        return array_map(function (array $p) use ($hariIni, $awal, $total, $maksKaryawan): array {
            $dari = CarbonImmutable::parse($p['dari']);
            $sampai = CarbonImmutable::parse($p['sampai']);
            $sisa = (int) $hariIni->diffInDays($sampai, false);

            [$status, $label] = match (true) {
                $sampai->lt($hariIni) => ['berakhir', 'Berakhir '.$sampai->format('d/m')],
                $dari->gt($hariIni) => ['belum', 'Mulai '.$dari->format('d/m')],
                $sisa < self::SEGERA_HABIS_HARI => ['segera', $sisa === 0 ? 'Habis hari ini' : 'Habis '.$sisa.' hari lagi'],
                default => ['berlaku', 'Berlaku · sisa '.$sisa.' hari'],
            };

            return $p + [
                'status' => $status,
                'status_label' => $label,
                'bar_kiri' => round($awal->diffInDays($dari) / $total * 100, 2),
                'bar_lebar' => max(1.5, round(($dari->diffInDays($sampai) + 1) / $total * 100, 2)),
                'karyawan_persen' => round($p['karyawan'] / $maksKaryawan * 100, 1),
            ];
        }, $perusahaan);
    }

    /**
     * Angka KPI Overview Roster.
     *
     * @param  list<array<string, mixed>>  $perusahaan
     * @return array<string, mixed>
     */
    private function ringkasOverview(array $perusahaan): array
    {
        $hariIni = CarbonImmutable::today();
        $awal = $perusahaan === [] ? $hariIni : CarbonImmutable::parse(min(array_column($perusahaan, 'dari')));
        $akhir = $perusahaan === [] ? $hariIni : CarbonImmutable::parse(max(array_column($perusahaan, 'sampai')));
        $total = max(1, $awal->diffInDays($akhir) + 1);
        $berlaku = array_filter($perusahaan, static fn (array $p): bool => $p['dari'] <= $hariIni->toDateString() && $p['sampai'] >= $hariIni->toDateString());
        $segera = array_filter($berlaku, fn (array $p): bool => (int) $hariIni->diffInDays(CarbonImmutable::parse($p['sampai']), false) < self::SEGERA_HABIS_HARI);

        return [
            'perusahaan' => count($perusahaan),
            'berlaku' => count($berlaku),
            'karyawan' => array_sum(array_column($perusahaan, 'karyawan')),
            'karyawan_berlaku' => array_sum(array_column($berlaku, 'karyawan')),
            'disetujui' => array_sum(array_column($perusahaan, 'disetujui')),
            'menunggu' => array_sum(array_column($perusahaan, 'menunggu')),
            'pt_menunggu' => array_values(array_column(array_filter($perusahaan, static fn (array $p): bool => $p['menunggu'] > 0), 'perusahaan')),
            'pt_segera' => array_values(array_column($segera, 'perusahaan')),
            'segera_hari' => self::SEGERA_HABIS_HARI,
            'rentang_awal' => $awal,
            'rentang_akhir' => $akhir,
            'hari_ini_persen' => $hariIni->between($awal, $akhir) ? round($awal->diffInDays($hariIni) / $total * 100, 2) : null,
        ];
    }

    /**
     * Isi panel jadwal satu perusahaan (fragmen HTML) — tabel bergaya Excel
     * per bulan dengan filter site, cari, dan "termasuk menunggu approval".
     */
    public function overviewJadwal(Request $request): View
    {
        $terpilih = collect($this->service->perusahaanTerupload($this->cakupan->peta(), true))->firstWhere('perusahaan', (string) $request->query('pt', ''));
        abort_if($terpilih === null, 404);

        $halaman = max(1, (int) $request->query('hal', 1));
        $site = mb_substr(trim((string) $request->query('site', '')), 0, 60);
        $cari = mb_substr(trim((string) $request->query('q', '')), 0, 50);
        $menunggu = $request->boolean('menunggu');
        if (! in_array($site, $terpilih['site'], true)) {
            $site = '';
        }

        // Bulan bawaan: bulan ini bila masuk rentang roster perusahaan, kalau tidak bulan terakhirnya.
        $dariData = CarbonImmutable::parse($terpilih['dari'])->startOfMonth();
        $sampaiData = CarbonImmutable::parse($terpilih['sampai'])->startOfMonth();
        $minta = (string) $request->query('bulan', '');
        $bulan = preg_match('/^\d{4}-\d{2}$/', $minta) === 1 ? CarbonImmutable::createFromFormat('!Y-m', $minta) : null;
        if ($bulan === null) {
            $kini = CarbonImmutable::now()->startOfMonth();
            $bulan = $kini->betweenIncluded($dariData, $sampaiData) ? $kini : $sampaiData;
        }

        $tanggal = [];
        for ($t = $bulan->startOfMonth(); $t->lte($bulan->endOfMonth()); $t = $t->addDay()) {
            $tanggal[] = $t;
        }
        $grid = $this->service->jadwalBerlaku($terpilih['perusahaan'], $bulan->startOfMonth(), $bulan->endOfMonth(),
            $site, $cari, $menunggu, $halaman, self::PER_HALAMAN_GRID, $terpilih['ejaan']);

        return view('dms.roster-master._overview-jadwal', [
            'terpilih' => $terpilih,
            'bulan' => $bulan,
            'site' => $site,
            'cari' => $cari,
            'menunggu' => $menunggu,
            'grid' => $grid,
            'tanggal' => $tanggal,
            'halaman' => $halaman,
            'perHalaman' => self::PER_HALAMAN_GRID,
            'totalHalaman' => max(1, (int) ceil($grid['total'] / self::PER_HALAMAN_GRID)),
        ]);
    }

    private const PER_HALAMAN_GRID = 25;

    /**
     * Isi modal "Kurang" di kartu Cakupan upload roster (fragmen HTML): untuk
     * satu perusahaan aktif, karyawan aktif yang BELUM ada di roster mana pun
     * (sel jadwal kosong), atau yang SUDAH — dengan jadwal gabungan per bulan
     * (dobel = upload terbaru, aturan sama dengan Edit Roster).
     */
    private const PER_HALAMAN_PEOPLE = 50;

    /**
     * Filter tab People / Org chart / Time off: perusahaan & site yang valid.
     *
     * @param  array<string, array<string, int>>  $opsi
     * @return array{0:string,1:string}
     */
    private function filterPeople(Request $request, array $opsi): array
    {
        // Tanpa parameter pt (tab baru dibuka) = perusahaan bawaan; pt kosong = semua perusahaan.
        $pt = $request->has('pt') ? (string) $request->query('pt', '') : (string) config('dms_roster.master.people_default_pt', '');
        $site = (string) $request->query('site', '');
        if (! isset($opsi[$pt])) {
            $pt = '';
        }
        $sites = [];
        foreach ($pt === '' ? $opsi : [$opsi[$pt]] as $s) {
            $sites += $s;
        }
        if (! isset($sites[$site])) {
            $site = '';
        }

        return [$pt, $site];
    }

    /**
     * Filter departemen: daftar pilihan untuk perusahaan/site terpilih + nilai yang valid.
     *
     * @param  array<string, array<string, int>>|null  $opsi
     * @return array{0: array<string,int>, 1: string}
     */
    private function filterDept(Request $request, DmsRosterPeopleService $people, ?array $opsi, string $pt, string $site): array
    {
        if ($opsi === null) {
            return [[], ''];
        }
        try {
            $depts = $people->departemen($opsi, $pt, $site);
        } catch (\Throwable $e) {
            report($e);
            $depts = [];
        }
        $dept = (string) $request->query('dept', '');

        return [$depts, isset($depts[$dept]) ? $dept : ''];
    }

    /** Opsi filter untuk view: perusahaan => list site. */
    private static function opsiView(array $opsi): array
    {
        return array_map(static fn (array $s): array => array_map('strval', array_keys($s)), $opsi);
    }

    /** Filter bulan (?bulan=YYYY-MM) tab People / Time off — tidak valid atau kosong = bulan berjalan. */
    private static function filterBulan(Request $request): CarbonImmutable
    {
        $minta = (string) $request->query('bulan', '');

        return preg_match('/^\d{4}-\d{2}$/', $minta) === 1 ? CarbonImmutable::createFromFormat('!Y-m', $minta) : CarbonImmutable::now()->startOfMonth();
    }

    /** Tab People: direktori karyawan aktif + status roster per orang (query per halaman). */
    public function overviewPeople(Request $request, DmsRosterPeopleService $people): View
    {
        $opsi = $people->opsi();
        [$pt, $site] = $this->filterPeople($request, $opsi ?? []);
        [$depts, $dept] = $this->filterDept($request, $people, $opsi, $pt, $site);
        $cari = mb_substr(trim((string) $request->query('q', '')), 0, 60);
        $halaman = max(1, (int) $request->query('hal', 1));
        $data = $opsi === null ? ['baris' => [], 'total' => 0] : $people->halaman($opsi, $pt, $site, $cari, $halaman, self::PER_HALAMAN_PEOPLE, $dept);

        return view('dms.roster-master._ovt-people', [
            'tersedia' => $opsi !== null,
            'opsi' => self::opsiView($opsi ?? []), 'pt' => $pt, 'site' => $site, 'depts' => $depts, 'dept' => $dept, 'cari' => $cari,
            'baris' => $data['baris'], 'total' => $data['total'], 'halaman' => $halaman, 'perHalaman' => self::PER_HALAMAN_PEOPLE,
            'statusSid' => DmsRosterPeopleService::statusRoster(array_column($data['baris'], 'sid')),
            // Bulan hanya dipakai download Excel (jadwal harian), bukan tabel di layar ini.
            'bulan' => self::filterBulan($request),
        ]);
    }

    /**
     * Download Excel tab People: karyawan yang cocok filter aktif (pt/site/dept/q), dengan jadwal
     * roster harian satu bulan (format "ROSTER KERJA KARYAWAN", sama dengan Template Upload / Download
     * Edit Roster) — bukan cuma status "Disetujui/Otomatis", tapi kode roster tiap tanggal (D1-D13,
     * N1-N7, OFF, CT, dst). Identitas (nama/perusahaan/jabatan/site) dari karyawan aktif ClickHouse;
     * jadwal dari roster gabungan lintas perusahaan per SID (DmsRosterMasterEditService::grid).
     */
    public function overviewPeopleUnduh(Request $request, DmsRosterPeopleService $people, DmsRosterMasterEditService $gabungan): StreamedResponse
    {
        $opsi = $people->opsi();
        abort_if($opsi === null, 503, 'Data karyawan aktif tidak bisa dibaca: ClickHouse OBDS tidak terjangkau dari server ini.');
        [$pt, $site] = $this->filterPeople($request, $opsi);
        [, $dept] = $this->filterDept($request, $people, $opsi, $pt, $site);
        $cari = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        $total = $people->hitung($opsi, $pt, $site, $cari, $dept);
        abort_if($total === 0, 404, 'Tidak ada karyawan yang cocok dengan filter ini.');
        abort_if($total > DmsRosterPeopleService::MAKS_UNDUH, 422, 'Terlalu banyak untuk satu file: '
            .number_format($total, 0, ',', '.').' karyawan (maks '.number_format(DmsRosterPeopleService::MAKS_UNDUH, 0, ',', '.')
            .'). Pilih satu perusahaan/site atau persempit pencarian.');

        $bulan = self::filterBulan($request);
        $dari = $bulan->startOfMonth();
        $sampai = $bulan->endOfMonth();

        $baris = $people->semua($opsi, $pt, $site, $cari, $dept);
        $jadwalPerSid = [];
        foreach (array_chunk(array_column($baris, 'sid'), 1000) as $potongan) {
            $grid = $gabungan->grid(null, $dari, $sampai, '', 1, count($potongan), '', $potongan);
            foreach ($grid['karyawan'] as $k) {
                $jadwalPerSid[$k['sid']] = $k['jadwal'];
            }
        }

        $karyawan = array_map(static fn (array $k): array => [
            'sid' => $k['sid'], 'nama' => $k['nama'], 'perusahaan' => $k['perusahaan'],
            'jabatan' => $k['fungsional'] !== '' ? $k['fungsional'] : $k['jabatan'],
            'site' => $k['site'] !== '' ? $k['site'] : 'Tanpa site',
            'jadwal' => array_map(static fn (array $h): string => (string) $h['kode'], $jadwalPerSid[$k['sid']] ?? []),
        ], $baris);

        // Ribuan karyawan × puluhan hari: PhpSpreadsheet butuh memori & waktu lebih dari bawaan.
        @set_time_limit(300);
        $batas = (string) ini_get('memory_limit');
        if ($batas !== '-1' && (function_exists('ini_parse_quantity') ? ini_parse_quantity($batas) : (int) $batas) < 1024 ** 3) {
            ini_set('memory_limit', '1024M');
        }
        $writer = new Xlsx($this->service->template($dari, $sampai, $karyawan));
        $nama = 'people_'.Str::slug($pt !== '' ? $pt : 'semua_perusahaan', '_')
            .($site !== '' ? '_'.Str::slug($site, '_') : '').'_'.$bulan->format('Y-m').'.xlsx';

        return response()->streamDownload(static function () use ($writer): void {
            $writer->save('php://output');
        }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Tab Org chart: perusahaan → site → departemen → tingkat jabatan (jumlah dihitung ClickHouse). */
    public function overviewOrg(Request $request, DmsRosterPeopleService $people): View
    {
        $opsi = $people->opsi();
        [$pt, $site] = $this->filterPeople($request, $opsi ?? []);
        [$depts, $dept] = $this->filterDept($request, $people, $opsi, $pt, $site);
        $pohon = $opsi === null ? [] : DmsRosterPeopleService::org($people->grupOrg($opsi, $pt, $site, $dept));

        return view('dms.roster-master._ovt-org', [
            'tersedia' => $opsi !== null,
            'opsi' => self::opsiView($opsi ?? []), 'pt' => $pt, 'site' => $site, 'depts' => $depts, 'dept' => $dept,
            'pohon' => $pohon,
            'total' => array_sum(array_column($pohon, 'jumlah')),
        ]);
    }

    /**
     * Tab Time off: hari cuti / sakit / izin (kode roster CT, S, I) satu bulan.
     * Detail per orang hanya untuk satu perusahaan; semua perusahaan = jumlah per perusahaan.
     */
    public function overviewTimeOff(Request $request, DmsRosterPeopleService $people): View
    {
        $opsi = $people->opsi();
        [$pt, $site] = $this->filterPeople($request, $opsi ?? []);
        [$depts, $dept] = $this->filterDept($request, $people, $opsi, $pt, $site);
        $bulan = self::filterBulan($request);

        $tanggal = [];
        for ($t = $bulan->startOfMonth(); $t->lte($bulan->endOfMonth()); $t = $t->addDay()) {
            $tanggal[] = $t;
        }

        $data = null;
        $perPt = [];
        $populasi = 0;
        if ($opsi !== null && $pt !== '') {
            $karyawan = $people->karyawanPt($opsi, $pt, $site, $dept);
            $populasi = count($karyawan);
            $data = DmsRosterPeopleService::timeOff(
                DmsRosterPeopleService::tidakMasukSid(array_column($karyawan, 'sid'), $bulan),
                $karyawan,
                $bulan,
            );
        } elseif ($opsi !== null) {
            $perPt = DmsRosterPeopleService::tidakMasukPerPt($bulan);
        }

        return view('dms.roster-master._ovt-timeoff', [
            'tersedia' => $opsi !== null,
            'opsi' => self::opsiView($opsi ?? []), 'pt' => $pt, 'site' => $site, 'depts' => $depts, 'dept' => $dept, 'bulan' => $bulan, 'tanggal' => $tanggal,
            'data' => $data, 'perPt' => $perPt, 'populasi' => $populasi,
        ]);
    }

    public function overviewKurang(Request $request, DmsRosterMasterEditService $gabungan): View
    {
        $pt = mb_substr(trim((string) $request->query('pt', '')), 0, 255);
        abort_if($pt === '', 404);
        // Filter site di kartu cakupan ikut dibawa ke modal ('' = semua site).
        $site = mb_substr(trim((string) $request->query('site', '')), 0, 60);
        $tampil = $request->query('tampil') === 'sudah' ? 'sudah' : 'belum';
        $halaman = max(1, (int) $request->query('hal', 1));
        $cari = mb_substr(trim((string) $request->query('q', '')), 0, 50);
        $minta = (string) $request->query('bulan', '');
        $bulan = preg_match('/^\d{4}-\d{2}$/', $minta) === 1 ? CarbonImmutable::createFromFormat('!Y-m', $minta) : CarbonImmutable::now()->startOfMonth();
        $tanggal = [];
        for ($t = $bulan->startOfMonth(); $t->lte($bulan->endOfMonth()); $t = $t->addDay()) {
            $tanggal[] = $t;
        }

        $aktif = $this->karyawanAktif->untukPerusahaan($pt, $site);
        $ejaan = $this->cakupan->ejaanUntuk($pt);
        $diRoster = $this->cakupan->sidRoster($ejaan);
        $mirip = static fn (array $k): bool => $cari === '' || stripos($k['sid'].' '.$k['nama'], $cari) !== false;

        $belum = $aktif === null ? [] : $this->belumDiRoster($aktif, $diRoster);
        if ($tampil === 'belum') {
            $daftar = array_values(array_filter($belum, $mirip));
            $grid = [
                'total' => count($daftar),
                'karyawan' => array_map(static fn (array $k): array => $k + ['jam_awal' => null, 'jam_akhir' => null, 'jam_total' => null, 'jadwal' => []],
                    array_slice($daftar, ($halaman - 1) * self::PER_HALAMAN_GRID, self::PER_HALAMAN_GRID)),
            ];
        } else {
            $grid = $gabungan->grid($ejaan, $bulan->startOfMonth(), $bulan->endOfMonth(), $cari, $halaman, self::PER_HALAMAN_GRID, $site);
        }

        return view('dms.roster-master._kurang', [
            'pt' => $pt,
            'site' => $site,
            'tampil' => $tampil,
            'bulan' => $bulan,
            'tanggal' => $tanggal,
            'cari' => $cari,
            'grid' => $grid,
            'halaman' => $halaman,
            'perHalaman' => self::PER_HALAMAN_GRID,
            'totalHalaman' => max(1, (int) ceil($grid['total'] / self::PER_HALAMAN_GRID)),
            'aktifTerbaca' => $aktif !== null,
            'jumlah' => ['aktif' => $aktif === null ? null : count($aktif), 'belum' => count($belum), 'roster' => count($diRoster)],
        ]);
    }

    /**
     * Karyawan aktif yang SID-nya belum ada di roster mana pun ($diRoster =
     * peta SID huruf besar dari DmsRosterCakupanReader::sidRoster()).
     */
    private function belumDiRoster(array $aktif, array $diRoster): array
    {
        return array_values(array_filter($aktif, static fn (array $k): bool => ! isset($diRoster[mb_strtoupper($k['sid'])])));
    }

    public function approval(Request $request): View
    {
        $status = (string) $request->query('status', DmsRosterMasterUpload::STATUS_PENDING);
        // Assign Role: hanya roster perusahaan yang di-assign ke user ini.
        $cakupan = $this->cakupan();

        return view('dms.roster-master.approval', [
            'daftar' => $this->daftar($request, $status, $cakupan, true),
            'ringkas' => $this->ringkas($cakupan, true),
            'status' => $status,
            'cakupan' => $cakupan,
            'departemenApprover' => $this->approverDepartemen->departemenUser($this->userLogin()),
            'departemenSiap' => $this->approverDepartemen->dataTersedia(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            // .xlsm = template Tim Safety dengan makro dropdown multi-pilih.
            'file' => ['required', 'file', 'mimes:xlsx,xlsm,xls', 'max:10240'],
        ], [
            'judul.required' => 'Judul roster wajib diisi.',
            'file.required' => 'File Excel roster wajib diupload.',
            'file.mimes' => 'File harus Excel (.xlsx / .xlsm / .xls).',
        ]);

        $hasil = $this->service->simpan($request->file('file'), $data['judul'], $data['catatan'] ?? null, $this->pengguna());

        if ($hasil['upload'] === null) {
            return back()->withInput()->with('galat_roster', $hasil['galat']);
        }

        $u = $hasil['upload'];

        return redirect()
            ->route('dms.master-roster.show', $u->id)
            ->with('success', 'Roster "'.$u->judul.'" terupload: '.number_format($u->jumlah_karyawan, 0, ',', '.').' karyawan, '
                .number_format($u->jumlah_jadwal, 0, ',', '.').' jadwal. Menunggu approval.');
    }

    public function show(Request $request, int $id): View
    {
        $upload = DmsRosterMasterUpload::findOrFail($id);
        $cakupan = $this->cakupan();
        $ptUpload = $this->akses->perusahaanUpload($upload->id);
        // Upload terbuka tanpa assign, jadi pengupload selalu boleh melihat hasilnya.
        $user = $this->userLogin();
        abort_unless(
            $upload->diuploadOleh($user)
                || DmsRosterAksesPerusahaan::terlihat($cakupan, $ptUpload)
                || $this->approverDepartemen->bolehLihat($user, $upload->id),
            403,
            'Roster ini bukan perusahaan yang di-assign ke akun Anda.',
        );
        $halaman = max(1, (int) $request->query('hal', 1));
        $cari = mb_substr(trim((string) $request->query('q', '')), 0, 50);
        // Manager departemen, atau Assign Role ke sebagian perusahaan roster
        // campuran, hanya memutuskan baris miliknya — jadi hanya itu yang ditampilkan.
        $hanyaDepartemen = $upload->isPending() && $this->hanyaDepartemen($upload->id, $cakupan, $ptUpload);
        $ejaanSebagian = $upload->isPending() && ! $hanyaDepartemen
            ? $this->perusahaanSebagian($cakupan, $ptUpload)
            : [];
        $sidLingkup = match (true) {
            $hanyaDepartemen => $this->approverDepartemen->sidUntuk($user),
            $ejaanSebagian !== [] => $this->akses->sidPerusahaan($upload->id, $ejaanSebagian),
            default => null,
        };
        $grid = $this->service->grid($upload, $halaman, 25, $cari, null, $sidLingkup);

        $tanggal = [];
        for ($t = CarbonImmutable::parse($upload->periode_mulai); $t->lte($upload->periode_selesai); $t = $t->addDay()) {
            $tanggal[] = $t;
        }

        return view('dms.roster-master.show', [
            'upload' => $upload,
            'grid' => $grid,
            'tanggal' => $tanggal,
            'halaman' => $halaman,
            'totalHalaman' => max(1, (int) ceil($grid['total'] / 25)),
            'cari' => $cari,
            'tumpang' => $upload->isPending() ? $this->service->jumlahTumpang($upload, $sidLingkup) : 0,
            'ptUpload' => $ptUpload,
            'bolehReview' => $this->bolehReview($upload->id, $cakupan, $ptUpload),
            'lingkupDepartemen' => $hanyaDepartemen ? [
                'nama' => $this->approverDepartemen->departemenUser($user),
                'karyawan' => $this->reviewDepartemen->jumlahKaryawan($upload, $sidLingkup),
                'total' => $this->reviewDepartemen->jumlahKaryawan($upload),
            ] : null,
            'lingkupPerusahaan' => $ejaanSebagian !== [] ? [
                'nama' => implode(' & ', $ejaanSebagian),
                'karyawan' => $this->reviewDepartemen->jumlahKaryawan($upload, $sidLingkup),
                'total' => $this->reviewDepartemen->jumlahKaryawan($upload),
            ] : null,
        ]);
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        return $this->review($request, $id, true);
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        return $this->review($request, $id, false);
    }

    public function destroy(int $id): RedirectResponse
    {
        $upload = DmsRosterMasterUpload::findOrFail($id);
        $user = Auth::user();
        abort_unless($upload->bolehDihapusOleh($user instanceof \App\Models\User ? $user : null), 403,
            'Hanya pengupload roster ini atau admin yang boleh menghapusnya, dan hanya selama belum disetujui.');

        $jadwal = (int) $upload->jumlah_jadwal;
        try {
            $this->service->hapus($upload);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('dms.master-roster.upload')->with('success', 'Roster "'.$upload->judul.'" dihapus beserta '
            .number_format($jadwal, 0, ',', '.').' jadwalnya.');
    }

    /**
     * Template untuk rentang bulan ?dari=YYYY-MM&sampai=YYYY-MM (maks 12 bulan,
     * mis. Januari–Desember). ?bulan=YYYY-MM lama tetap diterima (satu bulan).
     * ?perusahaan=<nama> mengisi baris karyawan perusahaan itu (SID, nama,
     * jabatan, site), ?site=<site> membatasi ke satu site; jadwalnya tinggal diisi.
     * ?belum=1 (tombol di modal Overview) hanya memuat karyawan aktif yang belum
     * ada di roster mana pun (menunggu approval maupun disetujui).
     */
    public function template(Request $request): StreamedResponse|RedirectResponse
    {
        $bulan = static fn (string $v): ?CarbonImmutable => preg_match('/^\d{4}-\d{2}$/', $v) === 1
            ? CarbonImmutable::createFromFormat('!Y-m', $v)
            : null;
        $dari = $bulan((string) $request->query('dari', $request->query('bulan', '')))
            ?? CarbonImmutable::now()->addMonthNoOverflow()->startOfMonth();
        $sampai = $bulan((string) $request->query('sampai', '')) ?? $dari;

        // Filter perusahaan: baris karyawan terisi dari bep_vw_safety_karyawan_aktif.
        $pt = mb_substr(trim((string) $request->query('perusahaan', '')), 0, 255);
        $site = mb_substr(trim((string) $request->query('site', '')), 0, 60);
        $karyawan = [];
        if ($pt !== '') {
            $karyawan = $this->karyawanAktif->untukPerusahaan($pt, $site);
            if ($karyawan === null) {
                return redirect()->route('dms.master-roster.upload')
                    ->with('error', 'Daftar karyawan aktif belum tersedia, coba lagi setelah sinkronisasi berikutnya.');
            }
            if ($karyawan === []) {
                return redirect()->route('dms.master-roster.upload')
                    ->with('error', 'Tidak ada karyawan aktif untuk perusahaan "'.$pt.'"'.($site !== '' ? ' di site "'.$site.'"' : '').'.');
            }
        }
        $belum = $pt !== '' && $request->boolean('belum');
        if ($belum) {
            $karyawan = $this->belumDiRoster($karyawan, $this->cakupan->sidRoster($this->cakupan->ejaanUntuk($pt)));
            if ($karyawan === []) {
                return redirect()->route('dms.master-roster.upload')
                    ->with('error', 'Semua karyawan aktif "'.$pt.'"'.($site !== '' ? ' di site "'.$site.'"' : '').' sudah ada di roster.');
            }
        }

        try {
            $writer = new Xlsx($this->service->template($dari, $sampai, $karyawan));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('dms.master-roster.upload')->with('error', 'Template tidak dibuat: '.$e->getMessage());
        }

        $nama = 'template_master_roster_'
            .($pt !== '' ? \Illuminate\Support\Str::slug(\App\Services\Dms\Roster\DmsRosterSyncService::kodePt($pt)).'_' : '')
            .($pt !== '' && $site !== '' ? \Illuminate\Support\Str::slug($site).'_' : '')
            .($belum ? 'belum_roster_' : '')
            .$dari->format('Y-m').($sampai->format('Y-m') !== $dari->format('Y-m') ? '_sd_'.$sampai->format('Y-m') : '').'.xlsx';

        return response()->streamDownload(static function () use ($writer): void {
            $writer->save('php://output');
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * File asli yang di-upload.
     */
    public function file(int $id): StreamedResponse
    {
        $upload = DmsRosterMasterUpload::findOrFail($id);
        abort_unless($upload->path_file !== '' && Storage::disk('local')->exists($upload->path_file), 404);

        return Storage::disk('local')->download($upload->path_file, $upload->nama_file);
    }

    /**
     * Gambar tanda tangan approver (disimpan di disk local, tidak publik).
     */
    public function ttd(int $id): \Symfony\Component\HttpFoundation\Response
    {
        $upload = DmsRosterMasterUpload::findOrFail($id);
        abort_unless($upload->ttd_path && Storage::disk('local')->exists($upload->ttd_path), 404);

        return Storage::disk('local')->response($upload->ttd_path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    private function review(Request $request, int $id, bool $setuju): RedirectResponse
    {
        $data = $request->validate([
            'catatan_review' => [$setuju ? 'nullable' : 'required', 'string', 'max:1000'],
            // Persetujuan: tanda tangan digambar (data URL PNG) ATAU file gambar.
            'ttd_mode' => [$setuju ? 'required' : 'nullable', 'in:gambar,upload'],
            'ttd_data' => ['nullable', 'string', 'max:3000000'],
            'ttd_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [
            'catatan_review.required' => 'Alasan penolakan wajib diisi.',
            'ttd_mode.required' => 'Persetujuan wajib disertai tanda tangan.',
            'ttd_file.mimes' => 'File tanda tangan harus PNG atau JPG.',
            'ttd_file.max' => 'File tanda tangan maksimal 2 MB.',
        ]);
        $upload = DmsRosterMasterUpload::findOrFail($id);
        $cakupan = $this->cakupan();
        $ptUpload = $this->akses->perusahaanUpload($upload->id);
        if (! $this->bolehReview($upload->id, $cakupan, $ptUpload)) {
            return back()->with('error', 'Anda hanya boleh '.($setuju ? 'menyetujui' : 'menolak')
                .' roster untuk perusahaan yang di-assign ke akun Anda (menu Assign Role), atau karyawan departemen Anda di roster PT Berau Coal.');
        }

        $ejaanSebagian = $this->perusahaanSebagian($cakupan, $ptUpload);
        $simpanTtd = fn (DmsRosterMasterUpload $u): ?array => $setuju ? $this->simpanTtd($request, $data, $u) : null;
        $labelPesan = null;
        try {
            if ($this->hanyaDepartemen($upload->id, $cakupan, $ptUpload)) {
                $user = $this->userLogin();
                $departemen = (string) $this->approverDepartemen->departemenUser($user);
                $labelPesan = 'departemen '.$departemen;
                $hasil = $this->reviewDepartemen->review(
                    $upload,
                    $this->approverDepartemen->sidUntuk($user),
                    $departemen,
                    $setuju,
                    $data['catatan_review'] ?? null,
                    $this->pengguna(),
                    $simpanTtd,
                );
            } elseif ($ejaanSebagian !== []) {
                // Roster campuran: baris perusahaan Anda dipecah & direview,
                // sisanya (perusahaan lain) tetap menunggu PIC masing-masing.
                $labelPesan = implode(' & ', $ejaanSebagian);
                $hasil = $this->reviewDepartemen->review(
                    $upload,
                    $this->akses->sidPerusahaan($upload->id, $ejaanSebagian),
                    $labelPesan,
                    $setuju,
                    $data['catatan_review'] ?? null,
                    $this->pengguna(),
                    $simpanTtd,
                );
            } else {
                $this->service->review($upload, $setuju, $data['catatan_review'] ?? null, $this->pengguna(), $simpanTtd($upload));
                $hasil = $upload;
            }
        } catch (RuntimeException $e) {
            return back()->withInput($request->except('ttd_data', 'ttd_file'))->with('error', $e->getMessage());
        }

        $keputusan = $setuju ? 'disetujui' : 'ditolak';
        $pesan = $hasil->id === $upload->id
            ? 'Roster "'.$hasil->judul.'" '.$keputusan.'.'
            : number_format((int) $hasil->jumlah_karyawan, 0, ',', '.').' karyawan '.$labelPesan.' '.$keputusan.' sebagai "'.$hasil->judul.'". '
                .number_format((int) $upload->refresh()->jumlah_karyawan, 0, ',', '.').' karyawan lain tetap menunggu approval.';

        return redirect()->route('dms.master-roster.show', $hasil->id)->with('success', $pesan);
    }

    /**
     * @param  array<string, mixed>  $data  hasil validasi review()
     * @return array{path:string,sumber:string}
     */
    private function simpanTtd(Request $request, array $data, DmsRosterMasterUpload $upload): array
    {
        if ($data['ttd_mode'] === 'upload' && ! $request->hasFile('ttd_file')) {
            throw new RuntimeException('Pilih file gambar tanda tangan untuk di-upload.');
        }

        // Mode gambar mengirim PNG hasil canvas lewat ttd_file (ttd_data
        // hanya cadangan browser lama), jadi file dipakai di kedua mode.
        return $this->service->simpanTtd(
            $upload,
            $data['ttd_mode'] === 'gambar' ? ($data['ttd_data'] ?? null) : null,
            $request->file('ttd_file'),
            $data['ttd_mode'] === 'gambar',
        );
    }

    /**
     * @param  list<string>|null  $cakupan  dipakai bila $batasi (halaman Approval)
     */
    private function daftar(Request $request, string $status, ?array $cakupan = null, bool $batasi = false, ?string $pemilik = null): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DmsRosterMasterUpload::query()->orderByDesc('created_at');
        $this->hanyaMilik($q, $pemilik);
        if ($batasi) {
            $this->akses->batasiUpload($q, $cakupan, $this->approverDepartemen->uploadUntuk($this->userLogin()));
        }
        if (in_array($status,[DmsRosterMasterUpload::STATUS_PENDING, DmsRosterMasterUpload::STATUS_APPROVED, DmsRosterMasterUpload::STATUS_REJECTED], true)) {
            $q->where('status', $status);
        }

        return $q->paginate(self::PER_HALAMAN)->withQueryString();
    }

    /**
     * Batasi ke upload satu user; diupload_oleh berisi nama saat upload
     * (aturan cocok sama dengan DmsRosterMasterUpload::diuploadOleh). null = semua.
     */
    private function hanyaMilik(\Illuminate\Database\Eloquent\Builder $q, ?string $pemilik): void
    {
        if ($pemilik !== null) {
            $q->whereRaw('LOWER(TRIM(diupload_oleh)) = ?', [mb_strtolower(trim($pemilik))]);
        }
    }

    /**
     * @return array<string, int>
     */
    private function ringkas(?array $cakupan = null, bool $batasi = false, ?string $pemilik = null): array
    {
        $q = DmsRosterMasterUpload::query();
        $this->hanyaMilik($q, $pemilik);
        if ($batasi) {
            $this->akses->batasiUpload($q, $cakupan, $this->approverDepartemen->uploadUntuk($this->userLogin()));
        }
        $n = $q->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');

        return [
            DmsRosterMasterUpload::STATUS_PENDING => (int) ($n[DmsRosterMasterUpload::STATUS_PENDING] ?? 0),
            DmsRosterMasterUpload::STATUS_APPROVED => (int) ($n[DmsRosterMasterUpload::STATUS_APPROVED] ?? 0),
            DmsRosterMasterUpload::STATUS_REJECTED => (int) ($n[DmsRosterMasterUpload::STATUS_REJECTED] ?? 0),
        ];
    }

    /**
     * @return list<string>|null null = semua perusahaan
     */
    private function cakupan(): ?array
    {
        return $this->akses->cakupan($this->userLogin());
    }

    /**
     * Assign Role (seluruh atau sebagian perusahaan roster ini), atau manager
     * departemen PT Berau Coal yang ada di roster ini.
     *
     * @param  list<string>|null  $cakupan
     * @param  list<string>  $ptUpload
     */
    private function bolehReview(int $uploadId, ?array $cakupan, array $ptUpload): bool
    {
        return DmsRosterAksesPerusahaan::mencakup($cakupan, $ptUpload)
            || $this->approverDepartemen->bolehReview($this->userLogin(), $uploadId, $ptUpload)
            || $this->perusahaanSebagian($cakupan, $ptUpload) !== [];
    }

    /**
     * Boleh review hanya karena manager departemen, bukan lewat Assign Role.
     *
     * @param  list<string>|null  $cakupan
     * @param  list<string>  $ptUpload
     */
    private function hanyaDepartemen(int $uploadId, ?array $cakupan, array $ptUpload): bool
    {
        return ! DmsRosterAksesPerusahaan::mencakup($cakupan, $ptUpload)
            && $this->approverDepartemen->bolehReview($this->userLogin(), $uploadId, $ptUpload);
    }

    /**
     * Roster campuran: perusahaan di $ptUpload yang masuk Assign Role user ini,
     * tapi bukan semuanya (kalau semuanya, bolehReview sudah true lewat
     * mencakup()). Perusahaan lain di file yang sama tetap menunggu PIC-nya
     * sendiri (user yang di-assign ke perusahaan itu).
     *
     * @param  list<string>|null  $cakupan
     * @param  list<string>  $ptUpload
     * @return list<string>
     */
    private function perusahaanSebagian(?array $cakupan, array $ptUpload): array
    {
        if ($cakupan === null || $cakupan === [] || DmsRosterAksesPerusahaan::mencakup($cakupan, $ptUpload)) {
            return [];
        }

        return DmsRosterAksesPerusahaan::ejaanTercakup($cakupan, $ptUpload);
    }

    private function userLogin(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function pengguna(): string
    {
        return mb_substr((string) (Auth::user()?->name ?? 'system'), 0, 150);
    }
}
