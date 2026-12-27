<?php

declare(strict_types=1);

namespace App\Services\Ohs360;

use App\Services\OhsScoreCard\ScoreCardParameterRegistry;

/**
 * Data CONTOH untuk halaman OHS 360. Tidak satu pun angkanya nyata.
 *
 * Angkanya dibangkitkan dari hash, jadi selalu sama setiap halaman dibuka.
 * Bentuk keluarannya sengaja dibuat seperti yang nanti dikirim tabel ringkas,
 * supaya mengganti kelas ini tidak mengubah tampilan.
 */
final class Ohs360DataContoh
{
    public const JUMLAH_PERIODE = 8;

    /** Minggu ISO-nya bukan yang dipakai; ini minggu OHS (Minggu-Sabtu, WITA). */
    private const MINGGU_AWAL = ['nomor' => 45, 'tanggal' => '2026-11-01'];

    private const BULAN = ['Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /** Nilai tengah dan sebaran indikator yang tidak punya ambang. */
    private const DASAR = [
        'hadir_roster' => [82, 4], 'cov_mingguan' => [100.7, 0.9], 'sap_pengawas' => [31, 5], 'gr_pspp' => [0.35, 0.6], 'blindspot' => [2.2, 2.4],
        'tbc_valid' => [79, 6], 'fatigue' => [-0.4, 5.2], 'okk_l1' => [98, 2], 'okk_l2' => [95, 4], 'oak_bc' => [33, 9],
        'unit_kritikal' => [1.6, 1.4], 'subkon_diam' => [2.2, 1.7], 'mini_ca' => [74, 18], 'fu_mcu' => [41, 14],
        'lead_ftw' => [1.3, 0.6], 'lapor_10' => [80, 11], 'travel_10' => [88, 8], 'tindakan_selesai' => [76, 11],
        'banned' => [13, 6], 'banned_ulang' => [4.2, 2.6],
        'sc_coverage_area_kritis_pengawas_suptend_up' => [6.4, 1.6],
        'sc_laporan_perizinan_usaha_jasa' => [9, 6], 'sc_blindspot_tbc_dengan_pic_subcontractor' => [11, 5],
        'sc_pemenuhan_regulasi' => [91, 5],
        // Punya target, tetapi sebaran bawaannya tidak masuk akal untuk indikator ini.
        'lead_lpi' => [15, 5], 'roster_sod' => [55, 9], 'roster_mitra' => [82, 8], 'bewell' => [47, 11],
        'pvt_ikut' => [46, 12], 'pvt_lulus' => [95, 2.4], 'target_sap' => [90.5, 4], 'ric_ho' => [88, 7], 'personel_er' => [98.8, 1.8],
    ];

    /** Tugas yang menyangkut orang atau unit pada shift berjalan. */
    private const TUGAS_ORANG = [
        ['jenis' => 'fatigue', 'indikator' => 'fatigue', 'dept' => 'SOD', 'batas' => 2, 'masalah' => 'True alert fatigue belum ditindak', 'saran' => 'Istirahatkan operator, lalu isi hasil verifikasi L2.', 'alur' => 'Post event DMS'],
        ['jenis' => 'banned', 'indikator' => 'banned', 'dept' => 'HSPA', 'batas' => 1, 'masalah' => 'Berstatus banned, tetapi tap masuk', 'saran' => 'Tahan aktivitas pengawasan sampai treatment disetujui.', 'alur' => 'Treatment banned'],
        ['jenis' => 'pengawas', 'indikator' => 'sap_pengawas', 'dept' => 'SOD', 'batas' => 6, 'masalah' => 'Pengawas onsite belum mengirim SAP', 'saran' => 'Hubungi pengawas dan pastikan laporan masuk sebelum shift berakhir.', 'alur' => 'Daftar SAP pengawas'],
        ['jenis' => 'tap', 'indikator' => 'hadir_roster', 'dept' => 'SOD', 'batas' => 9, 'masalah' => 'Terjadwal, belum ada tap', 'saran' => 'Konfirmasi keberadaannya ke pengawas.', 'alur' => 'Roster harian'],
        ['jenis' => 'ftw', 'indikator' => 'sc_pemeriksaan_fit_to_work_awal_shift_pekerja', 'dept' => 'OHIH', 'batas' => 2, 'masalah' => 'Sudah tap masuk, belum isi Fit to Work', 'saran' => 'Tahan akses unit sampai Fit to Work terisi.', 'alur' => 'Fit to Work'],
        ['jenis' => 'sobriety', 'indikator' => 'sc_pelaksanaan_sobriety_test_jam_kritis_dan_pengecekan_sobriety_test', 'dept' => 'OHIH', 'batas' => 4, 'masalah' => 'Belum menjalani sobriety test jam kritis', 'saran' => 'Arahkan ke pos sobriety terdekat sebelum lanjut bekerja.', 'alur' => 'Sobriety test'],
        ['jenis' => 'unit', 'indikator' => 'unit_kritikal', 'dept' => 'OC', 'batas' => 3, 'masalah' => 'Unit dengan temuan kritikal masih beroperasi', 'saran' => 'Hentikan unit dan perbaiki temuan sebelum dipakai lagi.', 'alur' => 'Commissioning'],
    ];

    /** Indikator => [masalah, tindakan, batas jam, pemilik]. */
    private const TUGAS_GAP = [
        'roster_mitra' => ['Titik plan roster mitra belum ter-SAP', 'Minta PJO menempatkan pengawas di titik plan yang kosong.', 60, 'mitra'],
        'ric_ho' => ['Shift RIC HO belum lengkap 1/1/1', 'Isi peran yang kosong pada roster RIC minggu berjalan.', 44, 'bc'],
        'okk_l2' => ['IKK aktif tanpa OKK L2', 'Minta pengawas L2 melakukan OKK di lokasi kerja sebelum pekerjaan dilanjutkan.', 10, 'mitra'],
        'mini_ca' => ['Temuan Mini CA lewat batas waktu', 'Minta bukti perbaikan dari pemilik temuan dan tutup di OASe.', -20, 'mitra'],
        'blindspot' => ['Blindspot area kerja belum tertutup', 'Tambah titik pengawasan di area blindspot dan laporkan hasilnya.', 48, 'mitra'],
        'sc_coverage_area_daily' => ['Area kerja belum diawasi setiap hari', 'Bagi ulang rute pengawas supaya semua area terkunjungi setiap hari.', 40, 'mitra'],
        'sc_kesiapan_alat_emergency' => ['Alat emergency belum siap pakai', 'Ganti atau perbaiki alat, lalu unggah bukti inspeksi.', 60, 'bc'],
        'sc_deviasi_rekayasa_engineering_overspeed' => ['Overspeed berulang di ruas yang sama', 'Pasang pembatas kecepatan di ruas berulang dan coaching pengemudi.', 150, 'mitra'],
        'sc_jalan_sesuai_standar' => ['Ruas jalan di bawah standar', 'Perbaiki lebar, tanggul, dan grade di ruas yang gagal uji.', 400, 'mitra'],
        'sc_utilisasi_besigma' => ['Pemeriksaan BeSigma belum rutin', 'Tetapkan petugas dan jam pemeriksaan BeSigma per pit.', 120, 'mitra'],
        'lead_lpi' => ['Investigasi melewati 14 hari', 'Jadwalkan review LPI dan kunci tanggal tutup investigasi.', 70, 'bc'],
        'fu_mcu' => ['Follow up MCU belum tuntas', 'Jadwalkan kontrol untuk SID yang lewat batas follow up.', 160, 'mitra'],
        'sc_pemeriksaan_fit_to_work_awal_shift_pekerja' => ['Pekerja mulai shift tanpa FTW', 'Tahan akses unit sampai FTW terisi, mulai shift berikutnya.', 30, 'mitra'],
        'sc_pelaksanaan_sobriety_test_jam_kritis_dan_pengecekan_sobriety_test' => ['Sobriety test jam kritis terlewat', 'Tambah petugas sobriety pada jam 02.00 sampai 05.00.', 50, 'mitra'],
        'roster_sod' => ['Titik plan roster belum ter-SAP', 'Samakan plan harian dengan lokasi SAP dan isi titik yang kosong.', 100, 'bc'],
        'sc_leadtime_alert_dms_masuk_ke_server' => ['Alert DMS terlambat masuk server', 'Periksa jaringan unit yang alertnya terlambat.', 130, 'bc'],
        'sc_pemenuhan_sertifikasi_pengawas_teknis' => ['Sertifikat pengawas teknis habis', 'Daftarkan pengawas ke jadwal uji terdekat.', 500, 'mitra'],
        'sc_penuntasan_pengendalian_rekayasa' => ['Pengendalian rekayasa belum tuntas', 'Tetapkan tanggal pemasangan dan bukti verifikasi per item.', 450, 'mitra'],
        'sc_tidak_ada_pelaporan_melewati_batas_golden_time' => ['Pelaporan melewati golden time', 'Ulangi briefing alur lapor CCR di awal shift.', 36, 'mitra'],
        'pvt_lulus' => ['Operator gagal PVT pada percobaan pertama', 'Uji ulang setelah istirahat dan periksa jam tidurnya.', 24, 'mitra'],
        'target_sap' => ['Pengawas belum memenuhi target SAP', 'Kirim daftar pengawas di bawah target ke PJO dan pantau harian.', 90, 'mitra'],
    ];

    /** [indikator, tindakan, titik selesai]. */
    private const SELESAI = [
        ['blindspot', 'Penambahan titik pengawasan', 4], ['fatigue', 'Rotasi operator jam 02.00 sampai 05.00', 4],
        ['sc_deviasi_rekayasa_engineering_overspeed', 'Pembatas kecepatan di jalan hauling', 4], ['okk_l2', 'OKK L2 wajib sebelum IKK dibuka', 3],
        ['pvt_lulus', 'Edukasi tidur untuk operator malam', 4], ['mini_ca', 'Pengingat batas waktu temuan', 5],
        ['sc_kesiapan_alat_emergency', 'Penggantian APAR kedaluwarsa', 4], ['target_sap', 'Daftar harian pengawas di bawah target', 4],
        ['sc_coverage_area_daily', 'Pembagian ulang rute pengawas', 3], ['bewell', 'Pendampingan aktivasi BeWELL', 4],
        ['roster_sod', 'Plan harian disamakan dengan lokasi SAP', 4], ['lead_lpi', 'Review LPI setiap minggu', 3],
    ];

    private const SATUAN_CACAH = ['temuan', 'kasus', 'alert', 'unit', 'orang', 'subkon'];

    public function __construct(private readonly Ohs360Katalog $katalog)
    {
    }

    /** @return array<string, mixed> */
    public function muat(): array
    {
        $unit = $this->unit();
        $indikator = $this->indikator($unit);

        return [
            'contoh' => true,
            'diperbarui' => '27 Des 2026, 10.13 WITA',
            'langkah' => $this->katalog->langkah(),
            'departemen' => $this->katalog->departemen(),
            'indikator' => $indikator,
            'unit' => $unit,
            'minggu' => $this->minggu(),
            'bulan' => self::BULAN,
            'insiden' => $this->insiden($unit),
            'laju' => $this->laju(),
            'statusOrang' => config('ohs360.status_orang'),
            'orang' => $this->orang($unit),
            'tindakan' => $this->tindakan($unit, $indikator),
            'selesai' => $this->selesai($indikator),
            'kualitas' => $this->kualitas($unit),
            'jamTidur' => [
                ['kelompok' => 'Di bawah 5 jam', 'gagal' => 14.2], ['kelompok' => '5 sampai 6 jam', 'gagal' => 8.1],
                ['kelompok' => '6 sampai 7 jam', 'gagal' => 5.3], ['kelompok' => '7 sampai 8 jam', 'gagal' => 4.6],
                ['kelompok' => 'Di atas 8 jam', 'gagal' => 4.9],
            ],
        ];
    }

    /** @return array<int, array{site: string, mitra: string, sc: bool, besar: float}> */
    private function unit(): array
    {
        $unit = [];
        foreach (ScoreCardParameterRegistry::KOLOM as $site => $daftarMitra) {
            foreach ($daftarMitra as $mitra) {
                $unit[] = ['site' => $site, 'mitra' => $mitra, 'sc' => true, 'besar' => 0.7 + 0.6 * $this->acak("besar|$site|$mitra")];
            }
        }
        // Tiga area ini tidak punya kolom di Score Card.
        foreach (['EKSPLORASI' => 0.35, 'HO' => 0.3, 'MARINE' => 0.5] as $site => $besar) {
            $unit[] = ['site' => $site, 'mitra' => 'Berau Coal', 'sc' => false, 'besar' => $besar];
        }

        return $unit;
    }

    /** @return array<int, array{label: string, rentang: string, bulan: int}> */
    private function minggu(): array
    {
        $namaBulan = [11 => 'Nov', 12 => 'Des'];
        $hasil = [];
        for ($i = 0; $i < self::JUMLAH_PERIODE; $i++) {
            $awal = (new \DateTimeImmutable(self::MINGGU_AWAL['tanggal']))->modify("+$i week");
            $akhir = $awal->modify('+6 day');
            $bulanAkhir = (int) $akhir->format('n');
            $hasil[] = [
                'label' => 'W' . (self::MINGGU_AWAL['nomor'] + $i),
                'rentang' => $awal->format('j ') . $namaBulan[(int) $awal->format('n')] . ' – ' . $akhir->format('j ') . $namaBulan[$bulanAkhir],
                'bulan' => array_search($namaBulan[$bulanAkhir], self::BULAN, true),
            ];
        }

        return $hasil;
    }

    private function indikator(array $unit): array
    {
        $hasil = [];
        foreach ($this->katalog->indikator() as $kode => $i) {
            $cacah = in_array($i['satuan'], self::SATUAN_CACAH, true);
            [$tengah, $sebar] = $this->dasar($i);
            $seri = [];
            foreach ($unit as $n => $u) {
                if ($i['asal'] === 'score_card' && ! $u['sc']) {
                    continue;
                }
                $seri[$n] = $this->seri("$kode|$n", $tengah, $sebar, $i, $cacah ? $u['besar'] : 1.0, $cacah);
            }
            $hasil[$kode] = $i + ['cacah' => $cacah, 'data' => $seri];
        }

        return $hasil;
    }

    /** @return array{0: float, 1: float} nilai tengah dan sebaran */
    private function dasar(array $i): array
    {
        if (isset(self::DASAR[$i['kode']])) {
            return self::DASAR[$i['kode']];
        }
        $a = $i['ambang'];
        // Sebagian kecil indikator sengaja dibuat lemah supaya terlihat langkah mana yang bocor.
        $lemah = $this->acak('lemah|' . $i['kode']) > 0.78;

        return match ($i['band']) {
            ScoreCardParameterRegistry::BAND_NAIK => [$a[2] + ($lemah ? -0.8 : 0.6) * ($a[2] - $a[0]), max(0.5, 0.3 * ($a[2] - $a[0]))],
            ScoreCardParameterRegistry::BAND_TURUN => [$lemah ? $a[1] : $a[0] - 0.1 * $a[2], 0.3 * $a[2]],
            ScoreCardParameterRegistry::BAND_CACAH => $lemah ? [1.6, 1.2] : [-0.6, 1.0],
            ScoreCardParameterRegistry::BAND_REKAYASA => [$lemah ? 92 : 108, 6],
            ScoreCardParameterRegistry::BAND_BINER => [102, 0.8],
            default => [$a[0] ?? 80, 6],
        };
    }

    /** @return array<int, float|int|null> */
    private function seri(string $kunci, float $tengah, float $sebar, array $i, float $besar, bool $cacah): array
    {
        $kosong = $this->acak("kosong|$kunci") > 0.955;
        $geser = $this->normal("geser|$kunci") * $sebar * 0.75;
        $arah = $this->normal("arah|$kunci") * $sebar * 0.09;
        $hasil = [];

        for ($t = 0; $t < self::JUMLAH_PERIODE; $t++) {
            if ($kosong && $t >= self::JUMLAH_PERIODE - 2) {
                $hasil[] = null;
                continue;
            }
            $nilai = $tengah + $geser + $arah * ($t - 4) + $this->normal("t|$kunci|$t") * $sebar * 0.38;
            $nilai = max(0.0, $nilai) * $besar;
            if ($i['satuan'] === '%') {
                $nilai = min($i['band'] === ScoreCardParameterRegistry::BAND_REKAYASA ? 115.0 : 100.0, $nilai);
            }
            $hasil[] = $cacah ? (int) round($nilai) : round($nilai, 1);
        }

        return $hasil;
    }

    private function insiden(array $unit): array
    {
        $kategori = ['Near Miss', 'First Aid', 'Property Damage', 'Fire Case', 'Major Injury'];
        $mekanisme = ['Kontak antar unit', 'Kebakaran atau asap', 'Terpeleset atau jatuh', 'Tertimpa material', 'Unit keluar jalur'];
        $layer = ['Layer 1', 'Layer 2', 'Layer 3', 'Layer 3', 'Layer 4'];
        $jumlahPerMinggu = [4, 3, 5, 5, 1, 4, 4, 2];
        $hasil = [];
        foreach ($jumlahPerMinggu as $minggu => $jumlah) {
            for ($n = 0; $n < $jumlah; $n++) {
                $k = "insiden|$minggu|$n";
                $hasil[] = [
                    'minggu' => $minggu,
                    'unit' => (int) floor($this->acak("u$k") * count($unit)),
                    'kategori' => $kategori[(int) floor($this->acak("k$k") ** 1.5 * 5)],
                    'mekanisme' => $mekanisme[(int) floor($this->acak("m$k") ** 1.4 * 5)],
                    'hipo' => $this->acak("h$k") > 0.6,
                    'layer' => $layer[(int) floor($this->acak("l$k") * 5)],
                    'tindakan' => 3 + (int) floor($this->acak("j$k") * 5),
                    'administratif' => 2 + (int) floor($this->acak("a$k") * 3),
                ];
            }
        }

        return $hasil;
    }

    private function laju(): array
    {
        return [
            ['nama' => 'IFR', 'arti' => 'Frekuensi cedera', 'ini' => 2.4, 'lalu' => 2.6],
            ['nama' => 'AFR', 'arti' => 'Frekuensi kecelakaan', 'ini' => 0.9, 'lalu' => 0.8],
            ['nama' => 'LTIFR', 'arti' => 'Cedera hilang hari kerja', 'ini' => 0.05, 'lalu' => 0.09],
            ['nama' => 'Lost rate', 'arti' => 'Rata-rata kerugian', 'ini' => 182.0, 'lalu' => 154.0],
        ];
    }

    private function orang(array $unit): array
    {
        $bagian = ['hadir' => 0.54, 'sap_tanpa_rfid' => 0.035, 'belum_tap' => 0.13, 'tak_terekam' => 0.17, 'beda_shift' => 0.035, 'masuk_libur' => 0.03, 'tanpa_roster' => 0.06];
        $hasil = [];
        foreach (['siang' => 1.0, 'malam' => 0.82] as $shift => $skala) {
            foreach ($unit as $n => $u) {
                foreach ($bagian as $status => $porsi) {
                    $ragam = 0.75 + 0.5 * $this->acak("orang|$shift|$n|$status");
                    $hasil[$shift][$n][$status] = (int) round(640 * $u['besar'] * $skala * $porsi * $ragam);
                }
            }
        }

        return $hasil;
    }

    /** Tugas shift berjalan (menyangkut orang) ditambah tindakan untuk unit terburuk tiap indikator. */
    private function tindakan(array $unit, array $indikator): array
    {
        $tugas = [...$this->tugasOrang($unit), ...$this->tugasGap($unit, $indikator)];

        return array_map(static fn (array $t, int $n): array => ['id' => $n + 1] + $t, $tugas, array_keys($tugas));
    }

    private function tugasOrang(array $unit): array
    {
        $jabatan = ['fatigue' => 'Operator hauler', 'banned' => 'Pengawas produksi', 'pengawas' => 'Pengawas safety', 'tap' => 'Operator alat berat', 'ftw' => 'Operator hauler', 'sobriety' => 'Driver LV', 'unit' => null];
        $status = ['terbuka', 'terbuka', 'terbuka', 'diproses'];
        $pola = self::TUGAS_ORANG;
        $hasil = [];
        for ($n = 0; $n < 49; $n++) {
            $p = $pola[$n % count($pola)];
            $u = (int) floor($this->acak("tindakan$n") * count($unit));
            $hasil[] = [
                'shift' => $n % 5 < 3 ? 'siang' : 'malam',
                'jenis' => $p['jenis'], 'indikator' => $p['indikator'], 'masalah' => $p['masalah'], 'saran' => $p['saran'],
                'objek' => ($p['jenis'] === 'unit' ? 'UNIT-' : 'CONTOH-') . str_pad((string) (11 + $n * 7), 4, '0', STR_PAD_LEFT),
                'jabatan' => $jabatan[$p['jenis']], 'unit' => $u, 'dept' => $p['dept'],
                'pic' => 'Pengawas shift ' . $unit[$u]['site'], 'alur' => $p['alur'],
                'sisaJam' => $p['batas'] + (int) round($this->normal("jam$n") * 3),
                'status' => $status[(int) floor($this->acak("st$n") * 4)],
            ];
        }

        return $hasil;
    }

    private function tugasGap(array $unit, array $indikator): array
    {
        $hasil = [];
        foreach (self::TUGAS_GAP as $kode => [$masalah, $saran, $batas, $pemilik]) {
            $i = $indikator[$kode];
            $terkini = array_filter(array_map(static fn (array $seri) => $seri[self::JUMLAH_PERIODE - 1], $i['data']), static fn ($v): bool => $v !== null);
            $i['arah'] === 'naik' ? asort($terkini) : arsort($terkini);
            foreach (array_slice(array_keys($terkini), 0, 2) as $u) {
                $hasil[] = [
                    'shift' => null, 'jenis' => 'gap', 'indikator' => $kode, 'masalah' => $masalah, 'saran' => $saran,
                    'objek' => null, 'jabatan' => null, 'unit' => $u, 'dept' => $i['dept'],
                    'pic' => $pemilik === 'mitra' ? 'PJO ' . str_replace('PT ', '', $unit[$u]['mitra']) : "Supt. {$i['dept']} " . $unit[$u]['site'],
                    'alur' => null,
                    'sisaJam' => $batas + (int) round($this->normal("jam$kode$u") * max(6, abs($batas) / 5)),
                    'status' => $this->acak("st$kode$u") > 0.6 ? 'diproses' : 'terbuka',
                ];
            }
        }

        return $hasil;
    }

    /** Tindakan yang sudah selesai; hasilnya dihitung di layar dari nilai sebelum dan sesudahnya. */
    private function selesai(array $indikator): array
    {
        $hasil = [];
        foreach (self::SELESAI as [$kode, $tindakan, $titik]) {
            $kunci = array_keys($indikator[$kode]['data']);
            $hasil[] = [
                'indikator' => $kode, 'tindakan' => $tindakan, 'titik' => $titik,
                'unit' => $kunci[(int) floor($this->acak("selesai$kode") * count($kunci))],
            ];
        }

        return $hasil;
    }

    /** Kualitas laporan pengawas safety dibanding non-safety, per unit. */
    private function kualitas(array $unit): array
    {
        $parameter = [
            ['SAP per pengawas', 'laporan', 32, 18, 5], ['Hazard TBC valid', '%', 79, 61, 7],
            ['Blindspot ditemukan pengawas', '%', 3.1, 1.2, 1], ['Variasi temuan', 'indeks', 84, 71, 6],
            ['Variasi lokasi', 'indeks', 78, 66, 7], ['MTTD', 'hari', 2.1, 3.4, 0.8],
        ];

        return array_map(function (array $p) use ($unit): array {
            [$nama, $satuan, $safety, $lain, $sebar] = $p;
            $nilai = [];
            foreach (array_keys($unit) as $n) {
                $nilai[$n] = [
                    round(max(0.3, $safety + $this->normal("ks|$nama|$n") * $sebar), 1),
                    round(max(0.2, $lain + $this->normal("kl|$nama|$n") * $sebar), 1),
                ];
            }

            return ['nama' => $nama, 'satuan' => $satuan, 'arah' => $nama === 'MTTD' ? 'turun' : 'naik', 'nilai' => $nilai];
        }, $parameter);
    }

    /** Angka 0 sampai kurang dari 1 yang selalu sama untuk kunci yang sama. */
    private function acak(string $kunci): float
    {
        return hexdec(substr(md5($kunci), 0, 7)) / 0x10000000;
    }

    /** Pendekatan sebaran normal (rata-rata 0, simpangan baku sekitar 1). */
    private function normal(string $kunci): float
    {
        return ($this->acak("a$kunci") + $this->acak("b$kunci") + $this->acak("c$kunci") - 1.5) * 2;
    }
}
