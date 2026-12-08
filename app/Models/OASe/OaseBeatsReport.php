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
        'pic',
        'pelapor_user_id',
        'pelapor_name',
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
    ];

    protected $casts = [
        'reported_at' => 'datetime',
        'is_observasi_area_kritis' => 'boolean',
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
