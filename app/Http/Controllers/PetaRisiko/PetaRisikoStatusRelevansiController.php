<?php

declare(strict_types=1);

namespace App\Http\Controllers\PetaRisiko;

use App\Http\Controllers\Controller;
use App\Services\PetaRisiko\Drm\Master\DrmMasterDb;
use App\Services\PetaRisiko\Drm\Master\DrmMasterGrup;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiUnggah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * /peta-risiko-pja/master/relevansi: Site · Perusahaan · Aktivitas · Subaktivitas · Bahaya-risiko dengan tiga
 * status (relevansi Aktivitas, relevansi Bahaya-risiko per Aktivitas, status Aktivitas harian). Dua cara ubah:
 * langsung per baris (ubah(), AJAX, untuk satu-dua baris) atau borongan lewat Excel unduh → edit → unggah →
 * pratinjau → terapkan (sama pola dengan /master/baris, untuk banyak baris sekaligus). Riwayat siapa mengubah apa
 * ada di /peta-risiko-pja/master/log (drm_master_log, lihat DrmStatusRelevansiUnggah).
 *
 * index() mewajibkan filter Site (koreksi 1 Des 2026, keputusan user — halaman tanpa filter terlalu berat): tanpa
 * itu eksporBarisLazy() bisa memecah jadi puluhan ribu baris (ri × site × perusahaan). "Perusahaan" di sini PIC
 * Perusahaan RESMI per detlok (drm_master_lokasi_pic, sama sumber dengan /master/pic), bukan personil PJA —
 * keputusan user 1 Des 2026; lokasi yang belum diisi PIC-nya tidak muncul sama sekali.
 */
final class PetaRisikoStatusRelevansiController extends Controller
{
    private const KUNCI_UNGGAH = 'peta-risiko:unggah-relevansi:';

    public function __construct(private readonly DrmMasterGrup $grup, private readonly DrmStatusRelevansiUnggah $unggah)
    {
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

    /** Ubah satu kolom status langsung dari baris tabel (chip edit), tanpa lewat Excel. */
    public function ubah(Request $request): JsonResponse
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
        ]);
        $lama = $this->unggah->ubahSatu($v['field'], $v['ri'], $v['site'], $v['perusahaan'], $v['aktivitas'], $v['status'], $request->user()?->getAuthIdentifier());

        return response()->json(['ok' => true, 'berubah' => $lama !== $v['status']]);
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
            $pratinjau = $this->unggah->pratinjau($excel->baca($file->getRealPath()));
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

    /** Terapkan unggahan yang sudah dipratinjau: satu transaksi, tiap kolom yang berubah dicatat di riwayat. */
    public function terapkan(Request $request, string $token): RedirectResponse
    {
        abort_unless($this->bolehUbah($request), 403, 'Anda tidak termasuk editor master mapping.');
        $data = $this->ambilUnggahan($request, $token);
        $hasil = $this->unggah->terapkan($data['pratinjau'], $data['berkas']);
        Cache::forget(self::KUNCI_UNGGAH.$token);
        $pesan = $hasil['diubah'].' baris diperbarui dari '.$data['berkas'].'.'
            .($hasil['dilewati'] ? ' '.count($hasil['dilewati']).' baris dilewati karena berubah sejak pratinjau.' : '');

        return redirect()->route('peta-risiko-pja.master.relevansi.index')->with('pesan', $pesan);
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
}
