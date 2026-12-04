<?php

namespace App\Services\PetaRisiko\Drm;

use App\Services\PetaRisiko\Drm\Master\DrmMasterDb;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiPersetujuanService;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun snapshot Peta Risiko PJA (DRM 2.1) dari ClickHouse OBDS.
 * Query berat (aktivitas × detail lokasi, bahaya sorot, temuan open) dijalankan per site.
 *
 * Hasil: ['meta' => [...], 'pja' => [id => [...]]] untuk DrmRepository::simpan().
 */
class DrmSnapshotBuilder
{
    public const KEKERAPAN = ['Hampir Pasti', 'Sangat Mungkin', 'Mungkin', 'Kemungkinan Kecil', 'Langka'];

    public const KONSEKUENSI = ['Tidak Signifikan', 'Minor', 'Sedang', 'Major', 'Bencana'];

    public const LEVEL = ['Low', 'Medium', 'High', 'Significant'];

    /** Kolom baris aktivitas × detail lokasi di file PJA (array posisi, dipakai juga oleh JS). */
    public const KOLOM_AKT = ['dl', 'a', 'bahaya', 'k', 'g', 't', 'x', 'gOpen', 'gUlang', 'gStop', 'sig', 'high', 'terakhir', 'strip', 'viaBukti', 'proses'];

    /** Kolom baris bahaya HIRA di file PJA. 3 terakhir (item sumber label master) ditambahkan 4 Des 2026. */
    public const KOLOM_BAHAYA = ['hid', 'a', 'aktivitas', 'sub', 'bahaya', 'potensi', 'n1', 'k1', 'c1', 'n2', 'k2', 'c2', 'kontrol', 'faktor', 'proses',
        'item_sumber_observasi', 'item_sumber_oak', 'item_sumber_ketidaksesuaian'];

    private const TEMUAN_MAKS_PER_PJA = 400;

    /** Kunci ringkasMgmt yang tidak disimpan per PJA di meta (lihat beranda()). */
    private const BERAT_PER_PJA = ['kel' => 1, 'grp' => 1, 'gk' => 1, 'akt' => 1, 'gka' => 1, 'dlw' => 1, 'mx' => 1];

    /** Temuan open lebih lama dari ini (hari) dihitung "open lama" di tab Per PJA. */
    private const TEMUAN_LAMA_HARI = 30;

    /** @var Closure(string): void */
    private Closure $log;

    public function __construct(private readonly RfidClickHouseClient $ch, private readonly DrmStatusRelevansiPersetujuanService $relevansi)
    {
        $this->log = static function (string $pesan): void {
        };
    }

    /** @param Closure(string): void $log */
    public function denganLog(Closure $log): self
    {
        $this->log = $log;

        return $this;
    }

    /** @return array{meta: array<string, mixed>, pja: array<string, array<string, mixed>>} */
    public function bangun(CarbonImmutable $sampai): array
    {
        $master = DrmMaster::muat();
        // Kelompok aktivitas + regex dan tema + regex dari tabel master database bila sudah dikoreksi.
        $cfg = $master->cfgEfektif((array) config('peta_risiko_drm'));
        // Tabel OAK (bcbeats) tidak terbaca user koneksi → pakai salinan obds, dengan peringatan di log sync.
        [$cfg, $peringatanOak] = DrmSql::cfgAksesOak($this->ch, $cfg);
        if ($peringatanOak !== null) {
            ($this->log)('PERINGATAN: '.$peringatanOak);
        }
        $sql = new DrmSql($cfg, $sampai, $master->literal($cfg));

        $d = [
            'master' => $master,
            'sites' => array_column($this->ambil('daftar site', $sql->daftarSite()), 'site'),
            'hira' => $this->teksMaster($this->ambil('baseline HIRA (master M01)', $sql->hira()), $master),
            'dl' => $this->ambil('detail lokasi', $sql->detailLokasi()),
            'pja' => $this->ambil('master PJA', $sql->pja()),
            'matriks' => $this->ambil('matriks per cakupan (tren mingguan)', $sql->matriksCakupan()),
            'insiden' => $this->ambil('insiden', $sql->insiden()),
            'personil' => $this->ambil('personil PJA', $sql->personil()),
            'bearc' => $this->ambil('BeARC mingguan', $sql->bearc()),
            'coverage' => $this->ambil('coverage', $sql->coverage()),
            'mapping' => $this->ambil('mapping SAP per bahaya (Excel)', $sql->mappingBahaya()),
            'brc' => $this->ambil('beranda: insiden & root cause', $sql->berandaInsiden()),
            'akt' => [], 'sorot' => [], 'temuan' => [], 'statusBahaya' => [], 'pasangan' => [], 'bkel' => [], 'bspe' => [], 'bperusahaan' => [],
        ];
        // PIC Perusahaan RESMI per detlok (drm_master_lokasi_pic — sejak 27 Nov 2026 dari PIC_Detail_Lokasi
        // ClickHouse/sheet "Coverage Area All Site", BUKAN personil PJA/Mitra) untuk filter "Perusahaan" di
        // Beranda PJA (keputusan user 26 Nov 2026): tabel detail lokasi & coverage SAP per PJA sebelumnya tidak
        // bisa disaring per perusahaan karena snapshot lama tidak membawa info perusahaan per lokasi.
        $mulaiPic = microtime(true);
        $d['pic'] = DB::table('drm_master_lokasi_pic')->where('aktif', true)->get(['site', 'lokasi', 'detail', 'pic_perusahaan'])->map(fn ($r) => (array) $r)->all();
        ($this->log)(sprintf('%-45s %7s baris  %5.1f dtk', 'PIC Perusahaan per lokasi (MySQL)', number_format(count($d['pic']), 0, ',', '.'), microtime(true) - $mulaiPic));
        foreach ($d['sites'] as $site) {
            $s = $sql->untukSite($site);
            array_push($d['akt'], ...$this->ambil("aktivitas × detail lokasi {$site}", $s->aktivitasDetailLokasi()));
            array_push($d['sorot'], ...$this->ambil("bahaya sorot {$site}", $s->bahayaSorot()));
            array_push($d['temuan'], ...$this->ambil("temuan open {$site}", $s->temuanOpen()));
            array_push($d['statusBahaya'], ...$this->ambil("status per bahaya {$site} (Excel)", $s->statusPerBahaya()));
            array_push($d['pasangan'], ...$this->ambil("pasangan baseline {$site}", $s->pasanganBaseline()));
            array_push($d['bkel'], ...$this->ambil("beranda: bukti kelompok {$site}", $s->berandaKelompok()));
            array_push($d['bspe'], ...$this->ambil("beranda: bukti spesifik {$site}", $s->berandaSpesifik()));
            array_push($d['bperusahaan'], ...$this->ambil("beranda: bukti per perusahaan {$site}", $s->evidensiPerusahaan()));
        }

        return $this->susun($d, $sampai, $cfg);
    }

