<?php

namespace App\Models;

use App\Support\Akses\AksesModul;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CctvData extends Model
{
    use HasFactory;

    protected $table = 'cctv_data_bmo2';

    protected $fillable = [
        'site',
        'perusahaan',
        'kategori',
        'no_cctv',
        'nama_cctv',
        'fungsi_cctv',
        'bentuk_instalasi_cctv',
        'jenis',
        'tipe_cctv',
        'radius_pengawasan',
        'jenis_spesifikasi_zoom',
        'lokasi_pemasangan',
        'control_room',
        'status',
        'kondisi',
        'longitude',
        'latitude',
        'coverage_lokasi',
        'coverage_detail_lokasi',
        'kategori_area_tercapture',
        'kategori_aktivitas_tercapture',
        'link_akses',
        'user_name',
        'password',
        'connected',
        'mirrored',
        'fitur_auto_alert',
        'keterangan',
        'verifikasi_by_petugas_ocr',
        'bulan_update',
        'tahun_update',
        'qr_code',
    ];

    /** Kredensial kamera tidak boleh ikut ke JSON/JavaScript halaman mana pun. */
    protected $hidden = [
        'user_name',
        'password',
    ];

    protected $casts = [
        'longitude' => 'decimal:8',
        'latitude' => 'decimal:8',
        'bulan_update' => 'integer',
        'tahun_update' => 'integer',
    ];

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName()
    {
        return 'id';
    }

    public function scopeTerlihatOleh(Builder $query, ?User $user): void
    {
        AksesModul::saring($query, $user, 'perusahaan', ['site']);
    }

    /**
     * URL RTSP lengkap dengan kredensial. Hanya untuk dipakai proses di server
     * (ffmpeg), jangan dikirim ke browser.
     */
    public function urlRtsp(): ?string
    {
        $tautan = trim((string) $this->link_akses);
        if (str_starts_with($tautan, 'rtsp://')) {
            return $tautan;
        }

        $bagian = parse_url($tautan);
        if (! is_array($bagian) || ! isset($bagian['host'])) {
            return null;
        }

        return sprintf(
            'rtsp://%s:%s@%s:%d/Streaming/Channels/101',
            rawurlencode($this->user_name ?? 'admin'),
            rawurlencode($this->password ?? 'admin'),
            $bagian['host'],
            $bagian['port'] ?? 554,
        );
    }

    /**
     * Relasi ke CctvCoverage
     */
    public function coverages()
    {
        return $this->hasMany(CctvCoverage::class, 'id_cctv', 'id');
    }
}

