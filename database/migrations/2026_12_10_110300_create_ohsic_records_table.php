<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ohsic_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('snapshot_id');
            $table->string('domain');
            $table->string('record_key');
            $table->string('site')->nullable();
            $table->string('pic')->nullable();
            $table->unsignedTinyInteger('priority')->nullable();
            $table->boolean('is_action')->default(false);
            $table->date('deadline_date')->nullable();
            $table->json('payload');
            $table->timestamps();

            $table->index(['snapshot_id', 'domain']);
            $table->index(['snapshot_id', 'domain', 'is_action']);
            $table->foreign('snapshot_id')->references('id')->on('ohsic_snapshots')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ohsic_records');
    }
};
