<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Form BEATS "+ Hazard" / "+ Inspeksi" (index Findings & CAPA) mengikuti alur
 * field laporan hazard ISC (app/Actions/Isc/IscHazardReportStoreAction.php) —
 * sebagian besar readonly/otomatis dari finding, sisanya diisi pelapor.
 * TIDAK dieksekusi otomatis — jalankan `php artisan migrate` manual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oase_beats_reports', function (Blueprint $table) {
            $table->string('tools_pengamatan', 50)->nullable()->after('report_type');
            $table->string('detail_lokasi', 255)->nullable()->after('lokasi');
            $table->string('area_pja_bc', 255)->nullable()->after('detail_lokasi');
            $table->string('area_pja_mitra', 255)->nullable()->after('area_pja_bc');
            $table->string('ketidaksesuaian', 255)->nullable()->after('klasifikasi');
            $table->string('sub_ketidaksesuaian', 255)->nullable()->after('ketidaksesuaian');
            $table->string('quick_action', 255)->nullable()->after('sub_ketidaksesuaian');
            $table->text('keterangan_lokasi')->nullable()->after('quick_action');
            $table->boolean('is_observasi_area_kritis')->default(false)->after('keterangan_lokasi');
        });
    }

    public function down(): void
    {
        Schema::table('oase_beats_reports', function (Blueprint $table) {
            $table->dropColumn([
                'tools_pengamatan',
                'detail_lokasi',
                'area_pja_bc',
                'area_pja_mitra',
                'ketidaksesuaian',
                'sub_ketidaksesuaian',
                'quick_action',
                'keterangan_lokasi',
                'is_observasi_area_kritis',
            ]);
        });
    }
};
