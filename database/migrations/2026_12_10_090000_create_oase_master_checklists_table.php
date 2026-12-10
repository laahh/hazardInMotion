<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Induk "Master Checklist" OASe (mis. "Mini CA") — bank pertanyaan PEEPO
 * (People/Equipment/Environment/Procedure/Organization) yang nantinya dipakai
 * sebagai template saat assessor mengisi assessment di Execution Tracker
 * (roadmap lanjutan, belum di-wire pada migration ini).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oase_master_checklists', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 150)->nullable();
            $table->timestamps();

            $table->index('is_active', 'idx_oase_master_checklists_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oase_master_checklists');
    }
};
