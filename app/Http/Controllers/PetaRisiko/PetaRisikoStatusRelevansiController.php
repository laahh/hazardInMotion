<?php

declare(strict_types=1);

namespace App\Http\Controllers\PetaRisiko;

use App\Http\Controllers\Controller;
use App\Models\DrmStatusRelevansiPengajuan;
use App\Services\PetaRisiko\Drm\Master\DrmMasterDb;
use App\Services\PetaRisiko\Drm\Master\DrmMasterGrup;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiLuar;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiPersetujuanService;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiUnggah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * /peta-risiko-pja/master/relevansi: Site · Perusahaan · Aktivitas · Subaktivitas · Bahaya-risiko dengan tiga
 * status (relevansi Aktivitas, relevansi Bahaya-risiko per Aktivitas, status Aktivitas harian). Perubahan TIDAK
 * langsung ditulis lagi — baik ajukan() (satu baris, AJAX) maupun ajukanDariPratinjau() (borongan lewat Excel
 * unduh → edit → unggah → pratinjau) kini hanya membuat satu DrmStatusRelevansiPengajuan berstatus PENDING lewat
 * DrmStatusRelevansiPersetujuanService::ajukan(). Approver (bolehApprove(), config terpisah dari editor) meninjau
 * daftar pengajuan di /master/relevansi/pengajuan dan menyetujui/menolaknya; hanya setujui() yang menulis ke
 * tabel efektif. Riwayat siapa mengubah apa ada di /peta-risiko-pja/master/log (drm_master_log).
 *
 * index() mewajibkan filter Site (koreksi 1 Des 2026, keputusan user — halaman tanpa filter terlalu berat): tanpa
 * itu eksporBarisLazy() bisa memecah jadi puluhan ribu baris (ri × site × perusahaan). "Perusahaan" di sini PIC
 * Perusahaan RESMI per detlok (drm_master_lokasi_pic, sama sumber dengan /master/pic), bukan personil PJA —
 * keputusan user 1 Des 2026; lokasi yang belum diisi PIC-nya tidak muncul sama sekali.
 */
final class PetaRisikoStatusRelevansiController extends Controller
{
    private const KUNCI_UNGGAH = 'peta-risiko:unggah-relevansi:';

    private const LUAR_PER_HALAMAN = 50;

    public function __construct(
        private readonly DrmMasterGrup $grup,
        private readonly DrmStatusRelevansiUnggah $unggah,
        private readonly DrmStatusRelevansiPersetujuanService $persetujuan,
        private readonly DrmStatusRelevansiLuar $luar,
    ) {
    }

    /**
     * Site WAJIB dipilih dulu (koreksi 1 Des 2026, keputusan user — halaman tanpa filter terlalu berat): tanpa
     * itu, eksporBarisLazy() bisa memecah jadi puluhan ribu baris (ri × site × perusahaan, lihat dokblok
     * DrmMasterGrup::eksporBarisLazy) dan membuat tabelnya berat dimuat/di-render. Dengan Site terisi, hasilnya
     * terbatas ke satu site saja.
     */
    public function index(Request $request): View
    {
        $data = ['siap' => DrmMasterDb::terisi(), 'bolehUbah' => $this->bolehUbah($request)];
        if (! $data['siap']) {
            return view('peta-risiko-pja.drm.status-relevansi', $data);
        }
        $filter = $this->filter($request);
        $rows = ($filter['site'] ?? '') !== '' ? $this->unggah->ekspor($filter) : [];

        return view('peta-risiko-pja.drm.status-relevansi', $data + [
            'kelompok' => $this->unggah->kelompokkan($rows),
            'jumlahBaris' => count($rows),
            'jumlahLuar' => DrmStatusRelevansiLuar::siap() ? DB::table(DrmStatusRelevansiLuar::TABEL)->count() : 0,
            'hanyaManual' => $rows === [] ? [] : $this->luar->aktivitasHanyaManual(),
            'site' => $this->grup->daftarSite(),
            'perusahaan' => $this->grup->daftarPerusahaanPic(),
            'filter' => $filter,
            'terlaluBanyak' => count($rows) > DrmStatusRelevansiExcel::MAKS_BARIS,
        ]);
    }

