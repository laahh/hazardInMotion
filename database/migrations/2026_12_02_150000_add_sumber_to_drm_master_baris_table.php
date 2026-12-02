<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baris HIRA (M01) yang diinput MANUAL (bukan dari dokumen HIRA/sync, lihat DrmMasterBarisManual) ditandai lewat
 * kolom ini supaya /peta-risiko-pja/master bisa memisahkannya ke tab sendiri. Baris lama (sudah ada sebelum
 * migrasi ini) otomatis 'hira' lewat default kolom.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drm_master_baris', function (Blueprint $t) {
            $t->string('sumber', 10)->default('hira')->after('aktif');
        });
    }

    public function down(): void
    {
        Schema::table('drm_master_baris', function (Blueprint $t) {
            $t->dropColumn('sumber');
        });
    }
};