    /**
     * Periksa semua query dengan EXPLAIN (sintaks, nama kolom, tipe) tanpa membaca data.
     * Query per site diperiksa memakai site pertama.
     *
     * @return array<string, string|null>  label => pesan error (null = lolos)
     */
    public function cek(CarbonImmutable $sampai): array
    {
        $master = DrmMaster::muat();
        $cfg = $master->cfgEfektif((array) config('peta_risiko_drm'));
        // Tabel OAK (bcbeats) tidak terbaca user koneksi → pakai salinan obds, dengan peringatan di log sync.
        [$cfg, $peringatanOak] = DrmSql::cfgAksesOak($this->ch, $cfg);
        if ($peringatanOak !== null) {
            ($this->log)('PERINGATAN: '.$peringatanOak);
        }
        $sql = new DrmSql($cfg, $sampai, $master->literal($cfg));
        $site = $this->ch->select($sql->daftarSite())[0]['site'] ?? null;
        $s = $sql->untukSite($site);
        $daftar = [
            'baseline HIRA' => $sql->hira(), 'detail lokasi' => $sql->detailLokasi(), 'master PJA' => $sql->pja(),
            'matriks per cakupan' => $sql->matriksCakupan(), 'insiden' => $sql->insiden(), 'personil PJA' => $sql->personil(),
            'BeARC mingguan' => $sql->bearc(), 'coverage' => $sql->coverage(), 'mapping SAP per bahaya' => $sql->mappingBahaya(),
            "aktivitas × detail lokasi ({$site})" => $s->aktivitasDetailLokasi(), "bahaya sorot ({$site})" => $s->bahayaSorot(),
            "temuan open ({$site})" => $s->temuanOpen(), "status per bahaya ({$site})" => $s->statusPerBahaya(), "pasangan baseline ({$site})" => $s->pasanganBaseline(),
            'beranda: insiden & root cause' => $sql->berandaInsiden(),
            "beranda: bukti kelompok ({$site})" => $s->berandaKelompok(), "beranda: bukti spesifik ({$site})" => $s->berandaSpesifik(),
            "beranda: bukti per perusahaan ({$site})" => $s->evidensiPerusahaan(),
        ];

        $hasil = [];
        foreach ($daftar as $label => $q) {
            try {
                $this->ch->select('EXPLAIN '.trim($q), 120);
                $hasil[$label] = null;
            } catch (\Throwable $e) {
                $hasil[$label] = $e->getMessage();
            }
        }

        return $hasil;
    }

    /**
     * Rakit snapshot dari baris mentah hasil query (terpisah dari pengambilan agar bisa diuji).
     *
     * @param  array<string, list<mixed>>  $d
     * @param  array<string, mixed>  $cfg
     * @return array{meta: array<string, mixed>, pja: array<string, array<string, mixed>>}
     */
    public function susun(array $d, CarbonImmutable $sampai, array $cfg): array
    {
        $sites = $d['sites'];
        $hira = $this->indeks($d['hira'], 'hid');
        $dl = $this->indeks($d['dl'], 'dl');
        // PIC Perusahaan RESMI (drm_master_lokasi_pic, dari PIC_Detail_Lokasi ClickHouse sejak 27 Nov 2026) per
        // site+lokasi+detlok, dilekatkan ke tiap detail lokasi yang cocok persis — dasar filter "Perusahaan" di
        // Beranda PJA (keputusan user 26 Nov 2026).
        $picPerDetlok = [];
        foreach ($d['pic'] ?? [] as $p) {
            $k = mb_strtolower(trim((string) ($p['site'] ?? ''))).'|'.mb_strtolower(trim((string) ($p['lokasi'] ?? ''))).'|'.mb_strtolower(trim((string) ($p['detail'] ?? '')));
            $picPerDetlok[$k] = DrmMasterDb::pisahLabel((string) ($p['pic_perusahaan'] ?? ''));
        }
        foreach ($dl as $id => $row) {
            $k = mb_strtolower(trim((string) ($row['site'] ?? ''))).'|'.mb_strtolower(trim((string) ($row['lokasi'] ?? ''))).'|'.mb_strtolower(trim((string) ($row['detlok'] ?? '')));
            $dl[$id]['pic'] = $picPerDetlok[$k] ?? [];
        }
        $pja = $this->indeks($d['pja'], 'id');
        ['insiden' => $insiden, 'personil' => $personil, 'bearc' => $bearc, 'coverage' => $coverage,
            'akt' => $akt, 'sorot' => $sorot, 'temuan' => $temuan] = $d;

        $cakupan = $this->cakupan($d['matriks'], $sampai->toDateString());
        $pjaBc = $this->pjaBc($pja, $dl);

        $perDl = [
            'akt' => $this->kelompok($akt, 'dl'),
            'sorot' => $this->kelompok($sorot, 'dl'),
            'temuan' => $this->kelompok($temuan, 'dl'),
            'insiden' => $this->kelompok($insiden, 'dl'),
        ];
        $hiraPerA = $this->kelompok(array_values($hira), 'a');
        $pasanganPerDl = array_column($d['pasangan'] ?? [], 'pasangan', 'dl');
        $coveragePerPja = $this->kelompok($coverage, 'pja');
        $bearcPerSid = $this->kelompok($bearc, 'sid');

        $berkas = [];
        foreach ($pjaBc as $id => $info) {
            $berkas[$id] = $this->berkasPja($info, $dl, $hira, $hiraPerA, $pasanganPerDl, $perDl, $personil, $bearcPerSid, $coveragePerPja[$id] ?? []);
        }
        $beranda = $this->beranda($d, $sampai, $cfg, $pjaBc, $berkas, $hira, $dl, $pasanganPerDl);
        // Rincian baris per status (modal kartu KPI) ditulis ke rincian.json terpisah, dimuat saat modal dibuka.
        $rincian = $beranda['_rincian'];
        unset($beranda['_rincian']);
        $statTemuan = array_map(fn ($info) => $this->statTemuan(array_map('strval', $info['dl']), $perDl['temuan'], $sampai), $pjaBc);
        $pjaRingkas = array_values(array_map(fn ($p) => [...$this->ringkasPja($p, $cakupan, $berkas[$p['id']]), 'tm' => $statTemuan[$p['id']]],
            array_filter($pjaBc, fn ($p) => ! DrmMaster::pjaDikecualikan((string) $p['nama'], $cfg))));
        $daftarPerusahaan = array_column($pjaRingkas, 'perusahaan');
        $perusahaan = $daftarPerusahaan === [] ? [] : array_values(array_unique(array_merge(...$daftarPerusahaan)));
        sort($perusahaan);

        return [
            'meta' => [
                'dibuat' => now()->toIso8601String(),
                'sampai' => $sampai->toDateString(),
                'jendela' => (int) $cfg['jendela_hari'],
                'stripHari' => (int) $cfg['strip_hari'],
                'stripMulai' => $sampai->subDays((int) $cfg['strip_hari'] - 1)->toDateString(),
                'ambangUlang' => (int) $cfg['ambang_berulang'],
                'kekerapan' => self::KEKERAPAN,
                'konsekuensi' => self::KONSEKUENSI,
                'level' => self::LEVEL,
                'sites' => $sites,
                // Daftar perusahaan (dari personil PJA, bukan nama PJA) untuk filter "Perusahaan".
                'perusahaan' => $perusahaan,
                'grup' => array_values(isset($d['master']) ? $d['master']->data['grup'] : array_unique(array_column($d['dl'], 'grp'))),
                'grupDl' => $this->jumlahDlPerGrup($dl),
                'proses' => $this->daftarProses($cfg),
                'pja' => $pjaRingkas,
                'kolomAkt' => self::KOLOM_AKT,
                'kolomBahaya' => self::KOLOM_BAHAYA,
                'beranda' => $beranda,
            ],
            'pja' => $berkas,
            'rincian' => $rincian,
            // Cakupan versi lama (matriks per SITE/GRUP/PROSES/PJA): tidak ditulis ke meta.json karena tidak dipakai tampilan.
            'cakupan' => $cakupan,
            'ekspor' => [
                'baris' => $this->barisEkspor($hira, $d['mapping'] ?? [], $d['statusBahaya'] ?? [], $sorot, $cfg),
                'dl' => array_values($dl),
                'pja' => array_map(fn ($p) => ['nama' => (string) $p['nama'], 'site' => (string) ($pjaBc[$p['id']]['site'] ?? '')], $pja),
            ],
        ];
    }

    // ------------------------------------------------------------ beranda

