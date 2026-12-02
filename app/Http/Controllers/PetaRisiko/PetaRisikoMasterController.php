<?php

namespace App\Http\Controllers\PetaRisiko;

use App\Http\Controllers\Controller;
use App\Models\DrmMasterBarisManualPengajuan;
use App\Services\PetaRisiko\Drm\DrmRepository;
use App\Services\PetaRisiko\Drm\Master\DrmMasterBarisManual;
use App\Services\PetaRisiko\Drm\Master\DrmMasterDb;
use App\Services\PetaRisiko\Drm\Master\DrmMasterSkema;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * Halaman /peta-risiko-pja/master: koreksi tabel master mapping DRM 2.1 (baseline HIRA → grup → detail lokasi →
 * PJA, label SAP, teks OBS/OAK, tema). Generik mengikuti DrmMasterSkema. Perubahan berlaku pada sync berikutnya.
 */
class PetaRisikoMasterController extends Controller
{
    private const PER_HALAMAN = 50;

    public function __construct(private readonly DrmMasterDb $db, private readonly DrmRepository $repo, private readonly DrmMasterBarisManual $barisManual)
    {
    }

    public function index(Request $request): View
    {
        $kode = (string) $request->query('t', 'baris');
        $skema = DrmMasterSkema::satu($kode) ?? abort(404);
        $siap = DrmMasterDb::siap();
        $data = ['skema' => $skema, 'kode' => $kode, 'semua' => DrmMasterSkema::semua(), 'siap' => $siap, 'terisi' => false,
            'bolehUbah' => $this->bolehUbah($request), 'q' => trim((string) $request->query('q', ''))];
        if (! $siap) {
            return view('peta-risiko-pja.drm.master', $data);
        }

        $query = DB::table($skema['tabel']);
        if ($data['q'] !== '') {
            // Cari di semua kolom teks + kolom cari; angka murni juga dicocokkan persis ke kolom angka (ID).
            $pola = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $data['q']).'%';
            $kolomTeks = array_keys(array_filter($skema['kolom'], fn ($k) => in_array($k[1], ['teks', 'teks_panjang'], true)));
            $query->where(function ($w) use ($skema, $data, $pola, $kolomTeks) {
                foreach (array_unique([...$skema['cari'], ...$kolomTeks]) as $kolom) {
                    $w->orWhere($kolom, 'like', $pola);
                }
                if (ctype_digit($data['q'])) {
                    foreach ($skema['kolom'] as $kolom => [, $tipe]) {
                        if ($tipe === 'int' || ($tipe === 'pilih' && $kolom !== 'kelompok')) {
                            $w->orWhere($kolom, (int) $data['q']);
                        }
                    }
                }
            });
        }
        // Filter dropdown per kolom (bool / pilihan): f[kolom]=nilai.
        $filter = array_intersect_key(array_filter((array) $request->query('f', []), fn ($v) => $v !== null && $v !== ''), $this->kolomFilter($skema));
        foreach ($filter as $kolom => $v) {
            $query->where($kolom, $skema['kolom'][$kolom][1] === 'bool' ? (int) (bool) $v : $v);
        }
        $data['filter'] = $filter;
        $data['kolomFilter'] = $this->kolomFilter($skema);
        // Tab "Dari Master HIRA" / "Input Manual" (keputusan user 2 Des 2026, khusus M01 — baris yang perusahaan
        // input sendiri karena belum tercakup dokumen HIRA, lihat DrmMasterBarisManual). Kolom 'sumber' sengaja
        // TIDAK masuk $skema['kolom'] (bukan field yang diedit lewat form biasa), jadi disaring terpisah di sini.
        $data['sumberAda'] = $kode === 'baris' && Schema::hasColumn('drm_master_baris', 'sumber');
        if ($data['sumberAda']) {
            $data['sumberTab'] = $request->query('sumber', 'hira') === 'manual' ? 'manual' : 'hira';
            $query->where('sumber', $data['sumberTab']);
            $data['jumlahSumber'] = [
                'hira' => DB::table('drm_master_baris')->where('sumber', 'hira')->count(),
                'manual' => DB::table('drm_master_baris')->where('sumber', 'manual')->count(),
            ];
        }
        $baris = $query->orderBy($skema['urut'])->orderBy($skema['kunci'])->paginate(self::PER_HALAMAN)->withQueryString();

