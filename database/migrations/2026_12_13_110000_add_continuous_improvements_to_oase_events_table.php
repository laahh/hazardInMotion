<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Perbaikan Berkelanjutan" (Continuous Improvement) — daftar issue
 * perbaikan + PIC + due date di step Aktualisasi (Execution Tracker),
 * mengikuti pola tabel pada lampiran Excel (No, Perbaikan, Due date, PIC).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oase_events', function (Blueprint $table) {
            $table->json('continuous_improvements')->nullable()->after('assessees');
        });
    }

    public function down(): void
    {
        Schema::table('oase_events', function (Blueprint $table) {
            $table->dropColumn('continuous_improvements');
        });
    }
};