    /**
     * Isi blok `beranda` tiap berkas PJA dan kembalikan meta Beranda (minggu, hari, tabel antar PJA).
     *
     * @param  array<string, mixed>  $d
     * @param  array<string, mixed>  $cfg
     * @param  array<string, array<string, mixed>>  $pjaBc
     * @param  array<string, array<string, mixed>>  $berkas  diubah di tempat (ditambah kunci 'beranda')
     * @param  array<string, array<string, mixed>>  $hira
     * @param  array<string, array<string, mixed>>  $dl
     * @param  array<string, string>  $pasanganPerDl
     * @return array<string, mixed>
     */
    private function beranda(array $d, CarbonImmutable $sampai, array $cfg, array $pjaBc, array &$berkas, array $hira, array $dl, array $pasanganPerDl): array
    {
        // Pasangan (DL, bahaya) yang terkait insiden 12 bulan terakhir → kartu "Risiko laten".
        $insidenPasangan = [];
        foreach ($d['sorot'] ?? [] as $r) {
            if ((int) ($r['n_inc'] ?? 0) > 0) {
                $insidenPasangan[$r['dl'].'|'.$r['hid']] = (int) $r['n_inc'];
            }
        }
        $b = (new DrmBeranda($cfg, $sampai))->denganGrup($dl)->denganInsiden($insidenPasangan);
        $idx = $b->indeks($d['bkel'] ?? [], $d['bspe'] ?? []);
        $rcPerDl = $this->kelompok($d['brc'] ?? [], 'dl');
        $hidPerDl = array_map(fn (string $isi) => $isi === '' ? [] : array_map(fn ($p) => (string) strstr($p, ':', true), explode(',', $isi)), $pasanganPerDl);

        $mgmt = $kamusDl = [];
        foreach ($pjaBc as $id => $info) {
            $dlIds = array_map('strval', $info['dl']);
            $berkas[$id]['beranda'] = $b->berkas($dlIds, $hidPerDl, $hira, $dl, $idx, $rcPerDl);
            // Agregat per kelompok/grup/aktivitas/detail lokasi/matriks tidak disimpan per PJA: tab Overview, Group Lokasi,
            // dan Kelompok Aktivitas memakai ringkasan unik per site (ringkasUnik). Menyimpannya per PJA × 12 minggu
            // membuat meta.json 47 MB dan halaman tidak termuat (16 Nov 2026).
            // rincian = true: baris per status (dengan volume laporan) untuk modal kartu KPI tab Beranda PJA, disimpan di
            // berkas PJA (bukan meta.json). Angka ringkasan tidak berubah; opsi ini hanya menambah volume.
            $ringkas = $b->ringkasMgmt($dlIds, $hidPerDl, $hira, $berkas[$id]['beranda'], $berkas[$id]['insiden'], false, true);
            $berkas[$id]['beranda']['rincian'] = $ringkas['rincian']['u'];
            // Perusahaan personil PJA ini (BC + mitra anak) — dipakai untuk filter "Perusahaan" di Beranda PJA
            // (pemilih PJA); BUKAN lagi sumber kamusDl[4] (lihat catatan PIC di bawah).
            $pjaPerusahaan = $this->perusahaanDariPersonil($berkas[$id]['personil'] ?? []);
            foreach ($dlIds as $idDl) {
                // kamusDl[4] = PIC RESMI lokasi (drm_master_lokasi_pic, $dl[id]['pic']), bukan personil PJA lagi
                // (keputusan user 30 Nov 2026): union personil PJA bisa memasukkan BC/PJA lain yang sekadar
                // ikut mengawasi lokasi itu, padahal syarat minecont adalah PIC RESMI lokasinya, bukan siapa
                // yang kebetulan tergabung di PJA yang menaunginya.
                $kamusDl[$idDl] ??= [(string) ($dl[$idDl]['site'] ?? ''), (string) ($dl[$idDl]['lokasi'] ?? ''), (string) ($dl[$idDl]['detlok'] ?? ''), (string) ($dl[$idDl]['grp'] ?? ''), (array) ($dl[$idDl]['pic'] ?? [])];
            }
            // PJA dikecualikan (config pja_dikecualikan, mis. Inspektor): berkasnya tetap lengkap untuk Rapor PJA publik,
            // tetapi tidak masuk daftar PJA dashboard (Beranda PJA, Semua PJA, PJA mapping detail lokasi).
            if (DrmMaster::pjaDikecualikan((string) $info['nama'], $cfg)) {
                continue;
            }
            $mgmt[] = ['id' => (string) $id, 'nama' => $info['nama'], 'site' => $info['site'], 'ndl' => count($dlIds), 'dls' => $dlIds,
                'perusahaan' => $pjaPerusahaan,
                ...array_diff_key($ringkas, self::BERAT_PER_PJA + ['rincian' => 1])];
        }

        $rute = self::ruteSite($hira, $cfg);
        // Bukti SAP per perusahaan pelapor (DrmSql::evidensiPerusahaan, keputusan user 30 Nov 2026): dipakai
        // DrmBeranda::berkas() menyaring minggu yang punya laporan dari perusahaan aktif saja, supaya status
        // per-perusahaan tidak ikut menghitung laporan BC / subkon lain / minecont lain di lokasi yang sama.
        // footprintPerusahaan = lokasi tempat perusahaan itu sendiri pernah lapor — dipakai sebagai cakupan
        // lokasi untuk perusahaan yang TIDAK ada di PIC resmi (subkon: PIC sheet cuma mencatat minecont utama,
        // bukan tiap subkon), supaya subkon tetap dapat ringkasan sendiri dari lokasi tempat ia nyatanya lapor.
        [$evidensiPerusahaan, $footprintPerusahaan] = $this->evidensiPerusahaan($d['bperusahaan'] ?? []);

        // Daftar perusahaan dari union company tiap detail lokasi (kamusDl[id][4], PIC resmi) DITAMBAH
        // perusahaan yang hanya muncul lewat bukti laporan (subkon) — dipakai untuk memecah ringkasUnik()
        // per perusahaan (filter "Perusahaan" di tab Overview / Group Lokasi / Kelompok Aktivitas).
        $perusahaanSemua = $kamusDl === [] ? [] : array_values(array_unique(array_merge(...array_column($kamusDl, 4))));
        $perusahaanSemua = array_values(array_unique([...$perusahaanSemua, ...array_keys($footprintPerusahaan)]));
        sort($perusahaanSemua);
        // Status relevansi per perusahaan (keputusan user 2 Des 2026): dimuat sekali per sync, dipakai ringkasUnik()
        // untuk menyaring pecahan SATU perusahaan saja — lihat DrmStatusRelevansiPersetujuanService::pengecualianBaseline().
        $pengecualianRelevansi = $this->relevansi->pengecualianBaseline();
        [$ringkas, $rincian] = $this->ringkasUnik($b, $dl, $hidPerDl, $hira, $idx, $d['master'] ?? null, $rute, $kamusDl, $perusahaanSemua, $evidensiPerusahaan, $footprintPerusahaan, $pengecualianRelevansi);

        return [
            'minggu' => $b->minggu(),
            'ringkas' => $ringkas,
            '_rincian' => $rincian,
            'hari0' => $b->hari0(),
            'hari' => (int) $cfg['beranda']['hari'],
            'ambangUlang' => (int) $cfg['beranda']['ambang_berulang'],
            // Berulang = bahaya-risiko temuan juga root cause insiden (lokasi mana pun) dalam N hari sebelumnya.
            'berulangHari' => (int) ($cfg['beranda']['berulang_insiden_hari'] ?? 365),
            'umumMin' => (int) $cfg['beranda']['umum_min_kelompok'],
            'tekanan' => $cfg['beranda']['tekanan'],
            'lamaHari' => (int) $cfg['beranda']['lokasi_lama_hari'],
            'kolomMgmt' => DrmBeranda::KOLOM_MGMT,
            'mgmt' => $mgmt,
            // hid => site untuk baris yang site-nya ditentukan departemen HIRA (config site_per_departemen); dipakai modal SAP.
            'ruteSite' => (object) $rute,
            // dl => [site, lokasi, detail lokasi, grup lokasi] untuk tabel detail lokasi di tab Group Lokasi.
            'dl' => (object) $kamusDl,
            // id aktivitas HIRA => [nama aktivitas, kelompok aktivitas] untuk rincian baris kelompok.
            'akt' => (object) array_reduce($hira, function (array $c, array $h) {
                $c[(string) $h['a']] ??= [(string) ($h['an'] ?? ''), (string) ($h['proses'] ?? 'X')];

                return $c;
            }, []),
        ];
    }

