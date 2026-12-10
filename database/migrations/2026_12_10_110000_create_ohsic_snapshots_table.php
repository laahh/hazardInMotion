<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ohsic_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('work_date');
            $table->unsignedTinyInteger('shift');
            $table->string('window');
            $table->unsignedInteger('revision')->default(1);
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('captured_at')->nullable();
            $table->string('rules_version')->default('baseline-v1');
            $table->string('master_version')->nullable();
            $table->string('status')->default('building');
            $table->timestamps();

            $table->unique(['work_date', 'shift', 'window', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ohsic_snapshots');
    }
};
