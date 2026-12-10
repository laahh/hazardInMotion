<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ohsic_domain_status', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('snapshot_id');
            $table->string('domain');
            $table->string('status');
            $table->json('source_watermark')->nullable();
            $table->boolean('detail_complete')->default(false);
            $table->unsignedInteger('population_count')->nullable();
            $table->unsignedInteger('gap_count')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['snapshot_id', 'domain']);
            $table->foreign('snapshot_id')->references('id')->on('ohsic_snapshots')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ohsic_domain_status');
    }
};
