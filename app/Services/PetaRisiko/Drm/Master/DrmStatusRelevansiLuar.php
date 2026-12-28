<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm\Master;

use App\Models\DrmMasterBarisManualPengajuan;
use App\Services\PetaRisiko\Drm\DrmHiraTerdaftar;
use App\Services\PetaRisiko\Drm\DrmMaster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Aktivitas yang ditambahkan perusahaan di luar daftar Excel Status Relevansi (drm_status_relevansi_luar), sebagai
 * masukan untuk melengkapi HIRA. "HIRA" di sini = drm_master_baris bersumber 'hira', bukan dokumen HIRA langsung;
 * hanya label TANPA_DOKUMEN yang dicek ke data HIRA di ClickHouse (DrmHiraTerdaftar).
 * Label dihitung saat dibaca, jadi ikut berubah ketika master atau pemetaan lokasinya dilengkapi.
 */
final class DrmStatusRelevansiLuar
{
    public const TABEL = 'drm_status_relevansi_luar';

    public const BELUM_ADA = 'belum_ada';

    public const TANPA_DOKUMEN = 'tanpa_dokumen';

    public const BELUM_DIPETAKAN = 'belum_dipetakan';

    public const RINCIAN_BARU = 'rincian_baru';

    public const LABEL = [
        self::BELUM_ADA => 'Belum ada di HIRA',
        self::TANPA_DOKUMEN => 'Terdaftar di HIRA, dokumen belum ada',
        self::BELUM_DIPETAKAN => 'Ada di HIRA, belum dipetakan',
        self::RINCIAN_BARU => 'Aktivitas terdaftar, rincian baru',
    ];

    public const STATUS_MASTER = [
        '' => 'Belum diajukan',
        DrmMasterBarisManualPengajuan::STATUS_PENDING => 'Menunggu persetujuan',
        DrmMasterBarisManualPengajuan::STATUS_APPROVED => 'Masuk master',
        DrmMasterBarisManualPengajuan::STATUS_REJECTED => 'Ditolak',
    ];

    /** Panjang kolom tabel; site/perusahaan/aktivitas wajib terisi. */
    private const PANJANG = ['site' => 60, 'perusahaan' => 200, 'aktivitas' => 500, 'sub' => 500, 'bahaya' => 1000];

    /** Kemiripan minimal (persen, similar_text) supaya nama HIRA ditampilkan sebagai petunjuk salah ejaan. */
    private const MIRIP_MIN = 75.0;

    public function __construct(
        private readonly DrmMasterGrup $grup,
        private readonly DrmMasterBarisManual $barisManual,
        private readonly DrmHiraTerdaftar $terdaftar,
    ) {
    }

    /** Migrasi tabelnya sudah dijalankan? */
    public static function siap(): bool
    {
        return Schema::hasTable(self::TABEL);
    }

    /** Teks pembanding: huruf kecil, semua jenis spasi (termasuk nbsp dari Excel) dirapatkan. */
    public static function norm(string $s): string
    {
        return DrmMaster::norm((string) preg_replace('/\s+/u', ' ', $s));
    }

    /** @param  array<string, mixed>  $r */
    public static function kunci(array $r, string ...$kolom): string
    {
        return implode('|', array_map(fn ($k) => self::norm((string) ($r[$k] ?? '')), $kolom));
    }

