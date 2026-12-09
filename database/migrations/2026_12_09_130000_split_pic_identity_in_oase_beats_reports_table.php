<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pecah kolom 'pic' (plain text nama) jadi pic_sid/pic_npk/pic_nama/pic_jabatan
 * — menyamakan pola dengan isc_hazard_reports (lihat IscHazardReportStoreAction)
 * dan dengan sid_pelapor/npk_pelapor/dll yang sudah dipakai di tabel ini.
 * Diminta eksplisit supaya skrip auto-input ke BEATS bisa resolve identitas
 * PIC lewat SID, bukan cuma cocokkan nama bebas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oase_beats_reports', function (Blueprint $table) {
            $table->string('pic_sid', 64)->nullable()->after('pic')->index();
            $table->string('pic_npk', 64)->nullable()->after('pic_sid');
            $table->string('pic_nama', 255)->nullable()->after('pic_npk');
            $table->string('pic_jabatan', 255)->nullable()->after('pic_nama');
        });

        // Backfill: data lama di kolom 'pic' (nama bebas) dipindah apa adanya
        // ke pic_nama — pic_sid tetap kosong sampai diisi ulang lewat form.
        DB::statement('UPDATE oase_beats_reports SET pic_nama = pic WHERE pic IS NOT NULL AND pic != \'\'');

        Schema::table('oase_beats_reports', function (Blueprint $table) {
            $table->dropColumn('pic');
        });
    }

    public function down(): void
    {
        Schema::table('oase_beats_reports', function (Blueprint $table) {
            $table->string('pic', 150)->nullable()->after('site');
        });

        DB::statement('UPDATE oase_beats_reports SET pic = pic_nama WHERE pic_nama IS NOT NULL');

        Schema::table('oase_beats_reports', function (Blueprint $table) {
            $table->dropColumn(['pic_sid', 'pic_npk', 'pic_nama', 'pic_jabatan']);
        });
    }
};