    /**
     * Susun hasil mentah DrmSql::evidensiPerusahaan() jadi dua struktur siap pakai (keputusan user 30 Nov 2026):
     *   evidensi[dl][hid][perusahaan] => set minggu (wi) yang punya laporan dari perusahaan itu — dipakai
     *     DrmBeranda::berkas() menyaring bukti per perusahaan.
     *   footprint[perusahaan] => set dl id tempat perusahaan itu pernah lapor — dipakai sebagai cakupan lokasi
     *     untuk perusahaan yang tidak ada di PIC resmi (subkon).
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{0: array<string, array<string, array<string, array<int, bool>>>>, 1: array<string, array<string, bool>>}
     */
    private function evidensiPerusahaan(array $rows): array
    {
        $evidensi = $footprint = [];
        foreach ($rows as $r) {
            $p = trim((string) ($r['perusahaan'] ?? ''));
            if ($p === '') {
                continue;
            }
            $dl = (string) $r['dl'];
            $hid = (string) $r['hid'];
            $minggu = trim((string) ($r['minggu'] ?? ''));
            $evidensi[$dl][$hid][$p] = $minggu === '' ? [] : array_fill_keys(array_map('intval', explode(',', $minggu)), true);
            $footprint[$p][$dl] = true;
        }

        return [$evidensi, $footprint];
    }

    /**
     * Ringkasan baseline UNIK per cakupan (site × perusahaan, ALL mewakili "semua"): satu baris = kelompok
     * aktivitas × bahaya-risiko, dihitung sekali walau ada di banyak detail lokasi / dimiliki beberapa PJA
     * (tidak dipetakan ke PJA). Status baris digabung dari semua detail lokasi cakupan (terkontrol penuh bila
     * semuanya terkontrol). Bentuk datanya sama dengan ringkasan satu PJA (DrmBeranda::ringkasMgmt), sehingga
     * tampilan bisa dipakai ulang.
     *
     * Perusahaan = PIC RESMI detail lokasi (kamusDl[id][4], drm_master_lokasi_pic, lihat beranda()) DITAMBAH
     * perusahaan yang hanya terlihat lewat bukti laporan (footprintPerusahaan, subkon — lihat evidensiPerusahaan()
     * di beranda()): satu detail lokasi dengan ≥2 perusahaan pemilik tetap terhitung UTUH pada ringkasan tiap
     * perusahaan itu (union, bukan irisan). Status "teridentifikasi" per perusahaan (BUKAN sekadar lokasi masuk
     * atau tidak) disaring lebih lanjut oleh DrmBeranda::berkas() memakai evidensiPerusahaan (keputusan user
     * 30 Nov 2026): laporan BC / subkon lain / minecont lain di lokasi yang sama tidak ikut dihitung.
     *
     * PENTING (pelajaran 24 Nov 2026): percobaan pertama menyilangkan TIAP site × TIAP perusahaan membuat sync
     * produksi kehabisan memori (PHP fatal error, limit 2 GB, di DrmBeranda::tambah — dipanggil ribuan kali lewat
     * ringkasMgmt/berkas per kombinasi). Karena itu pecahan per perusahaan HANYA dihitung untuk cakupan 'ALL'
     * (gabungan semua site), BUKAN disilangkan dengan tiap site satu per satu — site tunggal tetap hanya
     * punya varian 'ALL' (semua perusahaan). Frontend yang butuh site tertentu + perusahaan tertentu sekaligus
     * jatuh balik ke ringkasan 'ALL' site untuk perusahaan itu (lihat ringkasAktif() di index.blade.php).
     * Struktur paling berat (`dlw`, per detail lokasi) hanya disimpan sekali di ALL|ALL — satu-satunya yang
     * dipakai tabel Group Lokasi, yang menyaring site/grup/perusahaan sendiri di JS dari M.beranda.dl. Struktur
     * granular lain (`akt`, `gka` — breakdown per aktivitas HIRA, bisa ratusan kunci) juga dibuang untuk tiap
     * kombinasi perusahaan (bukan hanya dlw), supaya kombinasi yang jumlahnya = jumlah perusahaan tetap murah;
     * drill-down "lihat aktivitas HIRA kelompok ini" sengaja kosong saat filter perusahaan aktif.
     * Kombinasi (site, perusahaan) yang detail lokasinya kosong tidak disimpan (hemat ukuran snapshot). Rincian
     * baris per status (dipakai modal kartu KPI, ditulis ke rincian.json) juga TIDAK dipecah per perusahaan —
     * tetap per site saja, karena barisnya sudah unik lintas detail lokasi (tidak ada atribusi perusahaan per
     * baris untuk disaring).
     *
     * @param  array<string, array<string, mixed>>  $dl
     * @param  array<string, list<string>>  $hidPerDl
     * @param  array<string, array<string, mixed>>  $hira
     * @param  array<string, mixed>  $idx
     * @param  array<string, array{0: string, 1: string, 2: string, 3: string, 4: list<string>}>  $kamusDl  id DL => [site, lokasi, detlok, grp, perusahaan[]]
     * @param  list<string>  $perusahaan
     * @param  array<string, array<string, array<string, array<int, bool>>>>  $evidensiPerusahaan  [dl][hid][perusahaan] => set minggu
     * @param  array<string, array<string, bool>>  $footprintPerusahaan  [perusahaan] => set dl id (cakupan lokasi perusahaan tanpa PIC resmi, mis. subkon)
     * @return array{0: array<string, array<string, array<string, mixed>>>, 1: array<string, mixed>}  [ringkasan[site][perusahaan], rincian baris per status]
     */
    private function ringkasUnik(DrmBeranda $b, array $dl, array $hidPerDl, array $hira, array $idx, ?DrmMaster $master = null, array $rute = [], array $kamusDl = [], array $perusahaan = [], array $evidensiPerusahaan = [], array $footprintPerusahaan = [], array $pengecualianRelevansi = ['aktivitas' => [], 'bahaya' => []]): array
    {
        $cakupan = ['ALL' => []];
        foreach ($dl as $id => $d) {
            $cakupan['ALL'][] = (string) $id;
            $cakupan[(string) $d['site']][] = (string) $id;
        }
        foreach (array_unique($rute) as $site) {
            $cakupan[$site] ??= [];
        }
        $buang = array_flip(['kgTot', 'u4', 'kelTot', 'kelGap', 'lama', 'insiden']);
        // Struktur granular (akt/gka) dibuang untuk tiap kombinasi perusahaan — lihat catatan "PENTING" di atas.
        $buangPerusahaan = $buang + ['dlw' => 1, 'akt' => 1, 'gka' => 1];
        $hasil = $lingkup = $hidDipakai = [];
        foreach ($cakupan as $kunci => $ids) {
            // Site per departemen: pasangan (DL, bahaya) per cakupan site disesuaikan (lihat pasanganSite).
            [$idsSite, $pasanganSite] = $kunci === 'ALL' || $rute === [] ? [$ids, $hidPerDl] : self::pasanganSite((string) $kunci, $dl, $hidPerDl, $rute);
            $hasil[$kunci] = [];
            // Pecahan per perusahaan hanya di cakupan 'ALL' (lihat catatan "PENTING" di atas fungsi ini) — site
            // tunggal lain hanya punya varian 'ALL' perusahaan, sama seperti sebelum fitur ini ada.
            $daftarP = $kunci === 'ALL' ? ['ALL' => null] + array_fill_keys($perusahaan, null) : ['ALL' => null];
            foreach ($daftarP as $p => $_) {
                if ($p === 'ALL') {
                    [$idsP, $pasanganP] = [$idsSite, $pasanganSite];
                } else {
                    // Lokasi milik perusahaan ini = PIC resmi (kamusDl[4]) ATAU lokasi tempat perusahaan ini
                    // nyatanya pernah lapor (footprintPerusahaan — jalan keluar untuk subkon, yang tidak
                    // tercatat di sheet PIC resmi karena sheet itu cuma mencatat minecont utama per lokasi).
                    $idsP = array_values(array_filter($idsSite, fn ($id) => in_array($p, $kamusDl[(string) $id][4] ?? [], true)
                        || isset($footprintPerusahaan[$p][(string) $id])));
                    if ($idsP === []) {
                        continue; // kombinasi tanpa detail lokasi tidak disimpan
                    }
                    $pasanganP = array_intersect_key($pasanganSite, array_flip($idsP));
                    if ($pengecualianRelevansi['aktivitas'] !== [] || $pengecualianRelevansi['bahaya'] !== []) {
                        $pasanganP = $this->saringPengecualianRelevansi($pasanganP, $idsP, $dl, $hira, (string) $p, $pengecualianRelevansi);
                    }
                }
                $ambilRincian = $p === 'ALL'; // lihat catatan di atas: rincian/lingkup tidak dipecah per perusahaan
                $berkas = $b->berkas($idsP, $pasanganP, $hira, $dl, $idx, [], $p === 'ALL' ? null : (string) $p, $evidensiPerusahaan);
                $r = $b->ringkasMgmt($idsP, $pasanganP, $hira, $berkas, [], true, $ambilRincian);
                unset($berkas);
                if ($ambilRincian) {
                    $lingkup[$kunci] = $r['rincian'];
                    foreach ($r['rincian']['u'] as $baris) {
                        $hidDipakai[$baris[1]] = true;
                    }
                }
                unset($r['rincian']);
                $ada = [];
                foreach ($idsP as $idDl) {
                    foreach ($pasanganP[$idDl] ?? [] as $hid) {
                        $ada[$hid] = true;
                    }
                }
                $buangIni = $kunci === 'ALL' && $p === 'ALL' ? $buang : ($p === 'ALL' ? $buang + ['dlw' => 1] : $buangPerusahaan);
                $hasil[$kunci][$p] = [
                    ...array_diff_key($r, $buangIni),
                    'ndl' => count($idsP),
                    // Baris master HIRA yang punya detail lokasi di cakupan ini (sebelum bahaya umum dikeluarkan).
                    'nBarisDl' => count($ada),
                ];
                unset($r);
            }
        }
        $hasil['ALL']['ALL']['nBarisMaster'] = count($hira);
        // Kategori ringkasan unik memakai pita cakupan detail lokasi (lihat DrmBeranda::nilai).
        $hasil['ALL']['ALL']['pita'] = [DrmBeranda::PITA_ATAS, DrmBeranda::PITA_BAWAH];

        // Teks baris HIRA yang muncul di rincian: hid => [aktivitas, sub aktivitas, bahaya, potensi, risiko residual,
        //   jumlah label OBS (M11), OAK (M12), Hazard (M09) di master yang menandai baris ini]. Jumlah label = MAPPING,
        //   tidak bergantung pada ada / tidaknya laporan (kolom Item Sumber di modal Baseline), sel matriks 5x5 risiko awal &
        //   residual (kekerapan × 5 + konsekuensi, -1 bila tidak dikenal) untuk daftar bahaya per sel matriks, ID aktivitas master,
        //   lalu (ditambahkan setelahnya, jangan sisipkan di tengah — index 0-10 sudah dipakai tetap di JS) kekerapan/konsekuensi
        //   teks risiko awal & residual dan pengendalian yang ada (HIRA), untuk tabel detail bahaya-risiko di modal kartu KPI,
        //   lalu (index 16-18, ditambahkan 3 Des 2026) teks mentah label master item_sumber_observasi/oak/ketidaksesuaian
        //   (drm_master_baris) untuk kolom "Item Sumber ... (label master)" di modal yang sama — beda dari index 5-7 yang
        //   cuma JUMLAH label, ini TEKS labelnya sendiri (bisa berisi banyak baris, dipisah newline)].
        $nLabel = $this->jumlahLabelPerBaris($master);
        $teks = [];
        foreach (array_keys($hidDipakai) as $hid) {
            $h = $hira[$hid] ?? [];
            $teks[$hid] = [(string) ($h['an'] ?? ''), (string) ($h['sn'] ?? ''), (string) ($h['bn'] ?? ''), (string) ($h['p'] ?? ''), (string) ($h['n2'] ?? ''),
                $nLabel['obs'][$hid] ?? 0, $nLabel['oak'][$hid] ?? 0, $nLabel['ket'][$hid] ?? 0,
                DrmBeranda::sel((string) ($h['k1'] ?? ''), (string) ($h['c1'] ?? '')) ?? -1, DrmBeranda::sel((string) ($h['k2'] ?? ''), (string) ($h['c2'] ?? '')) ?? -1,
                // ID aktivitas master: pencocokan baris ke aktivitas di tabel Kelompok Aktivitas (teks aktivitas HIRA bisa beda antar dokumen).
                (string) ($h['a'] ?? ''),
                (string) ($h['k1'] ?? ''), (string) ($h['c1'] ?? ''), (string) ($h['k2'] ?? ''), (string) ($h['c2'] ?? ''), (string) ($h['kt'] ?? ''),
                (string) ($h['iso'] ?? ''), (string) ($h['iok'] ?? ''), (string) ($h['iket'] ?? '')];
        }

        // Dikirim apa adanya ke rincian.json supaya JS modal kartu KPI (Overview/Per Group Lokasi/Per Kelompok
        // Aktivitas) bisa ikut menyaring daftar barisnya per perusahaan terpilih, sama seperti angka kartu di
        // atas — lihat DrmStatusRelevansiPersetujuanService::pengecualianRincian().
        return [$hasil, ['minggu' => $b->minggu(), 'teks' => (object) $teks, 'lingkup' => $lingkup, 'relevansi' => $this->relevansi->pengecualianRincian()]];
    }

