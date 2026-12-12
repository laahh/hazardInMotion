<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konsep "auto input ke BEATS" (roadmap Fase 3, lihat komentar
 * OaseBeatsController): meniru pola app/Actions/Isc/IscHazardReportStoreAction.php
 * — pelapor BEATS diidentifikasi lewat SID (bisa beda dari user yang login ke
 * aplikasi ini), lalu kredensial login BEATS-nya (username/password, dari
 * bcbeats.bep_vw_karyawan_sysuser_user_role) ikut disimpan supaya skrip
 * otomasi TERPISAH (di luar Laravel ini) bisa login ke BEATS sungguhan dan
 * mengisi form itu sendiri. Password disimpan apa adanya (plaintext), SAMA
 * seperti isc_hazard_reports.password — bukan dienkripsi; lihat model
 * OaseBeatsReport untuk alasannya.
 *
 * auto_input_status/auto_input_note/auto_input_at diisi BALIK oleh skrip
 * otomasi tsb setelah mencoba submit ke BEATS sungguhan (pending saat baru
 * "Dilaporkan", lalu success/failed) — supaya hasilnya terlihat di halaman
 * Findings, bukan cuma status "Dilaporkan/Reported" yang internal saja.
 *
 * TIDAK dieksekusi otomatis — jalankan `php artisan migrate` manual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oase_beats_reports', function (Blueprint $table) {
            $table->string('sid_pelapor', 64)->nullable()->after('pelapor_name')->index();
            $table->string('npk_pelapor', 64)->nullable()->after('sid_pelapor');
            $table->string('username', 100)->nullable()->after('npk_pelapor');
            $table->text('password')->nullable()->after('username');

            $table->string('auto_input_status', 24)->nullable()->after('status')->index();
            $table->text('auto_input_note')->nullable()->after('auto_input_status');
            $table->timestamp('auto_input_at')->nullable()->after('auto_input_note');
        });
    }

    public function down(): void
    {
        Schema::table('oase_beats_reports', function (Blueprint $table) {
            $table->dropColumn([
                'sid_pelapor',
                'npk_pelapor',
                'username',
                'password',
                'auto_input_status',
                'auto_input_note',
                'auto_input_at',
            ]);
        });
    }
};
