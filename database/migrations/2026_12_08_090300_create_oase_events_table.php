<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Event master OASe Mini CA: gabungan Event Planner (rencana) dan Execution
 * Tracker (aktualisasi) dalam satu baris, sesuai prototype "Register once,
 * execute against the plan" (lihat OASe_End_to_End_Workflow_2026.pdf hlm. 6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oase_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_code', 20)->unique();
            $table->string('type', 50)->default('Mini CA');
            $table->unsignedSmallInteger('year');
            $table->string('company', 150);
            $table->string('site', 20);
            $table->string('theme', 255);

            // Multiple Reference/Standard & Multiple Critical Controls (PDF hlm. 6).
            $table->json('references')->nullable();
            $table->json('critical_controls')->nullable();

            $table->unsignedBigInteger('assessor_user_id')->nullable();
            $table->string('assessor_name', 150);

            $table->unsignedTinyInteger('plan_week');
            $table->date('planned_date');
            $table->date('actual_date')->nullable();
            $table->unsignedTinyInteger('actual_week')->nullable();

            $table->string('status', 20)->default('planned'); // planned|done|cancelled
            $table->string('stop_operation', 30)->nullable(); // '', 'Ya', 'Ya (Parsial)'
            $table->text('notes')->nullable();

            $table->string('created_by', 150)->nullable();
            $table->timestamps();

            $table->index('site', 'idx_oase_events_site');
            $table->index('assessor_user_id', 'idx_oase_events_assessor');
            $table->index(['year', 'plan_week'], 'idx_oase_events_year_week');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oase_events');
    }
};
