<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hasil verifikasi per Critical Control saat aktualisasi (Execution Tracker),
 * sesuai flow resmi OASe (public/theme-viho/index.html ->
 * openExecutionModal: tabel "Critical control verification", pilihan
 * Pending/Comply/Non-Comply/N/A per item critical_controls). Sebelumnya
 * critical_controls hanya tersimpan sebagai daftar teks tanpa hasil verifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oase_events', function (Blueprint $table) {
            $table->json('control_results')->nullable()->after('critical_controls');
        });
    }

    public function down(): void
    {
        Schema::table('oase_events', function (Blueprint $table) {
            $table->dropColumn('control_results');
        });
    }
};