    /** Ajukan perubahan satu kolom status langsung dari baris tabel (chip edit), tanpa lewat Excel — menunggu persetujuan. */
    public function ajukan(Request $request): JsonResponse
    {
        abort_unless(DrmMasterDb::terisi(), 404);
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');
        $v = $request->validate([
            'ri' => ['required', 'integer', 'min:1'],
            'site' => ['required', 'string', 'max:60'],
            'perusahaan' => ['required', 'string', 'max:200'],
            'aktivitas' => ['required', 'string', 'max:500'],
            'field' => ['required', 'in:status_aktivitas,status_bahaya,status_harian'],
            'status' => ['required', 'in:relevan,tidak_relevan'],
            'mulai' => ['required_if:field,status_harian', 'date_format:Y-m-d'],
            'selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:mulai'],
        ]);

        $perubahanRelevansi = [];
        $jadwalBaru = [];
        if ($v['field'] === 'status_harian') {
            $jadwalBaru[] = [
                'site' => $v['site'],
                'perusahaan' => $v['perusahaan'],
                'aktivitas' => $v['aktivitas'],
                'tanggal_mulai' => $v['mulai'],
                'tanggal_selesai' => $v['selesai'] ?? null,
                'status' => $v['status'],
            ];
        } else {
            $perubahanRelevansi[] = [
                'baris' => 0,
                'ri' => $v['ri'],
                'site' => $v['site'],
                'perusahaan' => $v['perusahaan'],
                'aktivitas' => $v['aktivitas'],
                'sub' => '',
                'bahaya' => '',
                'ubah' => [$v['field'] => ['label' => '', 'dari' => '', 'ke' => $v['status']]],
                'versiDb' => '',
            ];
        }

