<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item pertanyaan per kategori PEEPO (People/Equipment/Environment/Procedure/
 * Organization) dalam satu Master Checklist. "HASIL" (bobot_hasil_1/2) dan
 * "risk_default" di sini adalah bobot/skor TETAP bawaan pertanyaan (template),
 * bukan input assessment hidup — lihat diskusi awal fitur ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oase_master_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('master_checklist_id')->constrained('oase_master_checklists')->cascadeOnDelete();

            $table->string('peepo', 50); // People|Equipment|Environment|Procedure|Organization
            $table->text('pertanyaan');
            $table->string('level', 20)->default('Red'); // Red|Yellow|Blue|Green (OaseFindingRisk)

            $table->decimal('bobot_hasil_1', 8, 2)->default(1);
            $table->decimal('bobot_hasil_2', 8, 2)->default(1);
            $table->string('risk_default', 20)->nullable()->default('-');
            $table->text('keterangan_default')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('peepo', 'idx_oase_master_checklist_items_peepo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oase_master_checklist_items');
    }
};