    /**
     * Saring baris Excel di luar daftar menjadi yang layak dikumpulkan (dengan label) dan yang galat.
     *
     * @param  list<array<string, mixed>>  $baris  baris DrmStatusRelevansiExcel::baca()
     * @param  iterable<array<string, mixed>>  $daftar  baris DrmStatusRelevansiUnggah::ekspor() tanpa filter
     * @return array{luar: list<array<string, mixed>>, galat: list<array<string, mixed>>}
     */
    public function saring(array $baris, iterable $daftar): array
    {
        $hasil = ['luar' => [], 'galat' => []];
        if ($baris === []) {
            return $hasil;
        }
        $terpetakan = [];
        $persis = [];
        foreach ($daftar as $d) {
            $terpetakan[self::kunci($d, 'site', 'perusahaan', 'aktivitas')] = true;
            $persis[self::kunci($d, ...array_keys(self::PANJANG))] = true;
        }
        $hira = $this->aktivitasHira();
        $tanpaDokumen = $this->tanpaDokumen($baris, $hira);
        $sudah = [];
        foreach ($baris as $r) {
            $kunci = self::kunci($r, ...array_keys(self::PANJANG));
            $label = $this->label($r, $hira, $terpetakan, $tanpaDokumen);
            $pesan = $this->pesanPanjang($r) ?? match (true) {
                isset($sudah[$kunci]) => 'Aktivitas tambahan ini muncul lebih dari sekali di berkas.',
                isset($persis[$kunci]), $label === self::RINCIAN_BARU && $r['sub'] === '' && $r['bahaya'] === '' => 'Aktivitas ini sudah ada di daftar. Ubah statusnya di baris aslinya (jangan kosongkan ID baris).',
                default => null,
            };
            $sudah[$kunci] = true;
            $dasar = ['baris' => $r['baris'], 'ri' => 0, 'site' => $r['site'], 'perusahaan' => $r['perusahaan']];
            if ($pesan !== null) {
                $hasil['galat'][] = [...$dasar, 'pesan' => $pesan];

                continue;
            }
            $hasil['luar'][] = [...$dasar, 'aktivitas' => $r['aktivitas'], 'sub' => $r['sub'], 'bahaya' => $r['bahaya'], 'label' => $label];
        }

        return $hasil;
    }

    /**
     * Simpan baris hasil saring(); isi yang sudah pernah tercatat dilewati.
     *
     * @param  list<array<string, mixed>>  $baris
     * @return int jumlah yang baru tercatat
     */
    public function simpan(array $baris, ?string $namaBerkas, ?int $userId, ?string $userNama): int
    {
        $sekarang = now();
        $baru = 0;
        foreach (array_chunk($baris, 500) as $potong) {
            $baru += DB::table(self::TABEL)->insertOrIgnore(array_map(fn ($r) => [
                'kunci' => md5(self::kunci($r, ...array_keys(self::PANJANG))),
                'site' => $r['site'], 'perusahaan' => $r['perusahaan'], 'aktivitas' => $r['aktivitas'],
                'sub' => $r['sub'], 'bahaya' => $r['bahaya'], 'nama_berkas' => $namaBerkas,
                'diunggah_oleh_id' => $userId, 'diunggah_oleh_nama' => $userNama,
                'created_at' => $sekarang, 'updated_at' => $sekarang,
            ], $potong));
        }

        return $baru;
    }

    /**
     * Daftar terkumpul, terbaru dulu, dengan label, nama HIRA yang mirip, dan status pengajuan ke master.
     *
     * @param  array{site?: ?string, perusahaan?: ?string, q?: ?string}  $filter
     * @return list<array<string, mixed>>
     */
    public function daftar(array $filter = []): array
    {
        $q = trim((string) ($filter['q'] ?? ''));
        $rows = DB::table(self::TABEL.' as l')
            ->leftJoin('drm_master_baris_manual_pengajuan as p', 'p.id', '=', 'l.manual_pengajuan_id')
            ->when((string) ($filter['site'] ?? ''), fn ($w, $v) => $w->where('l.site', $v))
            ->when((string) ($filter['perusahaan'] ?? ''), fn ($w, $v) => $w->where('l.perusahaan', $v))
            ->when($q !== '', fn ($w) => $w->where(function ($o) use ($q) {
                foreach (['l.aktivitas', 'l.sub', 'l.bahaya'] as $kolom) {
                    $o->orWhere($kolom, 'like', '%'.addcslashes($q, '%_\\').'%');
                }
            }))
            ->orderByDesc('l.id')->get(['l.*', 'p.status as status_master'])
            ->map(fn ($r) => [...(array) $r, 'status_master' => (string) $r->status_master])->all();
        if ($rows === []) {
            return [];
        }

        $hira = $this->aktivitasHira();
        $terpetakan = $this->terpetakan($rows, $hira);
        $tanpaDokumen = $this->tanpaDokumen($rows, $hira);
        $mirip = [];

        return array_values(array_map(function (array $r) use ($hira, $terpetakan, $tanpaDokumen, &$mirip) {
            $label = $this->label($r, $hira, $terpetakan, $tanpaDokumen);
            $nama = self::norm($r['aktivitas']);

            return [...$r, 'label' => $label, 'mirip' => $label === self::BELUM_ADA ? ($mirip[$nama] ??= $this->cariMirip($nama, $hira)) : ''];
        }, $rows));
    }