    /**
     * Buang pasangan (DL, hid) yang sudah ditandai TIDAK RELEVAN oleh perusahaan $perusahaan sendiri lewat
     * /peta-risiko-pja/master/relevansi (status aktivitas/bahaya-risiko, atau jadwal hari ini) — lihat
     * DrmStatusRelevansiPersetujuanService::pengecualianBaseline(). Hanya dipanggil untuk pecahan SATU
     * perusahaan (p !== 'ALL'); gabungan "Semua perusahaan" sengaja tidak disaring di sini (bahaya/aktivitas
     * yang sama bisa saja tetap relevan buat perusahaan lain di lokasi yang sama).
     *
     * @param  array<string, list<string>>  $pasanganP  DL id => list hid
     * @param  list<string>  $idsP
     * @param  array<string, array<string, mixed>>  $dl
     * @param  array<string, array<string, mixed>>  $hira
     * @param  array{aktivitas: array<int, true>, bahaya: array<string, true>}  $pengecualian
     * @return array<string, list<string>>
     */
    private function saringPengecualianRelevansi(array $pasanganP, array $idsP, array $dl, array $hira, string $perusahaan, array $pengecualian): array
    {
        $pNorm = DrmMaster::norm($perusahaan);
        $hasil = [];
        foreach ($idsP as $idDl) {
            $siteNorm = DrmMaster::norm((string) ($dl[$idDl]['site'] ?? ''));
            $hasil[$idDl] = array_values(array_filter($pasanganP[$idDl] ?? [], function (string $hid) use ($hira, $siteNorm, $pNorm, $pengecualian): bool {
                if (isset($pengecualian['bahaya'][$hid.'|'.$siteNorm.'|'.$pNorm])) {
                    return false;
                }
                $aktivitas = (string) ($hira[$hid]['an'] ?? '');
                $kunciAktivitas = crc32($siteNorm.'|'.$pNorm.'|'.DrmMaster::norm($aktivitas));

                return ! isset($pengecualian['aktivitas'][$kunciAktivitas]);
            }));
        }

        return $hasil;
    }

    /**
     * Rute site per departemen (config site_per_departemen): hid → SITE untuk baris yang departemen HIRA-nya terdaftar.
     *
     * @param  array<string, array<string, mixed>>  $hira
     * @return array<string, string>
     */
    public static function ruteSite(array $hira, array $cfg): array
    {
        $peta = [];
        foreach ((array) ($cfg['site_per_departemen'] ?? []) as $site => $daftar) {
            foreach ((array) $daftar as $dept) {
                $peta[mb_strtolower(trim((string) $dept))] = strtoupper(trim((string) $site));
            }
        }
        $rute = [];
        foreach ($peta === [] ? [] : $hira as $hid => $h) {
            $site = $peta[mb_strtolower(trim((string) ($h['dept'] ?? '')))] ?? null;
            if ($site !== null) {
                $rute[(string) $hid] = $site;
            }
        }

        return $rute;
    }

