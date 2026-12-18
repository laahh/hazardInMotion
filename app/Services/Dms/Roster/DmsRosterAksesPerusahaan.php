<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Assign Role Master Roster: perusahaan yang boleh dilihat & di-approve user
 * di halaman Approval Roster (tabel dms_roster_master_akses).
 *
 * Cakupan user ditentukan begini:
 *   - punya assignment       → hanya perusahaan itu (admin pun ikut dibatasi,
 *                              supaya assign ke diri sendiri tetap berlaku)
 *   - tanpa assignment, admin → semua perusahaan (null)
 *   - tanpa assignment, lain  → tidak ada ([])
 *
 * Selama tabelnya belum dimigrasi, semua user tetap melihat semua perusahaan
 * seperti sebelum fitur ini ada.
 *
 * Satu upload bisa memuat beberapa perusahaan (perusahaan disimpan per baris
 * jadwal). Upload TERLIHAT bila salah satu perusahaannya masuk cakupan. Bila
 * SEMUA perusahaannya masuk cakupan, approve berlaku untuk seluruh isi file.
 * Bila cuma SEBAGIAN (roster campuran lintas PT), user tetap boleh approve —
 * tapi hanya baris perusahaan yang masuk cakupannya (ejaanTercakup +
 * sidPerusahaan di bawah, dieksekusi lewat DmsRosterReviewDepartemen di
 * controller); baris perusahaan lain tetap menunggu PIC masing-masing yang
 * di-assign ke perusahaan itu.
 *
 * Nama perusahaan di file upload tidak selalu sama dengan nama yang di-assign:
 * ada yang menulis singkatan ("PT PMJ") untuk "PT Puncak Makmur Jaya". Karena
 * itu singkatan dicocokkan ke kode PT dari nama lengkap (config
 * dms_roster.perusahaan, atau inisial — lihat DmsRosterSyncService::kodePt).
 * Dua nama lengkap tetap harus sama persis, supaya dua PT berbeda yang kebetulan
 * berinisial sama tidak tertukar.
 */
final class DmsRosterAksesPerusahaan
{
    public const TABEL = 'dms_roster_master_akses';

    private ?bool $siap = null;

    public function siap(): bool
    {
        if ($this->siap === null) {
            try {
                $this->siap = Schema::hasTable(self::TABEL);
            } catch (Throwable) {
                $this->siap = false;
            }
        }

        return $this->siap;
    }

    /**
     * @return list<string>|null null = semua perusahaan
     */
    public function cakupan(?User $user): ?array
    {
        if (! $this->siap()) {
            return null;
        }
        if ($user === null) {
            return [];
        }

        $pt = DB::table(self::TABEL)->where('user_id', $user->getKey())->orderBy('perusahaan')->pluck('perusahaan')
            ->map(static fn ($p): string => (string) $p)->all();
        if ($pt !== []) {
            return $pt;
        }

        return $user->isAdmin() ? null : [];
    }

    /**
     * Perusahaan yang BENAR-BENAR di-assign ke user (tanpa aturan "admin
     * tanpa assign = semua"). Dipakai Edit Roster: hanya user ber-assign yang
     * boleh mengubah jadwal, dan hanya untuk perusahaannya.
     *
     * @return list<string>
     */
    public function assignment(?User $user): array
    {
        if ($user === null || ! $this->siap()) {
            return [];
        }

        return DB::table(self::TABEL)->where('user_id', $user->getKey())->orderBy('perusahaan')->pluck('perusahaan')
            ->map(static fn ($p): string => (string) $p)->all();
    }

    /**
     * Ejaan perusahaan yang benar-benar ada di jadwal roster (termasuk
     * singkatan) dan cocok dengan cakupan; daftar distinct-nya kecil.
     *
     * @param  list<string>  $cakupan
     * @return list<string>
     */
    public static function ejaanCakupan(array $cakupan): array
    {
        if ($cakupan === []) {
            return [];
        }
        $indeks = self::indeks($cakupan);

        // Daftar ejaan dari cache berversi (bukan DISTINCT penuh tiap request).
        return array_values(array_filter(
            DmsRosterMasterCache::ejaan(),
            static fn (string $p): bool => self::masuk($p, $indeks),
        ));
    }