        $ubah = null;
        if ($request->filled('ubah')) {
            $ubah = DB::table($skema['tabel'])->where($skema['kunci'], $request->query('ubah'))->first();
        }
        $riTampil = collect($baris->items())->pluck('ri')->push($ubah->ri ?? null)->filter(fn ($v) => $v !== null)->unique()->all();

        $meta = $this->repo->meta();
        $ubahTerakhir = DB::table('drm_master_log')->where('aksi', '!=', 'isi')->max('dibuat');

        return view('peta-risiko-pja.drm.master', $data + [
            'terisi' => DrmMasterDb::terisi(),
            'baris' => $baris,
            'ubah' => $ubah,
            'tambah' => $request->boolean('tambah'),
            'tambahManual' => $request->boolean('tambahManual'),
            'jumlah' => collect(DrmMasterSkema::semua())->map(fn ($s) => DB::table($s['tabel'])->count())->all(),
            'teksRi' => $riTampil ? DB::table('drm_master_baris')->whereIn('ri', $riTampil)->get()->keyBy('ri') : collect(),
            'pilihan' => $this->pilihan(),
            'saran' => $this->saran($skema),
            'log' => DB::table('drm_master_log')->orderByDesc('id')->limit(15)->get(),
            'syncTerakhir' => $meta['dibuat'] ?? null,
            'adaPerubahanBaru' => $ubahTerakhir && (! isset($meta['dibuat']) || strtotime((string) $ubahTerakhir) > strtotime((string) $meta['dibuat'])),
        ]);
    }

    public function simpan(Request $request, string $kode): RedirectResponse
    {
        $skema = DrmMasterSkema::satu($kode) ?? abort(404);
        abort_unless(DrmMasterDb::siap(), 404);
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');

        $id = $request->input('_id');
        $aturan = [];
        foreach ($skema['kolom'] as $kolom => [, $tipe, $rules, $opsi]) {
            if (! empty($opsi['kunci']) && $id !== null) {
                continue; // kunci manual tidak bisa diubah setelah dibuat
            }
            if (! empty($opsi['kunci'])) {
                $rules[] = Rule::unique($skema['tabel'], $kolom);
            }
            if (($opsi['pilihan'] ?? null) === 'kelompok') {
                $rules[] = Rule::exists('drm_master_kelompok', 'kode');
            }
            if (($opsi['pilihan'] ?? null) === 'grup') {
                $rules[] = Rule::exists('drm_master_grup', 'gid');
            }
            if (($opsi['pilihan'] ?? null) === 'tema') {
                $rules[] = Rule::exists('drm_master_tema', 'id');
            }
            $aturan[$kolom] = $tipe === 'bool' ? ['nullable', 'boolean'] : $rules;
        }
        $nilai = $request->validate($aturan, [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus angka.',
            'unique' => ':attribute sudah dipakai.',
            'exists' => ':attribute tidak ditemukan di tabel acuannya.',
            'ri.exists' => 'ID baris HIRA tidak ada di tabel Baris HIRA (M01).',
            'in' => 'Pilihan :attribute tidak valid.',
            'regex' => 'Format :attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
        ], array_map(fn ($k) => $k[0], $skema['kolom']));
        foreach ($skema['kolom'] as $kolom => [, $tipe]) {
            if ($tipe === 'bool' && array_key_exists($kolom, $aturan)) {
                $nilai[$kolom] = $request->boolean($kolom);
            }
            if ($tipe !== 'bool' && array_key_exists($kolom, $nilai) && $nilai[$kolom] === null) {
                $nilai[$kolom] = '';
            }
        }
        $nilai['diubah_oleh'] = $request->user()?->getAuthIdentifier();
        $nilai['updated_at'] = now();

        try {
            if ($id !== null) {
                $lama = DB::table($skema['tabel'])->where($skema['kunci'], $id)->first() ?? abort(404);
                DB::table($skema['tabel'])->where($skema['kunci'], $id)->update($nilai);
                $this->db->catat($skema['tabel'], (string) $id, 'ubah', (array) $lama, $nilai);
                $kunci = $id;
            } else {
                $nilai['created_at'] = now();
                if ($skema['kunciManual']) {
                    DB::table($skema['tabel'])->insert($nilai);
                    $kunci = $nilai[$skema['kunci']];
                } else {
                    $kunci = DB::table($skema['tabel'])->insertGetId($nilai);
                }
                $this->db->catat($skema['tabel'], (string) $kunci, 'tambah', null, $nilai);
            }
        } catch (QueryException $e) {
            report($e);

            return back()->withInput()->withErrors(['_umum' => str_contains($e->getMessage(), 'Duplicate')
                ? 'Data yang sama sudah ada (pasangan/kunci harus unik).' : 'Gagal menyimpan ke database.']);
        }

        return redirect()->route('peta-risiko-pja.master.index', ['t' => $kode, 'q' => $request->input('_q')])
            ->with('pesan', 'Tersimpan ('.$skema['judul'].' · '.$kunci.'). Berlaku setelah peta-risiko:sync berikutnya.');
    }

    /**
     * Tambah baris HIRA (M01) tab "Input Manual" (keputusan user 2 Des 2026): aktivitas perusahaan yang belum
     * tercakup dokumen HIRA, diinput bebas tanpa ID baris/ID aktivitas/ID HIRA asli (lihat DrmMasterBarisManual
     * untuk alokasi ri/aid otomatis). Dipisah dari simpan() generik karena aturan & field-nya beda total, bukan
     * sekadar variasi kecil dari form M01 biasa.
     */
    public function simpanBarisManual(Request $request): RedirectResponse
    {
        abort_unless(DrmMasterDb::siap(), 404);
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');
        abort_unless(Schema::hasColumn('drm_master_baris', 'sumber'), 404, 'Migrasi kolom "sumber" belum dijalankan.');

        $adaLabel = Schema::hasColumn('drm_master_baris', 'item_sumber_observasi');
        $nilai = $request->validate([
            'aktivitas' => ['required', 'string', 'max:500'],
            'sub' => ['nullable', 'string', 'max:500'],
            'bahaya' => ['required', 'string', 'max:1000'],
            'kb' => ['nullable', 'in:Significant,High,Medium,Low'],
            'umum' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ] + ($adaLabel ? [
            'item_sumber_observasi' => ['nullable', 'string', 'max:30000'],
            'item_sumber_oak' => ['nullable', 'string', 'max:60000'],
            'item_sumber_ketidaksesuaian' => ['nullable', 'string', 'max:60000'],
        ] : []), [
            'required' => ':attribute wajib diisi.',
            'in' => 'Pilihan :attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
        ], [
            'aktivitas' => 'Aktivitas', 'sub' => 'Sub aktivitas', 'bahaya' => 'Bahaya-risiko', 'kb' => 'Kategori bahaya',
            'item_sumber_observasi' => 'Item Sumber Observasi', 'item_sumber_oak' => 'Item Sumber OAK', 'item_sumber_ketidaksesuaian' => 'Item Sumber Ketidaksesuaian',
        ]);
        $nilai['umum'] = $request->boolean('umum');
        $nilai['aktif'] = $request->boolean('aktif', true);
        foreach (['sub', 'kb', 'catatan'] as $k) {
            $nilai[$k] = $nilai[$k] ?? '';
        }
        if ($adaLabel) {
            foreach (['item_sumber_observasi', 'item_sumber_oak', 'item_sumber_ketidaksesuaian'] as $k) {
                $nilai[$k] = $nilai[$k] ?? '';
            }
        }

        $this->barisManual->ajukan($nilai, $request->user()?->getAuthIdentifier(), $request->user()?->name);

        return redirect()->route('peta-risiko-pja.master.baris.manual.pengajuan.index')
            ->with('pesan', 'Pengajuan aktivitas manual dikirim, menunggu persetujuan.');
    }

    public function barisManualPengajuanIndex(Request $request): View
    {
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');

        return view('peta-risiko-pja.drm.master-baris-manual-pengajuan', [
            'daftar' => DrmMasterBarisManualPengajuan::query()
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->orderByDesc('created_at')->paginate(20)->withQueryString(),
            'bolehApprove' => $this->bolehApprove($request),
        ]);
    }

    public function barisManualPengajuanShow(Request $request, int $id): View
    {
        abort_unless($this->bolehUbah($request) || $this->bolehApprove($request), 403, 'Anda tidak termasuk editor atau approver master mapping.');

        return view('peta-risiko-pja.drm.master-baris-manual-pengajuan-show', [
            'pengajuan' => DrmMasterBarisManualPengajuan::findOrFail($id),
            'bolehApprove' => $this->bolehApprove($request),
        ]);
    }

    public function barisManualPengajuanSetujui(Request $request, int $id): RedirectResponse
    {
        abort_unless($this->bolehApprove($request), 403, 'Anda tidak termasuk approver master mapping.');
        $p = DrmMasterBarisManualPengajuan::findOrFail($id);
        try {
            $this->barisManual->setujui($p, (int) $request->user()->getAuthIdentifier(), (string) ($request->user()->name ?? $request->user()->email));
            $pesan = 'Pengajuan disetujui, baris sudah masuk master.';
        } catch (RuntimeException $e) {
            return back()->withErrors(['_umum' => $e->getMessage()]);
        }

        return redirect()->route('peta-risiko-pja.master.baris.manual.pengajuan.show', $id)->with('pesan', $pesan);
    }

    public function barisManualPengajuanTolak(Request $request, int $id): RedirectResponse
    {
        abort_unless($this->bolehApprove($request), 403, 'Anda tidak termasuk approver master mapping.');
        $v = $request->validate(['catatan_review' => ['required', 'string', 'max:1000']], [], ['catatan_review' => 'Catatan']);
        $p = DrmMasterBarisManualPengajuan::findOrFail($id);
        $this->barisManual->tolak($p, (int) $request->user()->getAuthIdentifier(), (string) ($request->user()->name ?? $request->user()->email), $v['catatan_review']);

        return redirect()->route('peta-risiko-pja.master.baris.manual.pengajuan.show', $id)->with('pesan', 'Pengajuan ditolak.');
    }

    public function hapus(Request $request, string $kode, string $id): RedirectResponse
    {
        $skema = DrmMasterSkema::satu($kode) ?? abort(404);
        abort_unless(DrmMasterDb::siap(), 404);
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');

        $lama = DB::table($skema['tabel'])->where($skema['kunci'], $id)->first() ?? abort(404);
        DB::table($skema['tabel'])->where($skema['kunci'], $id)->delete();
        $this->db->catat($skema['tabel'], $id, 'hapus', (array) $lama, null);

        return redirect()->route('peta-risiko-pja.master.index', ['t' => $kode, 'q' => $request->input('_q')])
            ->with('pesan', 'Dihapus ('.$skema['judul'].' · '.$id.'). Berlaku setelah peta-risiko:sync berikutnya.');
    }

    public function log(Request $request): View
    {
        abort_unless(DrmMasterDb::siap(), 404);

        // Filter riwayat: tabel, kunci (mis. ID baris), nama pengguna, aksi (tambah / ubah / hapus / unggah).
        $f = $request->validate([
            'tabel' => ['nullable', 'string', 'max:40'], 'kunci' => ['nullable', 'string', 'max:100'],
            'user' => ['nullable', 'string', 'max:150'], 'aksi' => ['nullable', 'string', 'max:20'],
        ]);
        $q = DB::table('drm_master_log')->orderByDesc('id');
        foreach (['tabel', 'kunci', 'aksi'] as $k) {
            if (($f[$k] ?? '') !== '') {
                $q->where($k, $f[$k]);
            }
        }
        if (($f['user'] ?? '') !== '') {
            $q->where('user_nama', 'like', '%'.addcslashes($f['user'], '%_\\').'%');
        }

        return view('peta-risiko-pja.drm.master-log', [
            'log' => $q->paginate(50)->withQueryString(),
            'semua' => DrmMasterSkema::semua(),
            'filter' => $f,
            'aksiAda' => DB::table('drm_master_log')->distinct()->orderBy('aksi')->pluck('aksi')->all(),
        ]);
    }

    /**
     * Kolom yang bisa difilter lewat dropdown: bool dan pilihan.
     *
     * @param  array<string, mixed>  $skema
     * @return array<string, array<int, mixed>>
     */
    private function kolomFilter(array $skema): array
    {
        return array_filter($skema['kolom'], fn ($k) => in_array($k[1], ['bool', 'pilih'], true));
    }

    /** @return array<string, array<string, string>> */
    private function pilihan(): array
    {
        return [
            'kelompok' => DB::table('drm_master_kelompok')->orderBy('urutan')->get()->mapWithKeys(fn ($k) => [$k->kode => $k->kode.' · '.$k->nama])->all(),
            'grup' => DB::table('drm_master_grup')->orderBy('gid')->get()->mapWithKeys(fn ($g) => [(string) $g->gid => $g->gid.' · '.$g->nama])->all(),
            'tema' => DB::table('drm_master_tema')->orderBy('id')->get()->mapWithKeys(fn ($t) => [(string) $t->id => $t->id.' · '.$t->nama])->all(),
        ];
    }

    /**
     * Daftar saran dropdown untuk form tab aktif:
     *   kolom => [nilai unik] (opsi 'saran' tabel.kolom), 'ri' => [[ri, teks]] bila ada kolom baris HIRA,
     *   'aid' => [aktivitas => aid] bila ada kolom isiAid.
     *
     * @param  array<string, mixed>  $skema
     * @return array<string, mixed>
     */
    private function saran(array $skema): array
    {
        $hasil = [];
        foreach ($skema['kolom'] as $kolom => [, , , $opsi]) {
            if (isset($opsi['saran'])) {
                [$tabel, $k] = explode('.', $opsi['saran']);
                $hasil[$kolom] = DB::table($tabel)->where($k, '!=', '')->distinct()->orderBy($k)->limit(5000)->pluck($k)->all();
            }
            if (! empty($opsi['ri'])) {
                $hasil['ri'] = DB::table('drm_master_baris')->orderBy('ri')->get(['ri', 'aktivitas', 'bahaya', 'aktif'])
                    ->map(fn ($b) => [(int) $b->ri, mb_strimwidth($b->aktivitas, 0, 60, '…').' · '.mb_strimwidth($b->bahaya, 0, 90, '…').($b->aktif ? '' : ' (nonaktif)')])->all();
            }
            if (! empty($opsi['isiAid'])) {
                $hasil['aid'] = DB::table('drm_master_aktivitas')->pluck('aid', 'aktivitas')->map(fn ($v) => (int) $v)->all();
            }
        }

        return $hasil;
    }

    private function bolehUbah(Request $request): bool
    {
        $editor = (array) config('peta_risiko_drm.master.editor', []);
        $user = $request->user();
        if ($user === null) {
            return false;
        }

        return $editor === [] || in_array((string) $user->getAuthIdentifier(), $editor, true) || in_array((string) ($user->email ?? ''), $editor, true);
    }

    /** Approver pengajuan baris HIRA manual — daftar sama dengan /peta-risiko-pja/master/relevansi (config 'approver'), fail-closed bila kosong. */
    private function bolehApprove(Request $request): bool
    {
        $approver = (array) config('peta_risiko_drm.master.approver', []);
        $user = $request->user();
        if ($user === null || $approver === []) {
            return false;
        }

        return in_array((string) $user->getAuthIdentifier(), $approver, true) || in_array((string) ($user->email ?? ''), $approver, true);
    }
}
