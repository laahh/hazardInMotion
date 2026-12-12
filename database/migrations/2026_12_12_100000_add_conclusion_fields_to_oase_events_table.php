<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "2. Kesimpulan" & "4. ASSESSE" dari Formulir Operasional Assessment &
 * Spesifik Observation (template Excel) — belum pernah tersimpan di
 * oase_events sebelumnya, ditambahkan di step Aktualisasi (Execution Tracker).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oase_events', function (Blueprint $table) {
            $table->string('conclusion_system_evaluation', 40)->nullable()->after('notes');
            $table->text('conclusion_system_evaluation_note')->nullable()->after('conclusion_system_evaluation');
            $table->string('conclusion_critical_control', 40)->nullable()->after('conclusion_system_evaluation_note');
            $table->text('conclusion_critical_control_note')->nullable()->after('conclusion_critical_control');
            $table->string('conclusion_residual_risk', 40)->nullable()->after('conclusion_critical_control_note');
            $table->text('conclusion_residual_risk_note')->nullable()->after('conclusion_residual_risk');
            $table->text('conclusion_notes')->nullable()->after('conclusion_residual_risk_note');
            $table->json('assessees')->nullable()->after('conclusion_notes');
        });
    }

    public function down(): void
    {
        Schema::table('oase_events', function (Blueprint $table) {
            $table->dropColumn([
                'conclusion_system_evaluation',
                'conclusion_system_evaluation_note',
                'conclusion_critical_control',
                'conclusion_critical_control_note',
                'conclusion_residual_risk',
                'conclusion_residual_risk_note',
                'conclusion_notes',
                'assessees',
            ]);
        });
    }
};
