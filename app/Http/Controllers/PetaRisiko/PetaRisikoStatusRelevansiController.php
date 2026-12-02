<?php

declare(strict_types=1);

namespace App\Http\Controllers\PetaRisiko;

use App\Http\Controllers\Controller;
use App\Models\DrmStatusRelevansiPengajuan;
use App\Services\PetaRisiko\Drm\Master\DrmMasterDb;
use App\Services\PetaRisiko\Drm\Master\DrmMasterGrup;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiPersetujuanService;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiUnggah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

    public function __construct(
        private readonly DrmMasterGrup $grup,
        private readonly DrmStatusRelevansiUnggah $unggah,
        private readonly DrmStatusRelevansiPersetujuanService $persetujuan,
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

        return view('peta-risiko-pja.drm.status-relevansi-unggah', [...$data, 'token' => $token, 'bolehUbah' => $this->bolehUbah($request)]);
    }

    /** Halaman form "Jadwal Aktivitas" (status harian) satu baris — hanya menampilkan form, submit lewat AJAX ke ajukan(). */
    public function jadwalForm(Request $request): View
    {
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');

        return view('peta-risiko-pja.drm.relevansi-jadwal-form', [
            'site' => (string) $request->query('site', ''),
            'perusahaan' => (string) $request->query('perusahaan', ''),
            'aktivitas' => (string) $request->query('aktivitas', ''),
        ]);
    }

    /** Ajukan unggahan yang sudah dipratinjau: satu pengajuan PENDING, menunggu disetujui admin sebelum ditulis. */
    public function ajukanDariPratinjau(Request $request, string $token): RedirectResponse
    {
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');
        $data = $this->ambilUnggahan($request, $token);
        try {
            $this->persetujuan->ajukan('excel', $data['berkas'], $data['pratinjau']['ubah'], $data['pratinjau']['jadwal'], $request->user()?->getAuthIdentifier(), $request->user()?->name);
        } catch (RuntimeException $e) {
            return back()->withErrors(['berkas' => $e->getMessage()]);
        }
        Cache::forget(self::KUNCI_UNGGAH.$token);

        return redirect()->route('peta-risiko-pja.master.relevansi.pengajuan.index')->with('pesan', 'Perubahan dari '.$data['berkas'].' diajukan, menunggu persetujuan.');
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
