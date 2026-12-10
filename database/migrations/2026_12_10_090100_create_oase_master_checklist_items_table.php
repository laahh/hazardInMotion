<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item pertanyaan per kategori PEEPO (People/Equipment/Environment/Procedure/
 * Organization) dalam satu Master Checklist — murni bank pertanyaan.
 * Level, HASIL, RISK, dan KETERANGAN/GAP SENGAJA tidak disimpan di sini:
 * semua itu diisi assessor nanti saat benar-benar mengisi checklist (fitur
 * eksekusi/assessment terpisah, belum dibangun).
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
