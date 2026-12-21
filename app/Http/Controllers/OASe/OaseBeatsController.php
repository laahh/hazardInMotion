<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseBeatsStatus;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseBeatsReport;
use App\Models\OASe\OaseFinding;
use App\Services\OASe\OaseBeatsLookupService;
use App\Services\OASe\OaseCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * BEATS reporting (PDF hlm. 8): satu finding bisa punya beberapa report
 * (Hazard/Inspeksi). Draft bisa diedit; "Laporkan Semua BEATS" mengunci
 * seluruh draft finding tsb. Konsep "auto input ke BEATS" (roadmap Fase 3,
 * lihat migration add_pelapor_credentials_to_oase_beats_reports_table):
 * pelapor diidentifikasi by SID, kredensial BEATS-nya di-resolve SERVER-SIDE
 * lewat OaseBeatsLookupService (bukan dari input client) supaya
 * username/password tidak pernah singgah di form/hidden input browser —
 * hasil resolusi inilah yang nanti dibaca skrip otomasi terpisah untuk
 * benar-benar login & submit ke BEATS sungguhan.
 */
class OaseBeatsController extends Controller
{
    public function __construct(private readonly OaseBeatsLookupService $lookup) {}

    public function store(Request $request, OaseFinding $finding, OaseCodeGenerator $codes): RedirectResponse
    {
        // Field & alur mengikuti laporan hazard ISC (lihat
        // app/Actions/Isc/IscHazardReportStoreAction.php) — perusahaan/PIC/site/
        // pelapor otomatis dari finding & user login, sisanya diisi pelapor.
        $data = $request->validate([
            'report_type' => ['required', 'string', 'in:hazard,inspeksi'],
            'pic_sid' => ['nullable', 'string', 'max:64'],
            'sid_pelapor' => ['nullable', 'string', 'max:64'],
            'tools_pengamatan' => ['nullable', 'string', 'max:50'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'detail_lokasi' => ['nullable', 'string', 'max:255'],
            'area_pja_bc' => ['nullable', 'string', 'max:255'],
            'area_pja_mitra' => ['nullable', 'string', 'max:255'],
            'ketidaksesuaian' => ['nullable', 'string', 'max:255'],
            'sub_ketidaksesuaian' => ['nullable', 'string', 'max:255'],
            'quick_action' => ['nullable', 'string', 'max:255'],
            'keterangan_lokasi' => ['nullable', 'string', 'max:2000'],
            'deskripsi_temuan' => ['nullable', 'string'],
            'is_observasi_area_kritis' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'file', 'max:500', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $fotoPath = null;
        if ($request->file('foto') instanceof UploadedFile) {
            $fotoPath = $request->file('foto')->store('oase-beats-reports', 'public');
        }

        $pelapor = $this->resolvePelapor($data['sid_pelapor'] ?? null);
        $pic = $this->resolvePic($data['pic_sid'] ?? null, $finding);

        $finding->beatsReports()->create([
            'report_code' => $codes->nextBeatsCode(),
            'report_type' => $data['report_type'],
            'company' => $finding->company,
            'site' => $finding->site,
            'pelapor_user_id' => $request->user()->getKey(),
            'pelapor_name' => $request->user()->name,
            ...$pelapor,
            ...$pic,
            'tools_pengamatan' => $data['tools_pengamatan'] ?? null,
            'deskripsi_temuan' => $data['deskripsi_temuan'] ?? $finding->description,
            'lokasi' => $data['lokasi'] ?? null,
            'detail_lokasi' => $data['detail_lokasi'] ?? null,
            'area_pja_bc' => $data['area_pja_bc'] ?? null,
            'area_pja_mitra' => $data['area_pja_mitra'] ?? null,
            'ketidaksesuaian' => $data['ketidaksesuaian'] ?? null,
            'sub_ketidaksesuaian' => $data['sub_ketidaksesuaian'] ?? null,
            'quick_action' => $data['quick_action'] ?? null,
            'keterangan_lokasi' => $data['keterangan_lokasi'] ?? null,
            'is_observasi_area_kritis' => (bool) ($data['is_observasi_area_kritis'] ?? false),
            'foto_path' => $fotoPath,
            'status' => OaseBeatsStatus::Draft->value,
        ]);

        return redirect()->back()
            ->with('success', 'Draft BEATS berhasil ditambahkan.')
            ->with('expand_finding', $finding->id);
    }

    public function update(Request $request, OaseBeatsReport $beats): RedirectResponse
    {
        abort_if($beats->isLocked(), 422, 'BEATS yang sudah dilaporkan tidak bisa diedit.');

        // Field sama persis dengan form "Tambah Laporan Hazard/Inspeksi"
        // (lihat oase.findings._beats-add-form) — modal Edit di event.blade.php
        // memakai field yang sama, supaya semua yang bisa diisi saat Tambah
        // juga bisa diubah lagi saat Edit.
        $data = $request->validate([
            'deskripsi_temuan' => ['required', 'string'],
            'klasifikasi' => ['nullable', 'string', 'max:150'],
            'tools_pengamatan' => ['nullable', 'string', 'max:50'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'detail_lokasi' => ['nullable', 'string', 'max:255'],
            'area_pja_bc' => ['nullable', 'string', 'max:255'],
            'area_pja_mitra' => ['nullable', 'string', 'max:255'],
            'ketidaksesuaian' => ['nullable', 'string', 'max:255'],
            'sub_ketidaksesuaian' => ['nullable', 'string', 'max:255'],
            'quick_action' => ['nullable', 'string', 'max:255'],
            'keterangan_lokasi' => ['nullable', 'string', 'max:2000'],
            'is_observasi_area_kritis' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'file', 'max:500', 'mimes:jpg,jpeg,png,webp'],
            'sid_pelapor' => ['nullable', 'string', 'max:64'],
            'pic_sid' => ['nullable', 'string', 'max:64'],
        ]);

        if (array_key_exists('sid_pelapor', $data)) {
            $data = [...$data, ...$this->resolvePelapor($data['sid_pelapor'])];
        }

        if (array_key_exists('pic_sid', $data)) {
            $data = [...$data, ...$this->resolvePic($data['pic_sid'], $beats->finding)];
        }

        if ($request->file('foto') instanceof UploadedFile) {
            if ($beats->foto_path && ! str_starts_with($beats->foto_path, 'http')) {
                Storage::disk('public')->delete($beats->foto_path);
            }
            $data['foto_path'] = $request->file('foto')->store('oase-beats-reports', 'public');
        }
        unset($data['foto']);

        $data['is_observasi_area_kritis'] = (bool) ($data['is_observasi_area_kritis'] ?? false);

        $beats->fill($data)->save();

        return redirect()->back()
            ->with('success', "Draft {$beats->report_code} berhasil diperbarui.")
            ->with('expand_finding', $beats->finding_id);
    }

    public function destroy(OaseBeatsReport $beats): RedirectResponse
    {
        abort_if($beats->isLocked(), 422, 'BEATS yang sudah dilaporkan tidak bisa dihapus.');

        $findingId = $beats->finding_id;
        $reportCode = $beats->report_code;

        if ($beats->foto_path && ! str_starts_with($beats->foto_path, 'http')) {
            Storage::disk('public')->delete($beats->foto_path);
        }

        $beats->delete();

        return redirect()->back()
            ->with('success', "Draft {$reportCode} berhasil dihapus.")
            ->with('expand_finding', $findingId);
    }

    public function report(OaseBeatsReport $beats): RedirectResponse
    {
        abort_if($beats->isLocked(), 422, 'BEATS ini sudah dilaporkan.');
        $this->assertComplete(collect([$beats]));

        $beats->fill([
            'status' => OaseBeatsStatus::Reported->value,
            'reported_at' => now(),
            // Penanda "siap diambil" skrip otomasi auto-input BEATS (lihat
            // migration add_pelapor_credentials_to_oase_beats_reports_table).
            'auto_input_status' => 'pending',
        ])->save();

        return redirect()->back()
            ->with('success', "{$beats->report_code} berhasil dilaporkan dan dikunci.")
            ->with('expand_finding', $beats->finding_id);
    }

    public function reportAll(OaseFinding $finding): RedirectResponse
    {
        $drafts = $finding->beatsReports()->where('status', OaseBeatsStatus::Draft->value)->get();

        abort_if($drafts->isEmpty(), 422, 'Tidak ada draft untuk dilaporkan.');
        $this->assertComplete($drafts);

        $drafts->each(fn (OaseBeatsReport $beats) => $beats->fill([
            'status' => OaseBeatsStatus::Reported->value,
            'reported_at' => now(),
            'auto_input_status' => 'pending',
        ])->save());

        return redirect()->back()
            ->with('success', 'Seluruh draft BEATS finding ini berhasil dilaporkan.')
            ->with('expand_finding', $finding->id);
    }

    /**
     * Sesuai alur resmi OASe (prototipe public/theme-viho/index.html,
     * reportAllBeats()): "Laporkan" mengunci laporan, jadi semua field wajib
     * harus terisi dulu — bukan sekadar validasi "ada baris draft".
     *
     * @param  \Illuminate\Support\Collection<int, OaseBeatsReport>  $drafts
     */
    private function assertComplete(\Illuminate\Support\Collection $drafts): void
    {
        $requiredFields = [
            // PIC penerima wajib dipilih dari data karyawan (ber-SID), bukan
            // sekadar nama fallback owner finding — sama seperti /isc/maps.
            'company' => 'Perusahaan', 'pic_sid' => 'PIC Penerima', 'site' => 'Site',
            'tools_pengamatan' => 'Tools Pengamatan', 'lokasi' => 'Lokasi', 'detail_lokasi' => 'Detail Lokasi',
            // Area PJA Mitra Kerja sengaja TIDAK wajib: data bcbeats.m_pja untuk
            // id_pja_type=2 (Mitra Kerja) memang sering kosong per site (lihat
            // komentar OaseBeatsLookupService::areaPjaOptions) — kalau dropdown-nya
            // kosong, pelapor tidak akan pernah bisa mengisinya.
            'area_pja_bc' => 'Area PJA BC',
            'ketidaksesuaian' => 'Ketidaksesuaian', 'sub_ketidaksesuaian' => 'Sub Ketidaksesuaian',
            'quick_action' => 'Quick Action', 'deskripsi_temuan' => 'Deskripsi Temuan',
            // Wajib sejak konsep auto-input ke BEATS: tanpa SID pelapor, skrip
            // otomasi tidak punya kredensial untuk login ke BEATS sungguhan.
            'sid_pelapor' => 'SID Pelapor',
        ];

        $messages = [];
        foreach ($drafts as $beats) {
            $missing = [];
            foreach ($requiredFields as $field => $label) {
                if (trim((string) $beats->{$field}) === '') {
                    $missing[] = $label;
                }
            }
            if ($missing !== []) {
                $messages[] = "{$beats->report_code} (".implode(', ', $missing).')';
            }
        }

        abort_if(
            $messages !== [],
            422,
            'Lengkapi field wajib pada draft: '.implode('; ', $messages)
        );
    }

    /**
     * Resolve identitas + kredensial pelapor BEATS by SID — selalu
     * server-side (lihat OaseBeatsLookupService::findPelaporBySid), supaya
     * username/password tidak pernah dikirim lewat form/hidden input.
     *
     * @return array{sid_pelapor: ?string, npk_pelapor: ?string, username: ?string, password: ?string}
     */
    private function resolvePelapor(?string $sid): array
    {
        $sid = trim((string) $sid);
        $found = $sid !== '' ? $this->lookup->findPelaporBySid($sid) : null;

        return [
            'sid_pelapor' => $found['sid'] ?? ($sid !== '' ? strtoupper($sid) : null),
            'npk_pelapor' => $found['npk'] ?? null,
            'username' => $found['username'] ?? null,
            'password' => $found['password'] ?? null,
        ];
    }

    /**
     * Resolve identitas PIC by SID — pecah jadi pic_sid/pic_npk/pic_nama/
     * pic_jabatan (pola sama dengan isc_hazard_reports, lihat
     * IscHazardReportStoreAction::resolvePerson()) supaya skrip auto-input
     * ke BEATS bisa mengenali PIC lewat SID, bukan cuma nama bebas.
     * Kalau SID tidak diisi/tidak ketemu, pic_nama tetap diisi dari
     * owner/assessor finding supaya kolom PIC tidak kosong sama sekali.
     *
     * @return array{pic_sid: ?string, pic_npk: ?string, pic_nama: ?string, pic_jabatan: ?string}
     */
    private function resolvePic(?string $sid, OaseFinding $finding): array
    {
        $sid = trim((string) $sid);
        $found = $sid !== '' ? $this->lookup->findPicBySid($sid) : null;

        return [
            'pic_sid' => $found['sid'] ?? ($sid !== '' ? strtoupper($sid) : null),
            'pic_npk' => $found['npk'] ?? null,
            'pic_nama' => $found['nama'] ?? ($finding->owner ?: $finding->assessor_name),
            'pic_jabatan' => $found['jabatan'] ?? null,
        ];
    }
}
