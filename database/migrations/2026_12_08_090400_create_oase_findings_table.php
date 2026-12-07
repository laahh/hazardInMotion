<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finding & CAPA OASe Mini CA. Snapshot company/site/theme/assessor
 * didenormalisasi dari oase_events pada saat disimpan, untuk traceability
 * (PDF hlm. 10 "Governance keys") walau event induk kelak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oase_findings', function (Blueprint $table) {
            $table->id();
            $table->string('finding_code', 20)->unique();
            $table->foreignId('event_id')->constrained('oase_events')->cascadeOnDelete();

            $table->string('company', 150);
            $table->string('site', 20);
            $table->string('theme', 255);
            $table->string('assessor_name', 150);

            $table->text('description');
            $table->string('peepo', 50)->nullable();
            $table->string('reference', 255)->nullable();
            $table->string('criteria', 100)->nullable();
            $table->string('criteria_detail', 255)->nullable();
            $table->string('category', 100)->nullable();

            // Analisa sistemik Leadership/People/Process/Technology (PDF hlm. 7).
            $table->string('analysis', 150)->nullable();
            $table->text('control')->nullable();

            $table->string('risk', 20); // Red|Yellow|Blue|Green
            $table->boolean('critical_flag')->default(false);

            $table->text('followup')->nullable();
            $table->string('owner', 150)->nullable();
            $table->date('due_date')->nullable();
            $table->date('closed_date')->nullable();
            $table->string('status', 20)->default('open'); // open|in_progress|closed
            $table->string('evidence', 255)->nullable();

            $table->date('created_date');
            $table->timestamps();

            $table->index('status', 'idx_oase_findings_status');
            $table->index('site', 'idx_oase_findings_site');
            $table->index('critical_flag', 'idx_oase_findings_critical');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oase_findings');
    }
};