        try {
            $this->persetujuan->ajukan('manual', null, $perubahanRelevansi, $jadwalBaru, $request->user()?->getAuthIdentifier(), $request->user()?->name);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'pesan' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'diajukan' => true]);
    }

    /** Unduh Excel baris tersaring (filter sama dengan /master/grup). */
    public function unduh(Request $request, DrmStatusRelevansiExcel $excel): BinaryFileResponse|RedirectResponse
    {
        abort_unless(DrmMasterDb::terisi(), 404);
        $rows = $this->unggah->ekspor($this->filter($request));
        if ($rows === []) {
            return back()->withErrors(['unduh' => 'Tidak ada baris untuk diunduh dengan filter ini.']);
        }
        if (count($rows) > DrmStatusRelevansiExcel::MAKS_BARIS) {
            return back()->withErrors(['unduh' => 'Hasil terlalu banyak ('.number_format(count($rows), 0, ',', '.').' baris, maksimal '.DrmStatusRelevansiExcel::MAKS_BARIS.'). Persempit filter (site/perusahaan/kata cari) dulu.']);
        }
        $path = $excel->tulis($rows);

        return response()->download($path, 'status-relevansi-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend();
    }

    /** Unggah Excel → pratinjau perubahan (belum disimpan), disimpan sementara 30 menit untuk dikonfirmasi. */
    public function unggah(Request $request, DrmStatusRelevansiExcel $excel): RedirectResponse
    {
        abort_unless(DrmMasterDb::terisi(), 404);
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');
        $request->validate(['berkas' => ['required', 'file', 'mimes:xlsx', 'max:10240']]);
        $file = $request->file('berkas');
        try {
            $pratinjau = $this->unggah->pratinjau($excel->baca($file->getRealPath()), $excel->bacaJadwal($file->getRealPath()));
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['berkas' => 'Berkas tidak bisa dibaca: '.$e->getMessage()]);
        }
        $token = Str::random(32);
        Cache::put(self::KUNCI_UNGGAH.$token, [
            'user' => $request->user()?->getAuthIdentifier(),
            'berkas' => mb_substr($file->getClientOriginalName(), 0, 80),
            'pratinjau' => $pratinjau,
        ], now()->addMinutes(30));

        return redirect()->route('peta-risiko-pja.master.relevansi.pratinjau', $token);
    }

    public function pratinjau(Request $request, string $token): View
    {
        $data = $this->ambilUnggahan($request, $token);

        return view('peta-risiko-pja.drm.status-relevansi-unggah', [...$data, 'token' => $token, 'bolehUbah' => $this->bolehUbah($request), 'luarSiap' => DrmStatusRelevansiLuar::siap()]);
    }

    /**
     * Ajukan unggahan yang sudah dipratinjau: satu pengajuan PENDING, menunggu disetujui admin sebelum ditulis.
     * Aktivitas di luar daftar langsung dicatat (hanya masukan, tidak mengubah master), satu transaksi dengan
     * pengajuannya supaya berkas yang ditolak karena bentrok bisa diajukan ulang utuh.
     */
    public function ajukanDariPratinjau(Request $request, string $token): RedirectResponse
    {
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');
        $data = $this->ambilUnggahan($request, $token);
        ['ubah' => $ubah, 'jadwal' => $jadwal] = $data['pratinjau'];
        $luar = DrmStatusRelevansiLuar::siap() ? ($data['pratinjau']['luar'] ?? []) : [];
        $adaPengajuan = $ubah !== [] || $jadwal !== [];
        if (! $adaPengajuan && $luar === []) {
            return back()->withErrors(['berkas' => 'Tidak ada perubahan atau aktivitas tambahan yang bisa disimpan dari berkas ini.']);
        }
        $user = $request->user();
        try {
            $luarBaru = DB::transaction(function () use ($data, $ubah, $jadwal, $luar, $adaPengajuan, $user) {
                if ($adaPengajuan) {
                    $this->persetujuan->ajukan('excel', $data['berkas'], $ubah, $jadwal, $user?->getAuthIdentifier(), $user?->name);
                }

                return $this->luar->simpan($luar, $data['berkas'], $user?->getAuthIdentifier(), $user?->name);
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['berkas' => $e->getMessage()]);
        }
        Cache::forget(self::KUNCI_UNGGAH.$token);

        $pesanLuar = $luar === [] ? '' : ' '.$luarBaru.' aktivitas di luar daftar dicatat'
            .(count($luar) > $luarBaru ? ' ('.(count($luar) - $luarBaru).' sudah pernah tercatat).' : '.');
        if (! $adaPengajuan) {
            return redirect()->route('peta-risiko-pja.master.relevansi.luar.index')->with('pesan', trim($pesanLuar));
        }

        return redirect()->route('peta-risiko-pja.master.relevansi.pengajuan.index')->with('pesan', 'Perubahan dari '.$data['berkas'].' diajukan, menunggu persetujuan.'.$pesanLuar);
    }

    /** Tab "Di luar daftar": aktivitas tambahan perusahaan beserta label status HIRA-nya. */
    public function luarIndex(Request $request): View
    {
        $filter = $this->filterLuar($request);
        $data = ['siap' => DrmStatusRelevansiLuar::siap(), 'filter' => $filter, 'bolehUbah' => $this->bolehUbah($request)];
        if (! $data['siap']) {
            return view('peta-risiko-pja.drm.status-relevansi-luar', $data);
        }
        $semua = $this->luar->daftar($filter);
        $tampil = $this->saringLabel($semua, $filter);
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        return view('peta-risiko-pja.drm.status-relevansi-luar', $data + [
            'daftar' => new LengthAwarePaginator(
                array_slice($tampil, ($halaman - 1) * self::LUAR_PER_HALAMAN, self::LUAR_PER_HALAMAN),
                count($tampil), self::LUAR_PER_HALAMAN, $halaman, ['path' => $request->url(), 'query' => $request->query()],
            ),
            'jumlahSemua' => count($semua),
            'hiraTerbaca' => $semua === [] || $this->luar->hiraTerbaca(),
            'jumlahLabel' => array_count_values(array_column($semua, 'label')),
            'site' => DB::table(DrmStatusRelevansiLuar::TABEL)->distinct()->orderBy('site')->pluck('site')->all(),
            'perusahaan' => DB::table(DrmStatusRelevansiLuar::TABEL)->distinct()->orderBy('perusahaan')->pluck('perusahaan')->all(),
        ]);
    }

    /** Unduh daftar "Di luar daftar" sesuai filter, sebagai masukan untuk melengkapi HIRA. */
    public function luarUnduh(Request $request, DrmStatusRelevansiExcel $excel): BinaryFileResponse|RedirectResponse
    {
        abort_unless(DrmStatusRelevansiLuar::siap(), 404);
        $filter = $this->filterLuar($request);
        $rows = $this->saringLabel($this->luar->daftar($filter), $filter);
        if ($rows === []) {
            return back()->withErrors(['unduh' => 'Tidak ada baris untuk diunduh dengan filter ini.']);
        }
        if (count($rows) > DrmStatusRelevansiExcel::MAKS_BARIS) {
            return back()->withErrors(['unduh' => 'Hasil terlalu banyak, persempit filter dulu.']);
        }

        return response()->download($excel->tulisLuar($rows), 'aktivitas-di-luar-hira-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend();
    }

    /** Ajukan satu aktivitas di luar daftar ke master, lewat persetujuan Input Manual yang sudah ada. */
    public function luarAjukan(Request $request, int $id): RedirectResponse
    {
        abort_unless(DrmStatusRelevansiLuar::siap() && Schema::hasColumn('drm_master_baris', 'sumber'), 404);
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');
        $v = $request->validate([
            'sub' => ['nullable', 'string', 'max:500'],
            'bahaya' => ['required', 'string', 'max:1000'],
            'kb' => ['nullable', 'in:Significant,High,Medium,Low'],
        ], ['bahaya.required' => 'Bahaya-risiko wajib diisi sebelum diajukan ke master.']);
        try {
            $this->luar->ajukanKeMaster($id, ['sub' => $v['sub'] ?? '', 'bahaya' => $v['bahaya'], 'kb' => $v['kb'] ?? ''],
                $request->user()?->getAuthIdentifier(), $request->user()?->name);
        } catch (RuntimeException $e) {
            return back()->withErrors(['luar' => $e->getMessage()]);
        }

        return back()->with('pesan', 'Aktivitas diajukan ke master, menunggu persetujuan.');
    }

    /** @return array<string, ?string> */
    private function filterLuar(Request $request): array
    {
        return $request->validate([
            'site' => ['nullable', 'string', 'max:60'],
            'perusahaan' => ['nullable', 'string', 'max:200'],
            'q' => ['nullable', 'string', 'max:200'],
            'label' => ['nullable', 'in:'.implode(',', array_keys(DrmStatusRelevansiLuar::LABEL))],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, ?string>  $filter
     * @return list<array<string, mixed>>
     */
    private function saringLabel(array $rows, array $filter): array
    {
        $label = (string) ($filter['label'] ?? '');

        return $label === '' ? $rows : array_values(array_filter($rows, fn ($r) => $r['label'] === $label));
    }

    /** @return array{kb?: string, kelompok?: string, grup?: string, site?: string, pja?: string, q?: string} */
    private function filter(Request $request): array
    {
        return $request->validate([
            'kb' => ['nullable', 'in:Significant,High,Medium,Low'],
            'kelompok' => ['nullable', 'string', 'max:10'],
            'grup' => ['nullable', 'string', 'max:20'],
            'site' => ['nullable', 'string', 'max:60'],
            'pja' => ['nullable', 'string', 'max:200'],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
    }

    /** @return array<string, mixed> unggahan milik pengguna ini (404 bila kedaluwarsa / milik orang lain) */
    private function ambilUnggahan(Request $request, string $token): array
    {
        $data = Cache::get(self::KUNCI_UNGGAH.$token);
        abort_if($data === null, 404, 'Pratinjau unggahan sudah kedaluwarsa (30 menit). Unggah ulang berkasnya.');
        abort_unless((string) $data['user'] === (string) $request->user()?->getAuthIdentifier(), 403);

        return $data;
    }

    private function bolehUbah(Request $request): bool
    {
        $editor = (array) config('peta_risiko_drm.master.editor', []);
        $user = $request->user();

        return $user !== null && ($editor === [] || in_array((string) $user->getAuthIdentifier(), $editor, true)
            || in_array((string) ($user->email ?? ''), $editor, true));
    }

    /** Daftar pengajuan (semua sumber, manual + excel), terbaru dulu, bisa disaring per status. */
    public function pengajuanIndex(Request $request): View
    {
        abort_unless($this->bolehUbah($request) || $this->bolehApprove($request), 403, 'Anda tidak termasuk editor atau approver master mapping.');
        $daftar = DrmStatusRelevansiPengajuan::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('peta-risiko-pja.drm.relevansi-pengajuan', [
            'daftar' => $daftar,
            'bolehUbah' => $this->bolehUbah($request),
            'bolehApprove' => $this->bolehApprove($request),
        ]);
    }

    /** Detail satu pengajuan: isi perubahan_relevansi/jadwal_baru lengkap, untuk ditinjau sebelum disetujui/ditolak. */
    public function pengajuanShow(Request $request, int $id): View
    {
        abort_unless($this->bolehUbah($request) || $this->bolehApprove($request), 403, 'Anda tidak termasuk editor atau approver master mapping.');
        $pengajuan = DrmStatusRelevansiPengajuan::findOrFail($id);

        return view('peta-risiko-pja.drm.relevansi-pengajuan-show', [
            'pengajuan' => $pengajuan,
            'bolehApprove' => $this->bolehApprove($request),
        ]);
    }

    /** Setujui satu pengajuan: menulis ke tabel efektif lewat DrmStatusRelevansiPersetujuanService::setujui(). */
    public function pengajuanSetujui(Request $request, int $id): RedirectResponse
    {
        abort_unless($this->bolehApprove($request), 403, 'Anda tidak termasuk approver master mapping.');
        $pengajuan = DrmStatusRelevansiPengajuan::findOrFail($id);
        try {
            $this->persetujuan->setujui($pengajuan, (int) $request->user()->getAuthIdentifier(), (string) ($request->user()->name ?? $request->user()->email));
        } catch (RuntimeException $e) {
            return redirect()->route('peta-risiko-pja.master.relevansi.pengajuan.show', $id)->withErrors(['pengajuan' => $e->getMessage()]);
        }

        return redirect()->route('peta-risiko-pja.master.relevansi.pengajuan.show', $id)->with('pesan', 'Pengajuan disetujui dan diterapkan.');
    }

    /** Tolak satu pengajuan dengan catatan alasan — tidak menyentuh tabel efektif sama sekali. */
    public function pengajuanTolak(Request $request, int $id): RedirectResponse
    {
        $v = $request->validate(['catatan_review' => ['required', 'string', 'max:1000']]);
        abort_unless($this->bolehApprove($request), 403, 'Anda tidak termasuk approver master mapping.');
        $pengajuan = DrmStatusRelevansiPengajuan::findOrFail($id);
        $this->persetujuan->tolak($pengajuan, (int) $request->user()->getAuthIdentifier(), (string) ($request->user()->name ?? $request->user()->email), $v['catatan_review']);

        return redirect()->route('peta-risiko-pja.master.relevansi.pengajuan.show', $id)->with('pesan', 'Pengajuan ditolak.');
    }

    /**
     * Beda dengan bolehUbah(): daftar approver KOSONG berarti TIDAK ADA yang boleh menyetujui (fail closed) —
     * persetujuan adalah tindakan yang benar-benar menulis ke tabel efektif, jadi mengosongkan
     * PETA_RISIKO_MASTER_APPROVER tidak boleh diam-diam membuka akses ke semua pengguna.
     */
    private function bolehApprove(Request $request): bool
    {
        $approver = (array) config('peta_risiko_drm.master.approver', []);
        $user = $request->user();

        return $user !== null && $approver !== [] && (in_array((string) $user->getAuthIdentifier(), $approver, true)
            || in_array((string) ($user->email ?? ''), $approver, true));
    }
}
