<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BEATS report (Hazard/Inspeksi) OASe Mini CA: satu finding bisa punya
 * beberapa report (PDF hlm. 8). Fase ini masih simulasi lokal (tanpa
 * integrasi API BEATS sungguhan - itu Fase 3 pada roadmap PDF hlm. 13).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oase_beats_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_code', 20)->unique();
            $table->foreignId('finding_id')->constrained('oase_findings')->cascadeOnDelete();

            $table->string('report_type', 20); // hazard|inspeksi

            // Snapshot read-only, diisi otomatis dari finding/event.
            $table->string('company', 150);
            $table->string('site', 20);
            $table->string('pic', 150);

            $table->unsignedBigInteger('pelapor_user_id')->nullable();
            $table->string('pelapor_name', 150);

            $table->text('deskripsi_temuan');
            $table->string('klasifikasi', 150)->nullable();
            $table->string('lokasi', 255)->nullable();
            $table->string('foto_path', 255)->nullable();

            $table->string('status', 20)->default('draft'); // draft|reported
            $table->timestamp('reported_at')->nullable();

            $table->timestamps();

            $table->index('status', 'idx_oase_beats_status');
            $table->index('report_type', 'idx_oase_beats_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oase_beats_reports');
    }
};