    /**
     * Pasangan (DL → bahaya) untuk cakupan satu site dengan rute departemen: bahaya yang dirutekan ke site lain
     * dikeluarkan dari DL site ini; bahaya yang dirutekan ke site ini ikut dari DL mana pun tempatnya berada (status
     * tetap dinilai dari laporan di DL itu). Bahaya tanpa rute tetap mengikuti site DL-nya.
     *
     * @param  array<string, array<string, mixed>>  $dl
     * @param  array<string, list<string>>  $hidPerDl
     * @param  array<string, string>  $rute
     * @return array{0: list<string>, 1: array<string, list<string>>}  [DL cakupan, pasangan]
     */
    public static function pasanganSite(string $site, array $dl, array $hidPerDl, array $rute): array
    {
        $ids = $pasangan = [];
        foreach ($dl as $id => $d) {
            $id = (string) $id;
            $diSite = strtoupper((string) $d['site']) === strtoupper($site);
            $sisa = array_values(array_filter($hidPerDl[$id] ?? [], fn ($h) => isset($rute[(string) $h]) ? $rute[(string) $h] === strtoupper($site) : $diSite));
            if ($diSite || $sisa !== []) {
                $ids[] = $id;
                $pasangan[$id] = $sisa;
            }
        }

        return [$ids, $pasangan];
    }

    // ------------------------------------------------------------ cakupan

    /**
     * @param  list<array<string, mixed>>  $rows  baris matriksCakupan
     * @return array<string, array<string, mixed>>  kunci "SITE|LMO", "GRUP|Disposal|ALL", "PJA|123"
     */
    private function cakupan(array $rows, string $akhir): array
    {
        $hasil = [];
        foreach ($rows as $r) {
            $kunci = $r['jenis'].'|'.$r['kunci'];
            $hasil[$kunci] ??= ['tren' => [], 'kpi' => $this->kpiKosong(), 'mAwal' => $this->matriksKosong(), 'mFinal' => $this->matriksKosong()];
            $n = (int) $r['n'];
            $minggu = (string) $r['minggu'];

            $tren = $hasil[$kunci]['tren'][$minggu] ?? ['total' => 0, 'K' => 0, 'G' => 0, 'T' => 0, 'X' => 0, 'sig' => 0];
            $tren['total'] += $n;
            $tren[$r['status']] = ($tren[$r['status']] ?? 0) + $n;
            $tren['sig'] += $r['nf'] === 'Significant' ? $n : 0;
            $hasil[$kunci]['tren'][$minggu] = $tren;

            if ($minggu !== $akhir) {
                continue;
            }
            $kpi = &$hasil[$kunci]['kpi'];
            $kpi['total'] += $n;
            $kpi[$r['status']] += $n;
            $kpi['awal'][$r['n1']] = ($kpi['awal'][$r['n1']] ?? 0) + $n;
            $kpi['final'][$r['nf']] = ($kpi['final'][$r['nf']] ?? 0) + $n;
            if ($r['status'] === DrmSql::STATUS_TERKONTROL && $this->level($r['nf']) < $this->level($r['n1'])) {
                $kpi['turun'] += $n;
            }
            $kpi['laten'] += (int) ($r['laten'] ?? 0) === 1 ? $n : 0;
            unset($kpi);
            $this->isiSel($hasil[$kunci]['mAwal'], $r['k1'], $r['c1'], $n);
            $this->isiSel($hasil[$kunci]['mFinal'], $r['kf'], $r['cf'], $n);
        }

        foreach ($hasil as &$c) {
            ksort($c['tren']);
        }

        return $hasil;
    }

    /**
     * Satu baris per bahaya-risiko HIRA untuk Excel mapping. Status gabungan = terburuk antar
     * detail lokasi baseline (G > K > T > X), sama dengan cakupan SITE|ALL di dashboard.
     *
     * @param  array<string, array<string, mixed>>  $hira
     * @param  list<array<string, mixed>>  $mapping
     * @param  list<array<string, mixed>>  $statusBahaya  per site, dijumlahkan di sini
     * @param  list<array<string, mixed>>  $sorot
     * @param  array<string, mixed>  $cfg
     * @return list<array<string, mixed>>
     */
    private function barisEkspor(array $hira, array $mapping, array $statusBahaya, array $sorot, array $cfg): array
    {
        $map = $this->indeks($mapping, 'hid');
        $st = [];
        foreach ($statusBahaya as $r) {
            $a = &$st[(string) $r['hid']];
            foreach (['dl_n', 'g', 'k', 't', 'x', 'dl_open', 'dl_ulang', 'dl_stop', 'temuan_open', 'temuan_jendela'] as $kol) {
                $a[$kol] = ($a[$kol] ?? 0) + (int) $r[$kol];
            }
            $terakhir = $r['terakhir'] === '1970-01-01' ? '' : (string) $r['terakhir'];
            $a['terakhir'] = max($a['terakhir'] ?? '', $terakhir);
            unset($a);
        }
        $inc = [];
        foreach ($sorot as $r) {
            if ((int) $r['n_inc'] > 0) {
                $i = &$inc[(string) $r['hid']];
                $i['dl'] = ($i['dl'] ?? 0) + 1;
                $i['n'] = ($i['n'] ?? 0) + (int) $r['n_inc'];
                $i['tgl'] = max($i['tgl'] ?? '', (string) $r['tgl_inc']);
                unset($i);
            }
        }
        $namaProses = array_map(fn ($p) => $p[0], $cfg['proses_bisnis']) + ['X' => 'Belum terpetakan'];

        $hasil = [];
        foreach ($hira as $hid => $h) {
            $s = $st[$hid] ?? [];
            // Baseline HIRA: semua bahaya yang masuk detail lokasi. X = di baseline tetapi tidak punya
            // pasangan SAP (Master A/B/D) sehingga selalu tanpa laporan; '-' = tidak ada detail lokasi.
            $status = match (true) {
                ($s['dl_n'] ?? 0) === 0 => '-',
                ($s['g'] ?? 0) > 0 => DrmSql::STATUS_GAP,
                ($s['k'] ?? 0) > 0 => DrmSql::STATUS_TERKONTROL,
                ($s['t'] ?? 0) > 0 => DrmSql::STATUS_TIDAK,
                default => DrmSql::STATUS_TIDAK_TERPETAKAN,
            };
            $m = $map[$hid] ?? [];
            $i = $inc[$hid] ?? [];
            $hasil[] = [
                'hid' => (string) $hid, 'aktivitas' => $h['an'], 'sub' => $h['sn'], 'bahaya' => $h['bn'], 'potensi' => $h['p'],
                'sites' => implode(', ', (array) $h['sites']), 'grup' => implode(', ', (array) $h['grp']),
                'proses' => $namaProses[$h['proses'] ?? 'X'] ?? (string) ($h['proses'] ?? ''), 'faktor' => $h['faktor'],
                'n1' => $h['n1'], 'k1' => $h['k1'], 'c1' => $h['c1'], 'n2' => $h['n2'], 'k2' => $h['k2'], 'c2' => $h['c2'],
                'kontrol' => $h['kt'], 'status' => $status,
                'final' => $status === DrmSql::STATUS_TERKONTROL ? $h['n2'] : (in_array($status, ['G', 'T', 'X'], true) ? $h['n1'] : ''),
                'dl_n' => $s['dl_n'] ?? 0, 'dl_k' => $s['k'] ?? 0, 'dl_g' => $s['g'] ?? 0, 'dl_t' => $s['t'] ?? 0, 'dl_x' => $s['x'] ?? 0,
                'dl_open' => $s['dl_open'] ?? 0, 'dl_ulang' => $s['dl_ulang'] ?? 0, 'dl_stop' => $s['dl_stop'] ?? 0,
                'temuan_open' => $s['temuan_open'] ?? 0, 'temuan_jendela' => $s['temuan_jendela'] ?? 0, 'terakhir' => $s['terakhir'] ?? '',
                'n_a' => (int) ($m['n_a'] ?? 0), 'label_a' => implode(' | ', (array) ($m['label_a'] ?? [])),
                'n_b' => (int) ($m['n_b'] ?? 0), 'teks_b' => implode(' | ', (array) ($m['teks_b'] ?? [])),
                'n_d' => (int) ($m['n_d'] ?? 0), 'butir_d' => implode(' | ', (array) ($m['butir_d'] ?? [])),
                'inc_dl' => $i['dl'] ?? 0, 'inc_n' => $i['n'] ?? 0, 'inc_tgl' => $i['tgl'] ?? '',
                'laten' => ($i['dl'] ?? 0) > 0 && $status === DrmSql::STATUS_TIDAK,
            ];
        }
        usort($hasil, fn ($a, $b) => [$a['aktivitas'], $a['sub'], $a['bahaya']] <=> [$b['aktivitas'], $b['sub'], $b['bahaya']]);

        return $hasil;
    }