    /**
     * Ajukan satu baris ke master lewat alur Input Manual. Isi yang sama dengan pengajuan yang belum ditolak
     * (mis. dari perusahaan lain) ditautkan ke pengajuan itu, karena baris master tidak terikat perusahaan.
     *
     * @param  array{sub: string, bahaya: string, kb: string}  $isi
     */
    public function ajukanKeMaster(int $id, array $isi, ?int $userId, ?string $userNama): DrmMasterBarisManualPengajuan
    {
        return DB::transaction(function () use ($id, $isi, $userId, $userNama) {
            $r = DB::table(self::TABEL)->where('id', $id)->lockForUpdate()->first() ?? throw new RuntimeException('Aktivitas tidak ditemukan.');
            $r = (array) $r;
            $lama = $r['manual_pengajuan_id'] !== null ? DrmMasterBarisManualPengajuan::find($r['manual_pengajuan_id']) : null;
            if ($lama !== null && $lama->status !== DrmMasterBarisManualPengajuan::STATUS_REJECTED) {
                throw new RuntimeException('Aktivitas ini sudah diajukan ke master.');
            }
            $hira = $this->aktivitasHira();
            if ($this->label($r, $hira, $this->terpetakan([$r], $hira)) === self::BELUM_DIPETAKAN) {
                throw new RuntimeException('Aktivitas ini sudah ada di HIRA. Hubungkan ke lokasinya lewat Grup Lokasi & Aktivitas, tidak perlu baris master baru.');
            }

            $data = ['aktivitas' => $r['aktivitas'], 'sub' => $isi['sub'], 'bahaya' => $isi['bahaya'], 'kb' => $isi['kb'],
                'umum' => false, 'aktif' => true, 'catatan' => 'Dari Status Relevansi: '.$r['site'].' / '.$r['perusahaan']];
            $pengajuan = $this->pengajuanSama($data) ?? $this->barisManual->ajukan($data, $userId, $userNama);
            DB::table(self::TABEL)->where('id', $id)->update(['manual_pengajuan_id' => $pengajuan->id, 'updated_at' => now()]);

            return $pengajuan;
        });
    }

    /** Data HIRA di ClickHouse terbaca? Bila tidak, label TANPA_DOKUMEN tampil sebagai BELUM_ADA. */
    public function hiraTerbaca(): bool
    {
        return $this->terdaftar->tanpaDokumen() !== null;
    }

    /** @return array<string, string> aktivitas yang ada di master hanya karena Input Manual: norm => teks label */
    public function aktivitasHanyaManual(): array
    {
        if (! Schema::hasColumn('drm_master_baris', 'sumber')) {
            return [];
        }
        $manual = DB::table('drm_master_baris')->where('sumber', 'manual')->distinct()->pluck('aktivitas')
            ->mapWithKeys(fn ($a) => [self::norm((string) $a) => true])->all();

        $manual = $manual === [] ? [] : array_diff_key($manual, $this->aktivitasHira());
        if ($manual === []) {
            return [];
        }
        $tanpaDokumen = $this->terdaftar->tanpaDokumen() ?? [];
        foreach ($manual as $nama => $_) {
            $manual[$nama] = self::LABEL[isset($tanpaDokumen[$nama]) ? self::TANPA_DOKUMEN : self::BELUM_ADA];
        }

        return $manual;
    }

