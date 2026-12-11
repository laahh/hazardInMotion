<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formulir "Operasional Assessment & Spesific Observation" (lihat Excel
 * rujukan user): Level (Red/Yellow/Blue/Green, OaseFindingRisk) adalah
 * atribut TETAP per pertanyaan — sama di setiap event, bukan dipilih ulang
 * assessor saat eksekusi. RISK saat eksekusi = IF(HASIL=0, Level, "-"),
 * jadi Level wajib ditetapkan di sini supaya rumus itu punya input.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oase_master_checklist_items', function (Blueprint $table) {
            $table->string('level', 20)->nullable()->after('pertanyaan'); // Red|Yellow|Blue|Green (OaseFindingRisk)
        });
    }

    public function down(): void
    {
        Schema::table('oase_master_checklist_items', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