    /**
     * Semua perusahaan upload masuk cakupan → boleh approve/tolak.
     *
     * @param  list<string>|null  $cakupan
     * @param  list<string>  $ptUpload
     */
    public static function mencakup(?array $cakupan, array $ptUpload): bool
    {
        if ($cakupan === null) {
            return true;
        }
        if ($ptUpload === []) {
            return false;
        }
        $indeks = self::indeks($cakupan);
        foreach ($ptUpload as $pt) {
            if (! self::masuk($pt, $indeks)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Salah satu perusahaan upload masuk cakupan → upload boleh dilihat.
     *
     * @param  list<string>|null  $cakupan
     * @param  list<string>  $ptUpload
     */
    public static function terlihat(?array $cakupan, array $ptUpload): bool
    {
        if ($cakupan === null) {
            return true;
        }
        $indeks = self::indeks($cakupan);
        foreach ($ptUpload as $pt) {
            if (self::masuk($pt, $indeks)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Perusahaan di $ptUpload yang masuk cakupan user — dipakai untuk approve
     * SEBAGIAN roster campuran: baris perusahaan ini dipecah ke upload baru dan
     * direview, sisanya (perusahaan lain) tetap menunggu PIC masing-masing yang
     * di-assign ke perusahaan itu (lihat DmsRosterReviewDepartemen, dipakai juga
     * untuk pemecahan per perusahaan karena mekanismenya sama: pecah baris SID
     * tertentu ke upload baru, bukan cuma per departemen).
     *
     * @param  list<string>  $cakupan
     * @param  list<string>  $ptUpload
     * @return list<string>
     */
    public static function ejaanTercakup(array $cakupan, array $ptUpload): array
    {
        if ($cakupan === []) {
            return [];
        }
        $indeks = self::indeks($cakupan);

        return array_values(array_filter($ptUpload, static fn (string $pt): bool => self::masuk($pt, $indeks)));
    }

    /**
     * SID pada upload ini yang perusahaannya (kolom jadwal, bukan cakupan)
     * termasuk salah satu ejaan di $ejaan — hasil ejaanTercakup().
     *
     * @param  list<string>  $ejaan
     * @return list<string>
     */
    public function sidPerusahaan(int $uploadId, array $ejaan): array
    {
        if ($ejaan === []) {
            return [];
        }

        return DB::table('dms_roster_master_jadwal')
            ->where('upload_id', $uploadId)
            ->whereRaw('TRIM(COALESCE(perusahaan, \'\')) IN ('.implode(', ', array_fill(0, count($ejaan), '?')).')', $ejaan)
            ->distinct()
            ->pluck('kode_sid')
            ->map(static fn ($s): string => (string) $s)
            ->all();
    }

    /**
     * Perusahaan yang ada di satu upload (dari baris jadwalnya).
     *
     * @return list<string>
     */
    public function perusahaanUpload(int $uploadId): array
    {
        // Cache ringkasan disegarkan scheduler tiap menit: upload yang baru
        // masuk belum ada di sana, jadi dibaca langsung dari jadwalnya.
        $ejaan = DmsRosterMasterCache::ptPerUpload()[$uploadId]
            ?? DB::table('dms_roster_master_jadwal')->where('upload_id', $uploadId)
                ->selectRaw("DISTINCT TRIM(COALESCE(perusahaan, '')) AS pt")->pluck('pt')
                ->map(static fn ($p): string => (string) $p)->all();
        $pt = array_values(array_unique(array_map(
            static fn (string $p): string => $p === '' ? DmsRosterMasterService::TANPA_PERUSAHAAN : $p,
            $ejaan,
        )));
        sort($pt);

        return $pt;
    }

    /**
     * Batasi query DmsRosterMasterUpload ke upload yang terlihat oleh cakupan.
     *
     * @param  list<string>|null  $cakupan
     * @param  list<int>  $tambahanId  upload yang terlihat lewat jalur lain (approver departemen)
     */
    public function batasiUpload(Builder $q, ?array $cakupan, array $tambahanId = []): Builder
    {
        if ($cakupan === null) {
            return $q;
        }
        if ($cakupan === []) {
            return $tambahanId === [] ? $q->whereRaw('1 = 0') : $q->whereIn('dms_roster_master_upload.id', $tambahanId);
        }

        $tanpa = in_array(DmsRosterMasterService::TANPA_PERUSAHAAN, $cakupan, true);
        $ejaan = array_flip(self::ejaanCakupan($cakupan));

        // Upload yang punya minimal satu ejaan dalam cakupan — dari cache
        // ptPerUpload, bukan subquery EXISTS + TRIM() per baris jadwal.
        $id = $tambahanId;
        foreach (DmsRosterMasterCache::ptPerUpload() as $uploadId => $pts) {
            foreach ($pts as $pt) {
                if (isset($ejaan[$pt]) || ($tanpa && $pt === '')) {
                    $id[] = $uploadId;
                    break;
                }
            }
        }

        // Upload yang lebih baru dari cache (scheduler belum/tidak menyegarkan
        // ringkasan) tidak boleh hilang dari daftar Approval: dibaca langsung
        // dari jadwalnya, sama seperti perusahaanUpload().
        $indeks = self::indeks($cakupan);
        foreach (self::ptUploadDiLuarCache() as $uploadId => $pts) {
            foreach ($pts as $pt) {
                if (($tanpa && $pt === '') || ($pt !== '' && self::masuk($pt, $indeks))) {
                    $id[] = $uploadId;
                    break;
                }
            }
        }

        return $id === [] ? $q->whereRaw('1 = 0') : $q->whereIn('dms_roster_master_upload.id', array_values(array_unique($id)));
    }

    /**
     * Ejaan perusahaan per upload untuk upload yang id-nya lebih besar dari
     * upload terakhir di cache ringkasan (biasanya kosong atau beberapa saja).
     *
     * @return array<int, list<string>>
     */
    private static function ptUploadDiLuarCache(): array
    {
        $diCache = array_keys(DmsRosterMasterCache::ringkas()['upload'] ?? []);
        $batas = $diCache === [] ? 0 : max($diCache);

        $out = [];
        foreach (DB::table('dms_roster_master_jadwal')
            ->where('upload_id', '>', $batas)
            ->selectRaw("DISTINCT upload_id, TRIM(COALESCE(perusahaan, '')) AS pt")
            ->get() as $r) {
            $out[(int) $r->upload_id][] = (string) $r->pt;
        }

        return $out;
    }

    /**
     * Daftar assignment per user untuk halaman Assign Role.
     *
     * @return list<array{user_id:int,nama:string,email:string,admin:bool,perusahaan:list<string>,diubah:?string,oleh:?string}>
     */
    public function daftar(string $cari = ''): array
    {
        if (! $this->siap()) {
            return [];
        }

        $baris = DB::table(self::TABEL.' as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->when($cari !== '', static fn ($q) => $q->where(static fn ($w) => $w
                ->where('u.name', 'like', '%'.$cari.'%')
                ->orWhere('u.email', 'like', '%'.$cari.'%')
                ->orWhere('a.perusahaan', 'like', '%'.$cari.'%')))
            ->orderBy('u.name')
            ->orderBy('a.perusahaan')
            ->get(['a.user_id', 'u.name', 'u.email', 'u.role', 'a.perusahaan', 'a.updated_at', 'a.dibuat_oleh']);

        $out = [];
        foreach ($baris as $b) {
            $id = (int) $b->user_id;
            $out[$id] ??= [
                'user_id' => $id,
                'nama' => (string) ($b->name ?? '(user #'.$id.' terhapus)'),
                'email' => (string) ($b->email ?? ''),
                'admin' => in_array((string) $b->role, ['admin', 'administrator'], true),
                'perusahaan' => [],
                'diubah' => null,
                'oleh' => null,
            ];
            $out[$id]['perusahaan'][] = (string) $b->perusahaan;
            if ($b->updated_at !== null && ($out[$id]['diubah'] === null || (string) $b->updated_at > $out[$id]['diubah'])) {
                $out[$id]['diubah'] = (string) $b->updated_at;
                $out[$id]['oleh'] = $b->dibuat_oleh === null ? null : (string) $b->dibuat_oleh;
            }
        }

        return array_values($out);
    }

    /**
     * Ganti seluruh perusahaan seorang user dengan daftar baru.
     *
     * @param  list<string>  $perusahaan
     */
    public function simpan(int $userId, array $perusahaan, string $oleh): int
    {
        $bersih = self::rapikan($perusahaan);
        $kini = now();

        DB::transaction(static function () use ($userId, $bersih, $oleh, $kini): void {
            DB::table(self::TABEL)->where('user_id', $userId)->delete();
            if ($bersih !== []) {
                DB::table(self::TABEL)->insert(array_map(static fn (string $pt): array => [
                    'user_id' => $userId,
                    'perusahaan' => $pt,
                    'dibuat_oleh' => mb_substr($oleh, 0, 150),
                    'created_at' => $kini,
                    'updated_at' => $kini,
                ], $bersih));
            }
        });

        return count($bersih);
    }

    public function hapus(int $userId): int
    {
        return DB::table(self::TABEL)->where('user_id', $userId)->delete();
    }

    /**
     * Trim, buang kosong & duplikat (tanpa membedakan huruf besar/kecil).
     *
     * @param  list<string>  $perusahaan
     * @return list<string>
     */
    public static function rapikan(array $perusahaan): array
    {
        $out = [];
        foreach ($perusahaan as $pt) {
            $pt = mb_substr(trim((string) $pt), 0, 255);
            if ($pt !== '') {
                $out[self::kunci($pt)] ??= $pt;
            }
        }
        $out = array_values($out);
        sort($out, SORT_NATURAL | SORT_FLAG_CASE);

        return $out;
    }

    /** Kunci pencocokan nama (lihat kunci()) untuk pemakai di luar kelas ini. */
    public static function kunciNama(string $pt): string
    {
        return self::kunci($pt);
    }

    /** Dua ejaan nama perusahaan yang sama persis menurut kunci(). */
    public static function samaNama(string $a, string $b): bool
    {
        return self::kunci($a) === self::kunci($b);
    }

    /**
     * Kunci pencocokan nama: tanpa awalan badan usaha, spasi, dan tanda baca,
     * supaya "PT Pama Persada Nusantara" = "PT Pamapersada Nusantara" dan
     * "PT. Terusan Raya" = "PT Terusan Raya".
     */
    private static function kunci(string $pt): string
    {
        $tanpaAwalan = preg_replace('/^\s*(PT|CV|UD|KOPERASI)\b\.?\s*/iu', '', $pt) ?? $pt;

        return mb_strtoupper(preg_replace('/[^\p{L}\p{N}&]+/u', '', $tanpaAwalan) ?? $tanpaAwalan);
    }

    /**
     * [nama persis, kode dari nama lengkap, singkatan yang di-assign apa adanya].
     *
     * @param  list<string>  $cakupan
     * @return array{0: array<string, true>, 1: array<string, true>, 2: array<string, true>}
     */
    private static function indeks(array $cakupan): array
    {
        $nama = [];
        $kodeNama = [];
        $singkatan = [];
        foreach ($cakupan as $pt) {
            $nama[self::kunci($pt)] = true;
            [$isSingkatan, $kode] = self::kode($pt);
            if ($isSingkatan) {
                $singkatan[$kode] = true;
            } else {
                $kodeNama[$kode] = true;
            }
        }

        return [$nama, $kodeNama, $singkatan];
    }

    /**
     * @param  array{0: array<string, true>, 1: array<string, true>, 2: array<string, true>}  $indeks
     */
    private static function masuk(string $pt, array $indeks): bool
    {
        [$nama, $kodeNama, $singkatan] = $indeks;
        if (isset($nama[self::kunci($pt)])) {
            return true;
        }
        [$isSingkatan, $kode] = self::kode($pt);

        // Singkatan cocok dengan nama lengkap mana pun; nama lengkap hanya
        // cocok dengan singkatan (bukan dengan nama lengkap lain berinisial sama).
        if ($isSingkatan ? isset($kodeNama[$kode]) || isset($singkatan[$kode]) : isset($singkatan[$kode])) {
            return true;
        }

        // Salah ketik di file roster ("PT Duta Borne Mining"): dipetakan dulu ke
        // nama resmi di data karyawan aktif (DmsRosterCakupanUpload::peta —
        // selisih <= 2 huruf, kandidat tunggal & jelas), baru dicocokkan ke
        // assignment. Akses tidak diberikan hanya karena mirip nama yang di-assign.
        $resmi = self::petaResmi()[$pt] ?? null;

        return $resmi !== null && $resmi !== $pt && isset($nama[self::kunci($resmi)]);
    }

    /** @var array<string, string>|null */
    private static ?array $petaResmi = null;

    /**
     * Ejaan perusahaan di roster → nama resmi karyawan aktif (sekali per request).
     * Gagal dibaca = kosong (pencocokan kembali ke ejaan/singkatan saja).
     *
     * @return array<string, string>
     */
    private static function petaResmi(): array
    {
        if (self::$petaResmi === null) {
            // Peta sendiri dibangun lewat terlihat()/masuk() — selama dibangun
            // dianggap kosong supaya tidak berputar tanpa ujung.
            self::$petaResmi = [];
            try {
                self::$petaResmi = app(DmsRosterCakupanReader::class)->peta();
            } catch (Throwable) {
                self::$petaResmi = [];
            }
        }

        return self::$petaResmi;
    }

    /** Untuk test: buang peta yang diingat. */
    public static function lupakanPeta(?array $peta = null): void
    {
        self::$petaResmi = $peta;
    }

    /**
     * "PT PMJ" → [true, 'PMJ']; "PT Puncak Makmur Jaya" → [false, 'PMJ'].
     *
     * @return array{0: bool, 1: string}
     */
    private static function kode(string $pt): array
    {
        $pt = preg_replace('/\s+/u', ' ', trim($pt)) ?? trim($pt);
        $sisa = trim(preg_replace('/^(PT|CV|UD|KOPERASI)\.?\s+/i', '', $pt) ?? $pt);

        if (preg_match('/^[A-Z0-9&]{2,12}$/', $sisa) === 1) {
            return [true, $sisa];
        }

        return [false, mb_strtoupper(DmsRosterSyncService::kodePt($pt))];
    }
}