    /** @return array<string, mixed> */
    private function kpiKosong(): array
    {
        return ['total' => 0, 'K' => 0, 'G' => 0, 'T' => 0, 'X' => 0, 'turun' => 0, 'laten' => 0, 'awal' => [], 'final' => []];
    }

    /** @return list<list<int>> */
    private function matriksKosong(): array
    {
        return array_fill(0, 5, array_fill(0, 5, 0));
    }

    /** @param list<list<int>> $m */
    private function isiSel(array &$m, string $kekerapan, string $konsekuensi, int $n): void
    {
        $i = array_search($kekerapan, self::KEKERAPAN, true);
        $j = array_search($konsekuensi, self::KONSEKUENSI, true);
        if ($i !== false && $j !== false) {
            $m[$i][$j] += $n;
        }
    }

    private function level(string $nilai): int
    {
        $i = array_search($nilai, self::LEVEL, true);

        return $i === false ? -1 : $i;
    }

    /**
     * @param  array<string, array<string, mixed>>  $dl
     * @return array<string, array<string, int>>  [site|ALL][grup] => jumlah detail lokasi aktif
     */
    private function jumlahDlPerGrup(array $dl): array
    {
        $hasil = [];
        foreach ($dl as $d) {
            foreach (['ALL', $d['site']] as $s) {
                $hasil[$s][$d['grp']] = ($hasil[$s][$d['grp']] ?? 0) + 1;
            }
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $cfg
     * @return list<array{kode: string, nama: string, jenis: string}>
     */
    private function daftarProses(array $cfg): array
    {
        $hasil = [];
        foreach ($cfg['proses_bisnis'] as $kode => [$nama, $jenis]) {
            $hasil[] = ['kode' => (string) $kode, 'nama' => $nama, 'jenis' => $jenis];
        }
        $hasil[] = ['kode' => 'X', 'nama' => 'Belum terpetakan', 'jenis' => 'pendukung'];

        return $hasil;
    }

    // ---------------------------------------------------------------- PJA

    /**
     * PJA BC aktif yang punya detail lokasi, beserta anak Mitra-nya.
     *
     * @param  array<string, array<string, mixed>>  $pja
     * @param  array<string, array<string, mixed>>  $dl
     * @return array<string, array<string, mixed>>
     */
    private function pjaBc(array $pja, array $dl): array
    {
        $dlPerPja = [];
        foreach ($dl as $id => $d) {
            foreach ($d['pja'] as $p) {
                $dlPerPja[$p][] = (string) $id;
            }
        }
        $anak = [];
        foreach ($pja as $p) {
            if ($p['parent'] !== '0') {
                $anak[$p['parent']][] = $p['id'];
            }
        }

        $hasil = [];
        foreach ($pja as $id => $p) {
            if (empty($dlPerPja[$id])) {
                continue;
            }
            $sites = array_count_values(array_map(fn ($x) => $dl[$x]['site'], $dlPerPja[$id]));
            arsort($sites);
            $hasil[$id] = [
                'id' => $id,
                'nama' => $p['nama'],
                'tipe' => $p['tipe'],
                'site' => (string) array_key_first($sites),
                'dl' => $dlPerPja[$id],
                'mitra' => array_values(array_map(fn ($a) => ['id' => $a, 'nama' => $pja[$a]['nama']], $anak[$id] ?? [])),
            ];
        }
        uasort($hasil, fn ($a, $b) => [$a['site'], $a['nama']] <=> [$b['site'], $b['nama']]);

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $info
     * @param  array<string, array<string, mixed>>  $dl
     * @param  array<string, array<string, mixed>>  $hira
     * @param  array<string, list<array<string, mixed>>>  $hiraPerA
     * @param  array<string, string>  $pasanganPerDl  dl => "hid:status,hid:status,…"
     * @param  array<string, array<string, list<array<string, mixed>>>>  $perDl
     * @param  list<array<string, mixed>>  $personil
     * @param  array<string, list<array<string, mixed>>>  $bearcPerSid
     * @param  list<array<string, mixed>>  $coverage
     * @return array<string, mixed>
     */
    private function berkasPja(array $info, array $dl, array $hira, array $hiraPerA, array $pasanganPerDl, array $perDl, array $personil, array $bearcPerSid, array $coverage): array
    {
        $ambilDl = fn (string $jenis): array => array_merge(...array_map(fn ($id) => $perDl[$jenis][$id] ?? [], $info['dl']));
        $baris = $ambilDl('akt');
        $temuan = $ambilDl('temuan');
        usort($temuan, fn ($a, $b) => strcmp($b['tanggal'], $a['tanggal']));

        // Bahaya = HANYA pasangan baseline di detail lokasi PJA ini (bukan semua bahaya HIRA dengan nama
        // aktivitas yang sama di seluruh perusahaan). Snapshot lama tanpa data pasangan → cara lama.
        $pasangan = array_filter(array_intersect_key($pasanganPerDl, array_flip($info['dl'])), fn ($v) => $v !== '');
        if ($pasanganPerDl !== []) {
            $hids = [];
            foreach ($pasangan as $isi) {
                foreach (explode(',', $isi) as $p) {
                    $hids[strstr($p, ':', true)] = true;
                }
            }
            $sumber = array_values(array_intersect_key($hira, $hids));
        } else {
            $sumber = array_merge(...array_map(fn ($a) => $hiraPerA[$a] ?? [], array_unique(array_map(fn ($r) => $r['a'], $baris))));
        }
        $bahaya = array_map(fn ($h) => [$h['hid'], $h['a'], $h['an'], $h['sn'], $h['bn'], $h['p'], $h['n1'], $h['k1'], $h['c1'], $h['n2'], $h['k2'], $h['c2'], $h['kt'], $h['faktor'], $h['proses'] ?? 'X',
            $h['iso'] ?? '', $h['iok'] ?? '', $h['iket'] ?? ''], $sumber);

        // Personil = penugasan m_pja_emp pada PJA BC ini + PJA Mitra anaknya (dicocokkan lewat ID, bukan nama).
        $idPja = array_flip([(string) $info['id'], ...array_map('strval', array_column($info['mitra'], 'id'))]);
        $orang = [];
        foreach ($personil as $p) {
            if (isset($idPja[(string) $p['pja_id']])) {
                $orang[] = [...$p, 'bc' => (string) $p['pja_id'] === (string) $info['id']];
            }
        }
        $bearc = array_merge(...array_map(fn ($sid) => $bearcPerSid[$sid] ?? [], array_unique(array_column($orang, 'sid'))));
        $insiden = $ambilDl('insiden');
        usort($insiden, fn ($a, $b) => strcmp($b['tanggal'], $a['tanggal']));

        return [
            'info' => [...$info, 'dl' => null],
            'lokasi' => array_map(fn ($id) => [
                'dl' => $id, 'lokasi' => $dl[$id]['lokasi'], 'detlok' => $dl[$id]['detlok'], 'grp' => $dl[$id]['grp'], 'site' => $dl[$id]['site'],
                'pic' => $dl[$id]['pic'] ?? [],
            ], $info['dl']),
            'akt' => array_map(fn ($r) => [
                (string) $r['dl'], $r['a'], (int) $r['bahaya'], (int) $r['k'], (int) $r['g'], (int) $r['t'], (int) $r['x'],
                (int) $r['gap_open'], (int) $r['gap_ulang'], (int) $r['gap_stop'], (int) $r['sig'], (int) $r['high'],
                $r['terakhir'] === '1970-01-01' ? '' : (string) $r['terakhir'], (string) ($r['strip'] ?? ''), (int) $r['via_bukti'], (string) ($r['proses'] ?? 'X'),
            ], $baris),
            'namaAkt' => $this->namaAktivitas($baris),
            'bahaya' => $bahaya,
            'pasangan' => (object) $pasangan,
            'sorot' => $ambilDl('sorot'),
            'temuan' => array_slice($temuan, 0, self::TEMUAN_MAKS_PER_PJA),
            'temuanTotal' => count($temuan),
            'insiden' => $insiden,
            'personil' => $orang,
            'bearc' => $bearc,
            'coverage' => $coverage,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, list<array<string, mixed>>>
     */
    private function kelompok(array $rows, string $kunci): array
    {
        $hasil = [];
        foreach ($rows as $r) {
            $hasil[(string) $r[$kunci]][] = $r;
        }

        return $hasil;
    }

    /**
     * @param  list<array<string, mixed>>  $baris
     * @return array<string, string>  a (huruf kecil) => nama aktivitas tampilan
     */
    private function namaAktivitas(array $baris): array
    {
        $hasil = [];
        foreach ($baris as $r) {
            $hasil[$r['a']] ??= (string) $r['aktivitas'];
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $p
     * @param  array<string, array<string, mixed>>  $cakupan
     * @param  array<string, mixed>  $berkas
     * @return array<string, mixed>
     */
    private function ringkasPja(array $p, array $cakupan, array $berkas): array
    {
        $kpi = $cakupan['PJA|'.$p['id']]['kpi'] ?? $this->kpiKosong();
        $setahun = now()->subYear()->toDateString();

        return [
            'id' => $p['id'],
            'nama' => $p['nama'],
            'site' => $p['site'],
            'mitra' => count($p['mitra']),
            'dl' => count($p['dl']),
            'aktivitas' => count($berkas['namaAkt']),
            'kpi' => array_diff_key($kpi, ['awal' => 1, 'final' => 1]),
            'sig' => (int) ($kpi['final']['Significant'] ?? 0),
            'temuan' => $berkas['temuanTotal'],
            'insiden' => count(array_filter($berkas['insiden'], fn ($i) => $i['tanggal'] >= $setahun)),
            'personil' => count($berkas['personil']),
            // Perusahaan personil (BC + mitra anak), untuk filter "Perusahaan" di tab Semua PJA / Beranda PJA
            // (dihitung dari data personil, BUKAN nama PJA Mitra Kerja — nama itu tidak konsisten memuat
            // nama perusahaan, mis. "mitra 1", "SUPERIOR MTL").
            'perusahaan' => $this->perusahaanDariPersonil($berkas['personil']),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $personil
     * @return list<string>
     */
    private function perusahaanDariPersonil(array $personil): array
    {
        $out = [];
        foreach ($personil as $p) {
            $nama = trim((string) ($p['perusahaan'] ?? ''));
            if ($nama !== '' && ! in_array($nama, $out, true)) {
                $out[] = $nama;
            }
        }
        sort($out);

        return $out;
    }

    /**
     * Temuan Hazard/Inspeksi open di detail lokasi PJA untuk tab Per PJA:
     * [open, lewat tanggal janji, open > 30 hari, eskalasi level ≥ 3].
     *
     * @param  list<string>  $dlIds
     * @param  array<string, list<array<string, mixed>>>  $temuanPerDl
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    private function statTemuan(array $dlIds, array $temuanPerDl, CarbonImmutable $sampai): array
    {
        $hari = $sampai->toDateString();
        $batas30 = $sampai->subDays(self::TEMUAN_LAMA_HARI)->toDateString();
        $s = [0, 0, 0, 0];
        foreach ($dlIds as $d) {
            foreach ($temuanPerDl[$d] ?? [] as $t) {
                $janji = (string) ($t['janji'] ?? '');
                $s[0]++;
                $s[1] += (int) ($janji !== '' && $janji !== '1970-01-01' && $janji < $hari);
                $s[2] += (int) ((string) ($t['tanggal'] ?? $hari) < $batas30);
                $s[3] += (int) (preg_match('/ESKALASI\s*(\d)/i', (string) ($t['status'] ?? ''), $m) === 1 && (int) $m[1] >= 3);
            }
        }

        return $s;
    }

    // ------------------------------------------------------------- utilitas

    /**
     * Nama aktivitas / sub / bahaya baris HIRA diambil dari master M01 (query hanya membawa id dan
     * atribut risiko dari mv_hira_master), supaya teks sama persis dengan workbook.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    /**
     * Jumlah label master per baris: OBS (M11) / OAK (M12 + kurasi aktivitas OAK) / Hazard (M09), sama dengan sync.
     *
     * @return array{obs: array<int, int>, oak: array<int, int>, ket: array<int, int>}
     */
    private function jumlahLabelPerBaris(?DrmMaster $master): array
    {
        $hasil = ['obs' => [], 'oak' => [], 'ket' => []];
        if ($master === null) {
            return $hasil;
        }
        foreach (['obs', 'oak'] as $jenis) {
            foreach ($master->labelTeksAktivitas($jenis) as $t) {
                foreach ($t['ri'] as $r) {
                    $hasil[$jenis][$r] = ($hasil[$jenis][$r] ?? 0) + 1;
                }
            }
        }
        foreach ($master->labelHazard($master->cfgEfektif((array) config('peta_risiko_drm'))) as $l) {
            foreach ($l['ri'] as $r) {
                $hasil['ket'][(int) $r] = ($hasil['ket'][(int) $r] ?? 0) + 1;
            }
        }
        // OAK juga lewat kurasi aktivitas OAK → aktivitas HIRA (satu entri per aktivitas OAK).
        foreach ($master->labelOakAktivitas($master->cfgEfektif((array) config('peta_risiko_drm'))) as $t) {
            foreach ($t['ri'] as $r) {
                $hasil['oak'][$r] = ($hasil['oak'][$r] ?? 0) + 1;
            }
        }

        return $hasil;
    }

    private function teksMaster(array $rows, DrmMaster $master): array
    {
        $baris = $master->barisPerRi();

        return array_map(function (array $r) use ($baris): array {
            $b = $baris[(int) $r['hid']] ?? null;
            if ($b === null) {
                return $r;
            }

            return [...$r, 'an' => $b['aktivitas'], 'sn' => $b['sub'], 'bn' => $b['bahaya'], 'n1' => $b['kb'] !== '' ? $b['kb'] : $r['n1'],
                'iso' => $b['item_sumber_observasi'] ?? '', 'iok' => $b['item_sumber_oak'] ?? '', 'iket' => $b['item_sumber_ketidaksesuaian'] ?? ''];
        }, $rows);
    }

    /** @return list<array<string, mixed>> */
    private function ambil(string $label, string $sql): array
    {
        $mulai = microtime(true);
        $rows = $this->ch->select($sql, (int) config('peta_risiko_drm.timeout_detik', 900));
        ($this->log)(sprintf('%-45s %7s baris  %5.1f dtk', $label, number_format(count($rows), 0, ',', '.'), microtime(true) - $mulai));

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, array<string, mixed>>
     */
    private function indeks(array $rows, string $kunci): array
    {
        $hasil = [];
        foreach ($rows as $r) {
            $hasil[(string) $r[$kunci]] = $r;
        }

        return $hasil;
    }
}
