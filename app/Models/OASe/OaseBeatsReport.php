<?php

declare(strict_types=1);

namespace App\Models\OASe;

use App\Enums\OaseBeatsStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OaseBeatsReport extends Model
{
    protected $table = 'oase_beats_reports';

    protected $fillable = [
        'report_code',
        'finding_id',
        'report_type',
        'company',
        'site',
        'pic_sid',
        'pic_npk',
        'pic_nama',
        'pic_jabatan',
        'pelapor_user_id',
        'pelapor_name',
        'sid_pelapor',
        'npk_pelapor',
        'username',
        'password',
        'tools_pengamatan',
        'deskripsi_temuan',
        'klasifikasi',
        'lokasi',
        'detail_lokasi',
        'area_pja_bc',
        'area_pja_mitra',
        'ketidaksesuaian',
        'sub_ketidaksesuaian',
        'quick_action',
        'keterangan_lokasi',
        'is_observasi_area_kritis',
        'foto_path',
        'status',
        'reported_at',
        'auto_input_status',
        'auto_input_note',
        'auto_input_at',
    ];

    /**
     * Kredensial login BEATS milik pelapor — dipakai skrip otomasi terpisah
     * untuk auto-input (lihat migration add_pelapor_credentials_to_oase_beats_reports_table),
     * tidak boleh ikut ter-serialize ke JSON/array di mana pun model ini dipakai.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'reported_at' => 'datetime',
        'auto_input_at' => 'datetime',
        'is_observasi_area_kritis' => 'boolean',
        // Disimpan apa adanya (plaintext), SAMA seperti isc_hazard_reports.password
        // — skrip otomasi auto-input BEATS terpisah (di luar Laravel ini) butuh
        // password asli untuk login, bukan ciphertext yang cuma Laravel ini
        // yang bisa buka pakai APP_KEY-nya sendiri. Cast 'encrypted' SEBELUMNYA
        // dipakai di sini membuat kolom ini tersimpan sebagai ciphertext yang
        // tidak bisa dibaca skrip otomasi tsb — itu sebabnya dihapus.
    ];

    public function finding(): BelongsTo
    {
        return $this->belongsTo(OaseFinding::class, 'finding_id');
    }

    public function isLocked(): bool
    {
        return $this->status === OaseBeatsStatus::Reported->value;
    }
}
