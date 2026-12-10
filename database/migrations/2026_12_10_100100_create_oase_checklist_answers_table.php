<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jawaban pengisian checklist per event Execution Tracker (formulir
 * "Operasional Assessment & Spesifik Observation" — diisi SEBELUM Finding).
 * 1 baris = 1 jawaban untuk 1 pertanyaan Master Checklist pada 1 event;
 * Assessor/Tanggal/Lokasi cukup diambil dari oase_events, tidak diduplikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oase_checklist_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('oase_events')->cascadeOnDelete();
            $table->foreignId('master_checklist_item_id')->constrained('oase_master_checklist_items')->cascadeOnDelete();

            $table->string('level', 20)->nullable(); // Red|Yellow|Blue|Green (OaseFindingRisk)
            $table->decimal('hasil_1', 8, 2)->nullable();
            $table->decimal('hasil_2', 8, 2)->nullable();
            $table->string('risk', 20)->nullable();
            $table->text('keterangan_gap')->nullable();

            $table->timestamps();

            $table->unique(['event_id', 'master_checklist_item_id'], 'uq_oase_checklist_answers_event_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oase_checklist_answers');
    }
};
