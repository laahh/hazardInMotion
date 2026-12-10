<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ohsic_metrics', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('snapshot_id');
            $table->string('domain');
            $table->string('site');
            $table->string('metric_key');
            $table->decimal('value', 14, 2)->nullable();
            $table->string('label')->nullable();
            $table->timestamps();

            $table->index(['snapshot_id', 'domain', 'site']);
            $table->foreign('snapshot_id')->references('id')->on('ohsic_snapshots')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ohsic_metrics');
    }
};
