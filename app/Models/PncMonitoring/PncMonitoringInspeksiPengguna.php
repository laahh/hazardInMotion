<?php

declare(strict_types=1);

namespace App\Models\PncMonitoring;

use Illuminate\Database\Eloquent\Model;

/**
 * Akun login aplikasi ToolsInspeksi (dibuat manual lewat SQL, lihat komentar di
 * tabel aslinya — bukan hasil migrasi Laravel kita). Di sini dipakai read-only
 * sebagai sumber pilihan "PIC Wajib Inspeksi".
 */
final class PncMonitoringInspeksiPengguna extends Model
{
    protected $table = 'pnc_monitoring_inspeksi_pengguna';

    protected $hidden = [
        'password_hash',
    ];

    public function displayLabel(): string
    {
        $extra = array_filter([$this->jabatan, $this->site]);

        return $extra === [] ? $this->nama : $this->nama.' ('.implode(' — ', $extra).')';
    }
}
