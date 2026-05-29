<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('seragam_wa_siswas', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->string('nama_lengkap');
            $blueprint->string('jalur_pendaftaran');
            $blueprint->string('no_wa_anak')->nullable();
            $blueprint->string('no_wa_ortu')->nullable();
            $blueprint->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seragam_wa_siswas');
    }
};
