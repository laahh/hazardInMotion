<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site assignment untuk role Safety Operation modul OASe: satu baris = satu
 * pasangan (user, site). User tanpa baris di sini dan tanpa role Super Admin
 * tidak melihat site manapun.
 *
 * Tanpa foreign key ke users: tipe users.id berbeda antar lingkungan
 * (lihat dms_roster_master_akses untuk pola yang sama).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oase_user_sites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('site_code', 20);
            $table->string('assigned_by', 150)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'site_code'], 'uq_oase_user_site');
            $table->index('site_code', 'idx_oase_user_sites_site');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oase_user_sites');
    }
};
