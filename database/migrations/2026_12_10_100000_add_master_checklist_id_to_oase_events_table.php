<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Event memilih Master Checklist mana yang dipakai untuk pengisian checklist
 * di Execution Tracker (sebelum Finding, lihat formulir "Pilih Operasional
 * Assessment"). Nullable & nullOnDelete: event lama/tanpa checklist tetap
 * valid, dan checklist boleh dihapus tanpa menghapus event-nya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oase_events', function (Blueprint $table) {
            $table->foreignId('master_checklist_id')->nullable()->after('references')
                ->constrained('oase_master_checklists')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('oase_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('master_checklist_id');
        });
    }
};