    /**
     * Pembacaan ClickHouse dilewati bila semua aktivitasnya sudah ada di master.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, string>  $hira
     * @return array<string, true>
     */
    private function tanpaDokumen(array $rows, array $hira): array
    {
        foreach ($rows as $r) {
            if (! isset($hira[self::norm((string) $r['aktivitas'])])) {
                return $this->terdaftar->tanpaDokumen() ?? [];
            }
        }

        return [];
    }

    /** @return array<string, string> nama aktivitas HIRA: norm => teks asli */
    private function aktivitasHira(): array
    {
        return DB::table('drm_master_baris')
            ->when(Schema::hasColumn('drm_master_baris', 'sumber'), fn ($w) => $w->where('sumber', 'hira'))
            ->distinct()->pluck('aktivitas')->mapWithKeys(fn ($a) => [self::norm((string) $a) => (string) $a])->all();
    }

    /**
     * Kombinasi site|perusahaan|aktivitas yang terpetakan di master. Pembacaan master penuh ini dilewati bila tidak
     * ada satu pun aktivitas yang dikenal HIRA.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, string>  $hira
     * @return array<string, true>
     */
    private function terpetakan(array $rows, array $hira): array
    {
        $dicari = [];
        foreach ($rows as $r) {
            if (isset($hira[self::norm($r['aktivitas'])])) {
                $dicari[self::norm($r['aktivitas'])] = true;
            }
        }
        $peta = [];
        if ($dicari !== []) {
            foreach ($this->grup->eksporBarisLazy([], pakaiPic: true) as $b) {
                if (isset($dicari[self::norm($b['aktivitas'])])) {
                    $peta[self::kunci($b, 'site', 'perusahaan', 'aktivitas')] = true;
                }
            }
        }

        return $peta;
    }

    /**
     * @param  array<string, mixed>  $r
     * @param  array<string, string>  $hira
     * @param  array<string, true>  $terpetakan
     * @param  array<string, true>  $tanpaDokumen
     */
    private function label(array $r, array $hira, array $terpetakan, array $tanpaDokumen = []): string
    {
        $nama = self::norm((string) $r['aktivitas']);

        return match (true) {
            ! isset($hira[$nama]) => isset($tanpaDokumen[$nama]) ? self::TANPA_DOKUMEN : self::BELUM_ADA,
            isset($terpetakan[self::kunci($r, 'site', 'perusahaan', 'aktivitas')]) => self::RINCIAN_BARU,
            default => self::BELUM_DIPETAKAN,
        };
    }

    /** @param  array<string, string>  $hira */
    private function cariMirip(string $nama, array $hira): string
    {
        $terbaik = '';
        $skor = self::MIRIP_MIN;
        foreach ($hira as $norm => $asli) {
            similar_text($nama, (string) $norm, $persen);
            if ($persen >= $skor) {
                [$terbaik, $skor] = [$asli, $persen];
            }
        }

        return $terbaik;
    }

    /** @param  array<string, mixed>  $r */
    private function pesanPanjang(array $r): ?string
    {
        foreach (self::PANJANG as $kolom => $maks) {
            if (mb_strlen((string) $r[$kolom]) > $maks) {
                return 'Isi kolom '.DrmStatusRelevansiExcel::KOLOM[$kolom][0].' terlalu panjang (maksimal '.$maks.' karakter).';
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $data */
    private function pengajuanSama(array $data): ?DrmMasterBarisManualPengajuan
    {
        $kunci = self::kunci($data, 'aktivitas', 'sub', 'bahaya');

        return DrmMasterBarisManualPengajuan::where('status', '!=', DrmMasterBarisManualPengajuan::STATUS_REJECTED)->get()
            ->first(fn ($p) => self::kunci((array) $p->data, 'aktivitas', 'sub', 'bahaya') === $kunci);
    }
}
