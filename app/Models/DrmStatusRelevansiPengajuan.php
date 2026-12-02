<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris = satu pengajuan perubahan status relevansi (editor manual atau unggahan Excel), menunggu disetujui
 * atau ditolak oleh approver (DrmStatusRelevansiPersetujuanService). Lihat migration pembuatnya
 * (2026_12_02_100000_create_drm_status_relevansi_pengajuan_dan_jadwal_tables) untuk skema lengkap.
 */
class DrmStatusRelevansiPengajuan extends Model
{
    public const STATUS_PENDING = 'PENDING';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    protected $table = 'drm_status_relevansi_pengajuan';

    protected $fillable = [
        'sumber',
        'nama_berkas',
        'status',
        'ringkasan',
        'perubahan_relevansi',
        'jadwal_baru',
        'diajukan_oleh_id',
        'diajukan_oleh_nama',
        'direview_oleh_id',
        'direview_oleh_nama',
        'direview_pada',
        'catatan_review',
    ];

    protected $casts = [
        'perubahan_relevansi' => 'array',
        'jadwal_baru' => 'array',
        'direview_pada' => 'datetime',
    ];

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
