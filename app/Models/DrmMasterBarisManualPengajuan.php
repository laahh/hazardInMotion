<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris = satu pengajuan baris HIRA manual (M01 tab "Input Manual"), menunggu disetujui atau ditolak oleh
 * approver (DrmMasterBarisManual::setujui()/tolak()). Baru masuk drm_master_baris/drm_master_aktivitas setelah
 * disetujui — lihat migration pembuatnya (2026_12_02_160000_create_drm_master_baris_manual_pengajuan_table).
 */
class DrmMasterBarisManualPengajuan extends Model
{
    public const STATUS_PENDING = 'PENDING';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    protected $table = 'drm_master_baris_manual_pengajuan';

    protected $fillable = [
        'status',
        'data',
        'ri_hasil',
        'diajukan_oleh_id',
        'diajukan_oleh_nama',
        'direview_oleh_id',
        'direview_oleh_nama',
        'direview_pada',
        'catatan_review',
    ];

    protected $casts = [
        'data' => 'array',
        'direview_pada' => 'datetime',
    ];

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
