<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master site untuk modul OASe (Mini CA). Daftar lokasi tempat event
 * assessment dijadwalkan dan dieksekusi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oase_sites', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oase_sites');
    }
};
